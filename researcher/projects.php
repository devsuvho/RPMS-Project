<?php
/**
 * Researcher: My Research Projects
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['researcher']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

$viewProject = null;
$viewDocs = [];
$viewReviews = [];

if (!empty($_GET['view'])) {
    $vid = (int)$_GET['view'];
    $vStmt = $pdo->prepare(
        "SELECT p.*, s.name AS supervisor_name, s.email AS supervisor_email
         FROM projects p
         LEFT JOIN users s ON s.id = p.supervisor_id
         WHERE p.id = ? AND p.researcher_id = ? LIMIT 1"
    );
    $vStmt->execute([$vid, $uid]);
    $viewProject = $vStmt->fetch();

    if ($viewProject) {
        $dStmt = $pdo->prepare('SELECT * FROM project_documents WHERE project_id = ? ORDER BY uploaded_at DESC');
        $dStmt->execute([$vid]);
        $viewDocs = $dStmt->fetchAll();

        $rStmt = $pdo->prepare(
            'SELECT pr.*, u.name AS supervisor_name FROM project_reviews pr INNER JOIN users u ON u.id = pr.supervisor_id WHERE pr.project_id = ? ORDER BY pr.reviewed_at DESC'
        );
        $rStmt->execute([$vid]);
        $viewReviews = $rStmt->fetchAll();
    } else {
        setFlash('danger', 'Project not found or access denied.');
        header('Location: ' . BASE_URL . '/researcher/projects.php');
        exit;
    }
}

$stmt = $pdo->prepare(
    "SELECT p.*, s.name AS supervisor_name,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'Completed') AS completed_tasks
     FROM projects p
     LEFT JOIN users s ON s.id = p.supervisor_id
     WHERE p.researcher_id = ?
     ORDER BY p.updated_at DESC"
);
$stmt->execute([$uid]);
$projects = $stmt->fetchAll();

$pageTitle = 'My Projects';
$activeNav = 'projects';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($viewProject): ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <a href="<?= BASE_URL ?>/researcher/projects.php" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to My Projects
        </a>
        <?php if (in_array($viewProject['status'], ['Pending Review', 'Modification Required'], true)): ?>
            <a href="<?= BASE_URL ?>/researcher/edit_project.php?id=<?= (int)$viewProject['id'] ?>" class="btn btn-sm btn-teal">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Proposal
            </a>
        <?php endif; ?>
    </div>

    <div class="rpms-card mb-4">
        <div class="rpms-card-header">
            <div>
                <span class="badge badge-soft-teal me-2"><?= e($viewProject['project_code']) ?></span>
                <span class="fw-bold fs-5" style="color:var(--rpms-navy);"><?= e($viewProject['title']) ?></span>
            </div>
            <?= statusBadge($viewProject['status']) ?>
        </div>
        <div class="rpms-card-body">
            <div class="row g-3 mb-4 small">
                <div class="col-md-4"><strong>Research Domain:</strong> <?= e($viewProject['research_domain']) ?></div>
                <div class="col-md-4"><strong>Supervisor:</strong> <?= $viewProject['supervisor_name'] ? e($viewProject['supervisor_name']) : '<span class="text-muted">Not yet assigned</span>' ?></div>
                <div class="col-md-4"><strong>Submission Date:</strong> <?= e($viewProject['submitted_at']) ?></div>
            </div>
            <h6 class="fw-bold">Abstract</h6>
            <p class="text-secondary"><?= nl2br(e($viewProject['abstract'])) ?></p>
            <h6 class="fw-bold">Problem Statement</h6>
            <p class="text-secondary"><?= nl2br(e($viewProject['problem_statement'])) ?></p>
            <h6 class="fw-bold">Research Objectives</h6>
            <p class="text-secondary"><?= nl2br(e($viewProject['objectives'])) ?></p>
            <h6 class="fw-bold">Proposed Methodology</h6>
            <p class="text-secondary"><?= nl2br(e($viewProject['methodology'])) ?></p>
            <h6 class="fw-bold">Expected Outcomes</h6>
            <p class="text-secondary mb-0"><?= nl2br(e($viewProject['expected_outcomes'])) ?></p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="rpms-card h-100">
                <div class="rpms-card-header">
                    <h3 class="rpms-card-title">Project Documents (<?= count($viewDocs) ?>)</h3>
                    <a href="<?= BASE_URL ?>/researcher/documents.php?project_id=<?= (int)$viewProject['id'] ?>" class="btn btn-sm btn-outline-navy">Upload</a>
                </div>
                <div class="list-group list-group-flush">
                    <?php if (empty($viewDocs)): ?>
                        <div class="p-4 text-center text-muted small">No documents uploaded yet.</div>
                    <?php else: ?>
                        <?php foreach ($viewDocs as $doc): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-medium small"><?= e($doc['document_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= e($doc['file_type']) ?> &middot; <?= e(formatBytes((int)$doc['file_size'])) ?></div>
                                </div>
                                <a href="<?= BASE_URL ?>/download.php?id=<?= (int)$doc['id'] ?>" class="btn btn-sm btn-outline-navy"><i class="fa-solid fa-download"></i></a>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="rpms-card h-100">
                <div class="rpms-card-header"><h3 class="rpms-card-title">Supervisor Feedback</h3></div>
                <div class="list-group list-group-flush">
                    <?php if (empty($viewReviews)): ?>
                        <div class="p-4 text-center text-muted small">No supervisor reviews yet.</div>
                    <?php else: ?>
                        <?php foreach ($viewReviews as $rev): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="fw-semibold small"><?= e($rev['supervisor_name']) ?></span>
                                    <?= statusBadge($rev['review_status']) ?>
                                </div>
                                <p class="small text-secondary mb-1"><?= nl2br(e($rev['feedback'])) ?></p>
                                <div class="text-muted" style="font-size:0.72rem;"><?= e($rev['reviewed_at']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <p class="text-muted small mb-0">Track your submitted research proposals, unique project IDs, and approval statuses.</p>
        <a href="<?= BASE_URL ?>/researcher/create_project.php" class="btn btn-teal btn-sm">
            <i class="fa-solid fa-plus me-1"></i> Submit New Proposal
        </a>
    </div>

    <div class="rpms-card">
        <div class="rpms-card-header">
            <h2 class="rpms-card-title">My Research Proposals (<?= count($projects) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-rpms">
                <thead>
                    <tr>
                        <th>Project ID</th>
                        <th>Title &amp; Domain</th>
                        <th>Supervisor</th>
                        <th>Submitted</th>
                        <th>Tasks</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($projects)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No projects found. Click "Submit New Proposal" to begin.</td></tr>
                    <?php else: ?>
                        <?php foreach ($projects as $p): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= e($p['project_code']) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($p['title']) ?></div>
                                    <div class="small text-muted"><?= e($p['research_domain']) ?></div>
                                </td>
                                <td><?= $p['supervisor_name'] ? e($p['supervisor_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
                                <td class="text-nowrap small"><?= e($p['submitted_at']) ?></td>
                                <td class="small"><?= (int)$p['completed_tasks'] ?>/<?= (int)$p['total_tasks'] ?></td>
                                <td><?= statusBadge($p['status']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="?view=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-navy">View</a>
                                    <?php if (in_array($p['status'], ['Pending Review', 'Modification Required'], true)): ?>
                                        <a href="<?= BASE_URL ?>/researcher/edit_project.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <?php endif; ?>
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
