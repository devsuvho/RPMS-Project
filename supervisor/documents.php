<?php
/**
 * Supervisor: Research Documents (Assigned Projects Only) (FR-23)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['supervisor']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

$selectedProjectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$projStmt = $pdo->prepare('SELECT id, project_code, title FROM projects WHERE supervisor_id = ? ORDER BY submitted_at DESC');
$projStmt->execute([$uid]);
$assignedProjects = $projStmt->fetchAll();

$docSql = "SELECT d.*, p.project_code, p.title AS project_title, u.name AS uploader_name
           FROM project_documents d
           INNER JOIN projects p ON p.id = d.project_id
           INNER JOIN users u ON u.id = d.uploaded_by
           WHERE p.supervisor_id = ?";
$params = [$uid];
if ($selectedProjectId > 0) {
    $docSql .= ' AND d.project_id = ?';
    $params[] = $selectedProjectId;
}
$docSql .= ' ORDER BY d.uploaded_at DESC';

$docStmt = $pdo->prepare($docSql);
$docStmt->execute($params);
$documents = $docStmt->fetchAll();

$pageTitle = 'Research Documents';
$activeNav = 'documents';
include __DIR__ . '/../includes/header.php';
?>

<div class="rpms-card">
    <div class="rpms-card-header">
        <h2 class="rpms-card-title">Assigned Project Documents (<?= count($documents) ?>)</h2>
        <form method="get" class="d-flex gap-2">
            <select name="project_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">All Assigned Projects</option>
                <?php foreach ($assignedProjects as $ap): ?>
                    <option value="<?= (int)$ap['id'] ?>" <?= $selectedProjectId === (int)$ap['id'] ? 'selected' : '' ?>>
                        <?= e($ap['project_code']) ?> — <?= e($ap['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-rpms">
            <thead>
                <tr>
                    <th>Document Name</th>
                    <th>Project</th>
                    <th>Uploaded By</th>
                    <th>Type &amp; Size</th>
                    <th>Uploaded</th>
                    <th class="text-end">Download</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($documents)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No documents found for your assigned projects.</td></tr>
                <?php else: ?>
                    <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($doc['document_name']) ?></td>
                            <td class="small text-nowrap"><?= e($doc['project_code']) ?></td>
                            <td class="small"><?= e($doc['uploader_name']) ?></td>
                            <td class="small text-nowrap">
                                <span class="badge badge-soft-primary"><?= e($doc['file_type']) ?></span>
                                <span class="text-muted ms-1"><?= e(formatBytes((int)$doc['file_size'])) ?></span>
                            </td>
                            <td class="small text-muted text-nowrap"><?= e(date('M d, Y', strtotime($doc['uploaded_at']))) ?></td>
                            <td class="text-end">
                                <a href="<?= BASE_URL ?>/download.php?id=<?= (int)$doc['id'] ?>" class="btn btn-sm btn-outline-navy">
                                    <i class="fa-solid fa-download me-1"></i> Download
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
