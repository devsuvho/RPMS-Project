<?php
/**
 * Admin: All Research Projects & Progress Monitoring
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['admin']);
$pdo = getDB();

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));

$sql = "SELECT p.*, r.name AS researcher_name, r.department AS researcher_dept, s.name AS supervisor_name,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
               (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'Completed') AS completed_tasks,
               (SELECT COUNT(*) FROM project_documents d WHERE d.project_id = p.id) AS doc_count
        FROM projects p
        INNER JOIN users r ON r.id = p.researcher_id
        LEFT JOIN users s ON s.id = p.supervisor_id
        WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= ' AND (p.project_code LIKE ? OR p.title LIKE ? OR p.research_domain LIKE ? OR r.name LIKE ?)';
    $like = '%' . $search . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}
if ($statusFilter !== '') {
    $sql .= ' AND p.status = ?';
    $params[] = $statusFilter;
}
$sql .= ' ORDER BY p.updated_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Optional single project detail view
$viewProject = null;
$viewDocs = [];
$viewReviews = [];
if (!empty($_GET['view'])) {
    $vid = (int)$_GET['view'];
    $vStmt = $pdo->prepare(
        "SELECT p.*, r.name AS researcher_name, r.email AS researcher_email, s.name AS supervisor_name
         FROM projects p
         INNER JOIN users r ON r.id = p.researcher_id
         LEFT JOIN users s ON s.id = p.supervisor_id
         WHERE p.id = ? LIMIT 1"
    );
    $vStmt->execute([$vid]);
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
    }
}

$statuses = ['Pending Review', 'Under Review', 'Approved', 'Rejected', 'Modification Required', 'In Progress', 'Completed'];

$pageTitle = 'Research Projects';
$activeNav = 'projects';
include __DIR__ . '/../includes/header.php';
?>

<?php if ($viewProject): ?>
    <div class="mb-3">
        <a href="<?= BASE_URL ?>/admin/projects.php" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to All Projects
        </a>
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
                <div class="col-md-3"><strong>Researcher:</strong> <?= e($viewProject['researcher_name']) ?></div>
                <div class="col-md-3"><strong>Supervisor:</strong> <?= $viewProject['supervisor_name'] ? e($viewProject['supervisor_name']) : '<span class="text-warning">Unassigned</span>' ?></div>
                <div class="col-md-3"><strong>Domain:</strong> <?= e($viewProject['research_domain']) ?></div>
                <div class="col-md-3"><strong>Submitted:</strong> <?= e($viewProject['submitted_at']) ?></div>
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
                <div class="rpms-card-header"><h3 class="rpms-card-title">Uploaded Documents (<?= count($viewDocs) ?>)</h3></div>
                <div class="list-group list-group-flush">
                    <?php if (empty($viewDocs)): ?>
                        <div class="p-4 text-center text-muted small">No documents uploaded yet.</div>
                    <?php else: ?>
                        <?php foreach ($viewDocs as $doc): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-medium small"><?= e($doc['document_name']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= e($doc['file_type']) ?> &middot; <?= e(formatBytes((int)$doc['file_size'])) ?></div>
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
                <div class="rpms-card-header"><h3 class="rpms-card-title">Supervisor Review History</h3></div>
                <div class="list-group list-group-flush">
                    <?php if (empty($viewReviews)): ?>
                        <div class="p-4 text-center text-muted small">No reviews recorded yet.</div>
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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <form method="get" class="d-flex flex-wrap gap-2">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" style="width:250px;" placeholder="Search code, title, domain, researcher...">
            <select name="status" class="form-select form-select-sm" style="width:180px;">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $st): ?>
                    <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-navy">Filter</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a href="<?= BASE_URL ?>/admin/projects.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <a href="<?= BASE_URL ?>/admin/assign_supervisor.php" class="btn btn-sm btn-teal">
            <i class="fa-solid fa-user-tie me-1"></i> Assign Supervisors
        </a>
    </div>

    <div class="rpms-card">
        <div class="rpms-card-header">
            <h2 class="rpms-card-title">All Research Projects (<?= count($projects) ?>)</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-rpms">
                <thead>
                    <tr>
                        <th>Project ID</th>
                        <th>Title &amp; Domain</th>
                        <th>Researcher</th>
                        <th>Supervisor</th>
                        <th>Task Progress</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($projects)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No projects found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($projects as $p): ?>
                            <?php
                            $pct = (int)$p['total_tasks'] > 0 ? round(((int)$p['completed_tasks'] / (int)$p['total_tasks']) * 100) : 0;
                            ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= e($p['project_code']) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($p['title']) ?></div>
                                    <div class="small text-muted"><?= e($p['research_domain']) ?> &middot; <?= (int)$p['doc_count'] ?> docs</div>
                                </td>
                                <td><?= e($p['researcher_name']) ?></td>
                                <td><?= $p['supervisor_name'] ? e($p['supervisor_name']) : '<span class="badge badge-soft-warning">Unassigned</span>' ?></td>
                                <td style="min-width:130px;">
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span><?= (int)$p['completed_tasks'] ?>/<?= (int)$p['total_tasks'] ?></span>
                                        <span><?= $pct ?>%</span>
                                    </div>
                                    <div class="progress" style="height:6px;">
                                        <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
                                    </div>
                                </td>
                                <td><?= statusBadge($p['status']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="?view=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-navy">View</a>
                                    <a href="<?= BASE_URL ?>/admin/assign_supervisor.php?project_id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-secondary">Supervisor</a>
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
