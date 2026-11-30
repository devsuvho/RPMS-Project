<?php
/**
 * Researcher: Project-Wise Document Management (FR-07, FR-22, FR-23)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['researcher']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'upload_doc') {
        $projectId = (int)($_POST['project_id'] ?? 0);
        $docTitle  = trim((string)($_POST['document_name'] ?? ''));

        $pStmt = $pdo->prepare('SELECT id, project_code, supervisor_id FROM projects WHERE id = ? AND researcher_id = ? LIMIT 1');
        $pStmt->execute([$projectId, $uid]);
        $proj = $pStmt->fetch();

        if (!$proj) {
            setFlash('danger', 'Invalid project selected.');
        } elseif (empty($_FILES['document_file'])) {
            setFlash('danger', 'Please select a file to upload.');
        } else {
            $res = handleDocumentUpload($pdo, $projectId, $proj['project_code'], $uid, $_FILES['document_file'], $docTitle);
            if ($res['success']) {
                if (!empty($proj['supervisor_id'])) {
                    createNotification(
                        $pdo,
                        (int)$proj['supervisor_id'],
                        sprintf('New document uploaded to project %s by %s.', $proj['project_code'], $currentUser['name']),
                        'document_uploaded',
                        BASE_URL . '/supervisor/documents.php?project_id=' . $projectId
                    );
                }
                setFlash('success', 'Document uploaded successfully.');
            } else {
                setFlash('danger', $res['error']);
            }
        }
    } elseif ($action === 'delete_doc') {
        $docId = (int)($_POST['doc_id'] ?? 0);
        $dStmt = $pdo->prepare(
            'SELECT d.id, d.file_path FROM project_documents d INNER JOIN projects p ON p.id = d.project_id WHERE d.id = ? AND p.researcher_id = ? LIMIT 1'
        );
        $dStmt->execute([$docId, $uid]);
        $doc = $dStmt->fetch();
        if ($doc) {
            $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $doc['file_path']);
            if (is_file($abs)) {
                @unlink($abs);
            }
            $pdo->prepare('DELETE FROM project_documents WHERE id = ?')->execute([$docId]);
            setFlash('info', 'Document deleted.');
        }
    }

    header('Location: ' . BASE_URL . '/researcher/documents.php');
    exit;
}

$selectedProjectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$projStmt = $pdo->prepare('SELECT id, project_code, title FROM projects WHERE researcher_id = ? ORDER BY submitted_at DESC');
$projStmt->execute([$uid]);
$myProjects = $projStmt->fetchAll();

$docSql = "SELECT d.*, p.project_code, p.title AS project_title
           FROM project_documents d
           INNER JOIN projects p ON p.id = d.project_id
           WHERE p.researcher_id = ?";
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

<div class="row g-4">
    <div class="col-lg-4">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-solid fa-file-arrow-up me-2 text-teal"></i>Upload Document</h2>
            </div>
            <div class="rpms-card-body">
                <?php if (empty($myProjects)): ?>
                    <div class="alert alert-info small mb-0">Submit a research proposal first to upload documents.</div>
                <?php else: ?>
                    <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="upload_doc">

                        <div class="mb-3">
                            <label class="form-label">Project *</label>
                            <select name="project_id" class="form-select" required>
                                <?php foreach ($myProjects as $mp): ?>
                                    <option value="<?= (int)$mp['id'] ?>" <?= $selectedProjectId === (int)$mp['id'] ? 'selected' : '' ?>>
                                        <?= e($mp['project_code']) ?> — <?= e($mp['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Document Title (Optional)</label>
                            <input type="text" name="document_name" class="form-control" placeholder="e.g., Literature Review Draft v2">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Select File *</label>
                            <input type="file" name="document_file" class="form-control" accept=".pdf,.doc,.docx,.csv,.xlsx,.zip" required>
                            <div class="form-text">Allowed: PDF, DOC, DOCX, CSV, XLSX, ZIP (Max 10 MB).</div>
                        </div>

                        <button type="submit" class="btn btn-teal w-100">Upload File</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Project Document Repository (<?= count($documents) ?>)</h2>
                <form method="get" class="d-flex gap-2">
                    <select name="project_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0">All Projects</option>
                        <?php foreach ($myProjects as $mp): ?>
                            <option value="<?= (int)$mp['id'] ?>" <?= $selectedProjectId === (int)$mp['id'] ? 'selected' : '' ?>>
                                <?= e($mp['project_code']) ?>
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
                            <th>Type &amp; Size</th>
                            <th>Uploaded</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($documents)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No documents uploaded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($documents as $doc): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($doc['document_name']) ?></td>
                                    <td class="small text-nowrap"><?= e($doc['project_code']) ?></td>
                                    <td class="small text-nowrap">
                                        <span class="badge badge-soft-primary"><?= e($doc['file_type']) ?></span>
                                        <span class="text-muted ms-1"><?= e(formatBytes((int)$doc['file_size'])) ?></span>
                                    </td>
                                    <td class="small text-muted text-nowrap"><?= e(date('M d, Y', strtotime($doc['uploaded_at']))) ?></td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= BASE_URL ?>/download.php?id=<?= (int)$doc['id'] ?>" class="btn btn-sm btn-outline-navy" title="Download">
                                            <i class="fa-solid fa-download"></i>
                                        </a>
                                        <form method="post" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_doc">
                                            <input type="hidden" name="doc_id" value="<?= (int)$doc['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Delete this document?">
                                                <i class="fa-regular fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
