<?php
/**
 * Researcher: Edit Proposal Before Approval (FR-08)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['researcher']);
$pdo = getDB();
$uid = (int)$currentUser['id'];
$projectId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ? AND researcher_id = ? LIMIT 1');
$stmt->execute([$projectId, $uid]);
$project = $stmt->fetch();

if (!$project) {
    setFlash('danger', 'Project not found or access denied.');
    header('Location: ' . BASE_URL . '/researcher/projects.php');
    exit;
}

if (!in_array($project['status'], ['Pending Review', 'Modification Required'], true)) {
    setFlash('warning', 'Proposals can only be edited while in Pending Review or Modification Required status.');
    header('Location: ' . BASE_URL . '/researcher/projects.php?view=' . $projectId);
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title             = trim((string)($_POST['title'] ?? ''));
    $researchDomain    = trim((string)($_POST['research_domain'] ?? ''));
    $abstract          = trim((string)($_POST['abstract'] ?? ''));
    $problemStatement  = trim((string)($_POST['problem_statement'] ?? ''));
    $objectives        = trim((string)($_POST['objectives'] ?? ''));
    $methodology       = trim((string)($_POST['methodology'] ?? ''));
    $expectedOutcomes  = trim((string)($_POST['expected_outcomes'] ?? ''));

    if (strlen($title) < 5 || $researchDomain === '' || $abstract === '' || $problemStatement === '' || $objectives === '' || $methodology === '' || $expectedOutcomes === '') {
        $errors[] = 'All proposal fields are required (title min 5 chars).';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $nextStatus = ($project['status'] === 'Modification Required' && !empty($project['supervisor_id']))
                ? 'Under Review'
                : $project['status'];

            $upd = $pdo->prepare(
                'UPDATE projects
                 SET title = ?, research_domain = ?, abstract = ?, problem_statement = ?,
                     objectives = ?, methodology = ?, expected_outcomes = ?, status = ?, updated_at = NOW()
                 WHERE id = ? AND researcher_id = ?'
            );
            $upd->execute([
                $title, $researchDomain, $abstract, $problemStatement,
                $objectives, $methodology, $expectedOutcomes, $nextStatus,
                $projectId, $uid
            ]);

            if (!empty($project['supervisor_id']) && $project['status'] === 'Modification Required') {
                createNotification(
                    $pdo,
                    (int)$project['supervisor_id'],
                    sprintf('Researcher %s updated proposal %s following your modification request.', $currentUser['name'], $project['project_code']),
                    'proposal_updated',
                    BASE_URL . '/supervisor/review_project.php?id=' . $projectId
                );
            }

            $pdo->commit();
            setFlash('success', 'Proposal ' . $project['project_code'] . ' updated successfully.');
            header('Location: ' . BASE_URL . '/researcher/projects.php?view=' . $projectId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Failed to update proposal. Please try again.';
        }
    }
}

$pageTitle = 'Edit Proposal ' . $project['project_code'];
$activeNav = 'projects';
include __DIR__ . '/../includes/header.php';
?>

<div class="mb-3">
    <a href="<?= BASE_URL ?>/researcher/projects.php?view=<?= (int)$project['id'] ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Project
    </a>
</div>

<div class="rpms-card">
    <div class="rpms-card-header">
        <h2 class="rpms-card-title">Edit Proposal: <?= e($project['project_code']) ?></h2>
        <?= statusBadge($project['status']) ?>
    </div>
    <div class="rpms-card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger small"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>

        <form method="post" class="needs-validation" novalidate>
            <?= csrfField() ?>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Project Title *</label>
                    <input type="text" name="title" class="form-control" value="<?= e($project['title']) ?>" required minlength="5">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Research Domain *</label>
                    <input type="text" name="research_domain" class="form-control" value="<?= e($project['research_domain']) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Abstract *</label>
                    <textarea name="abstract" class="form-control" rows="3" required><?= e($project['abstract']) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Problem Statement *</label>
                    <textarea name="problem_statement" class="form-control" rows="3" required><?= e($project['problem_statement']) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Objectives *</label>
                    <textarea name="objectives" class="form-control" rows="4" required><?= e($project['objectives']) ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Methodology *</label>
                    <textarea name="methodology" class="form-control" rows="4" required><?= e($project['methodology']) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Expected Outcomes *</label>
                    <textarea name="expected_outcomes" class="form-control" rows="3" required><?= e($project['expected_outcomes']) ?></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="<?= BASE_URL ?>/researcher/projects.php?view=<?= (int)$project['id'] ?>" class="btn btn-light border">Cancel</a>
                <button type="submit" class="btn btn-teal px-4">Save &amp; Resubmit</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
