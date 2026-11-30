<?php
/**
 * Supervisor: Proposal Review & Decision (FR-14, FR-15)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['supervisor']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $projectId = (int)($_POST['project_id'] ?? 0);
    $decision  = trim((string)($_POST['review_status'] ?? ''));
    $feedback  = trim((string)($_POST['feedback'] ?? ''));

    $chk = $pdo->prepare('SELECT id, project_code, title, researcher_id FROM projects WHERE id = ? AND supervisor_id = ? LIMIT 1');
    $chk->execute([$projectId, $uid]);
    $project = $chk->fetch();

    if (!$project) {
        setFlash('danger', 'Project not found or not assigned to you.');
    } elseif (!in_array($decision, ['Approved', 'Rejected', 'Modification Required'], true)) {
        setFlash('danger', 'Invalid review decision selected.');
    } elseif (in_array($decision, ['Rejected', 'Modification Required'], true) && strlen($feedback) < 5) {
        setFlash('danger', 'Written feedback is required when rejecting a proposal or requesting modifications.');
        header('Location: ' . BASE_URL . '/supervisor/review_project.php?id=' . $projectId);
        exit;
    } else {
        if ($feedback === '') {
            $feedback = 'Proposal approved to proceed.';
        }

        try {
            $pdo->beginTransaction();

            $upd = $pdo->prepare('UPDATE projects SET status = ?, updated_at = NOW() WHERE id = ?');
            $upd->execute([$decision, $projectId]);

            $ins = $pdo->prepare(
                'INSERT INTO project_reviews (project_id, supervisor_id, review_status, feedback, reviewed_at)
                 VALUES (?, ?, ?, ?, NOW())'
            );
            $ins->execute([$projectId, $uid, $decision, $feedback]);

            $notifType = match ($decision) {
                'Approved'              => 'proposal_approved',
                'Rejected'              => 'proposal_rejected',
                'Modification Required' => 'modification_required',
            };
            $notifLink = $decision === 'Modification Required'
                ? BASE_URL . '/researcher/edit_project.php?id=' . $projectId
                : BASE_URL . '/researcher/projects.php?view=' . $projectId;

            createNotification(
                $pdo,
                (int)$project['researcher_id'],
                sprintf('Your proposal %s was marked "%s" by %s.', $project['project_code'], $decision, $currentUser['name']),
                $notifType,
                $notifLink
            );

            $pdo->commit();
            setFlash('success', "Review submitted: {$project['project_code']} is now {$decision}.");
            header('Location: ' . BASE_URL . '/supervisor/review_project.php?id=' . $projectId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            setFlash('danger', 'Failed to save review. Please try again.');
        }
    }
}

$projectId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$selectedProject = null;
$docs = [];
$reviews = [];

if ($projectId > 0) {
    $pStmt = $pdo->prepare(
        "SELECT p.*, r.name AS researcher_name, r.email AS researcher_email, r.department AS researcher_dept
         FROM projects p
         INNER JOIN users r ON r.id = p.researcher_id
         WHERE p.id = ? AND p.supervisor_id = ? LIMIT 1"
    );
    $pStmt->execute([$projectId, $uid]);
    $selectedProject = $pStmt->fetch();

    if (!$selectedProject) {
        setFlash('danger', 'Project not found or not assigned to you.');
        header('Location: ' . BASE_URL . '/supervisor/review_project.php');
        exit;
    }

    $dStmt = $pdo->prepare('SELECT * FROM project_documents WHERE project_id = ? ORDER BY uploaded_at DESC');
    $dStmt->execute([$projectId]);
    $docs = $dStmt->fetchAll();

    $rStmt = $pdo->prepare(
        'SELECT pr.*, u.name AS supervisor_name FROM project_reviews pr INNER JOIN users u ON u.id = pr.supervisor_id WHERE pr.project_id = ? ORDER BY pr.reviewed_at DESC'
    );
    $rStmt->execute([$projectId]);
    $reviews = $rStmt->fetchAll();
}

$queueStmt = $pdo->prepare(
    "SELECT p.id, p.project_code, p.title, p.research_domain, p.status, p.submitted_at, r.name AS researcher_name
     FROM projects p
     INNER JOIN users r ON r.id = p.researcher_id
     WHERE p.supervisor_id = ?
     ORDER BY FIELD(p.status, 'Under Review', 'Pending Review', 'Modification Required', 'Approved', 'In Progress', 'Completed', 'Rejected'), p.submitted_at DESC"
);
$queueStmt->execute([$uid]);
$assignedList = $queueStmt->fetchAll();

$pageTitle = 'Proposal Reviews';
$activeNav = 'reviews';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($selectedProject): ?>
    <div class="mb-3">
        <a href="<?= BASE_URL ?>/supervisor/review_project.php" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Review Queue
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="rpms-card mb-4">
                <div class="rpms-card-header">
                    <div>
                        <span class="badge badge-soft-teal me-2"><?= e($selectedProject['project_code']) ?></span>
                        <span class="fw-bold fs-5" style="color:var(--rpms-navy);"><?= e($selectedProject['title']) ?></span>
                    </div>
                    <?= statusBadge($selectedProject['status']) ?>
                </div>
                <div class="rpms-card-body">
                    <div class="row g-3 mb-4 small">
                        <div class="col-md-4"><strong>Researcher:</strong> <?= e($selectedProject['researcher_name']) ?></div>
                        <div class="col-md-4"><strong>Department:</strong> <?= e($selectedProject['researcher_dept']) ?></div>
                        <div class="col-md-4"><strong>Domain:</strong> <?= e($selectedProject['research_domain']) ?></div>
                    </div>

                    <h6 class="fw-bold">Abstract</h6>
                    <p class="text-secondary"><?= nl2br(e($selectedProject['abstract'])) ?></p>
                    <h6 class="fw-bold">Problem Statement</h6>
                    <p class="text-secondary"><?= nl2br(e($selectedProject['problem_statement'])) ?></p>
                    <h6 class="fw-bold">Research Objectives</h6>
                    <p class="text-secondary"><?= nl2br(e($selectedProject['objectives'])) ?></p>
                    <h6 class="fw-bold">Proposed Methodology</h6>
                    <p class="text-secondary"><?= nl2br(e($selectedProject['methodology'])) ?></p>
                    <h6 class="fw-bold">Expected Outcomes</h6>
                    <p class="text-secondary mb-0"><?= nl2br(e($selectedProject['expected_outcomes'])) ?></p>
                </div>
            </div>

            <div class="rpms-card">
                <div class="rpms-card-header"><h3 class="rpms-card-title">Uploaded Proposal &amp; Project Documents</h3></div>
                <div class="list-group list-group-flush">
                    <?php if (empty($docs)): ?>
                        <div class="p-4 text-center text-muted small">No documents uploaded for this project.</div>
                    <?php else: ?>
                        <?php foreach ($docs as $doc): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-medium small"><?= e($doc['document_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= e($doc['file_type']) ?> &middot; <?= e(formatBytes((int)$doc['file_size'])) ?></div>
                                </div>
                                <a href="<?= BASE_URL ?>/download.php?id=<?= (int)$doc['id'] ?>" class="btn btn-sm btn-outline-navy">
                                    <i class="fa-solid fa-download me-1"></i> Download
                                </a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="rpms-card mb-4">
                <div class="rpms-card-header">
                    <h3 class="rpms-card-title"><i class="fa-solid fa-gavel me-2 text-teal"></i>Submit Review Decision</h3>
                </div>
                <div class="rpms-card-body">
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="project_id" value="<?= (int)$selectedProject['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label">Decision *</label>
                            <select name="review_status" id="review_status" class="form-select" required>
                                <option value="">-- Select Decision --</option>
                                <option value="Approved">Approve Proposal</option>
                                <option value="Modification Required">Request Modifications</option>
                                <option value="Rejected">Reject Proposal</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Supervisor Feedback *</label>
                            <textarea name="feedback" id="feedback" class="form-control" rows="5" required placeholder="Provide constructive review comments (mandatory for rejection or modification requests)..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-teal w-100">Submit Review</button>
                    </form>
                </div>
            </div>

            <div class="rpms-card">
                <div class="rpms-card-header"><h3 class="rpms-card-title">Past Reviews (<?= count($reviews) ?>)</h3></div>
                <div class="list-group list-group-flush">
                    <?php if (empty($reviews)): ?>
                        <div class="p-3 text-center text-muted small">No previous reviews.</div>
                    <?php else: ?>
                        <?php foreach ($reviews as $rev): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between mb-1">
                                    <?= statusBadge($rev['review_status']) ?>
                                    <span class="text-muted" style="font-size:0.72rem;"><?= e(timeAgo($rev['reviewed_at'])) ?></span>
                                </div>
                                <p class="small text-secondary mb-0"><?= nl2br(e($rev['feedback'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="rpms-card">
        <div class="rpms-card-header">
            <h2 class="rpms-card-title">Assigned Proposals for Review (<?= count($assignedList) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-rpms">
                <thead>
                    <tr>
                        <th>Project ID</th>
                        <th>Title &amp; Domain</th>
                        <th>Researcher</th>
                        <th>Submitted</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assignedList)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No projects assigned to you.</td></tr>
                    <?php else: ?>
                        <?php foreach ($assignedList as $al): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= e($al['project_code']) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($al['title']) ?></div>
                                    <div class="small text-muted"><?= e($al['research_domain']) ?></div>
                                </td>
                                <td><?= e($al['researcher_name']) ?></td>
                                <td class="small text-nowrap"><?= e($al['submitted_at']) ?></td>
                                <td><?= statusBadge($al['status']) ?></td>
                                <td class="text-end">
                                    <a href="?id=<?= (int)$al['id'] ?>" class="btn btn-sm btn-navy">Review Proposal</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
