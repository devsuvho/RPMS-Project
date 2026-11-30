<?php
/**
 * Researcher: Project Milestones (FR-18)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['researcher']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_milestone') {
        $projectId   = (int)($_POST['project_id'] ?? 0);
        $title       = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $deadline    = trim((string)($_POST['deadline'] ?? ''));

        $pChk = $pdo->prepare("SELECT id FROM projects WHERE id = ? AND researcher_id = ? AND status IN ('Approved', 'In Progress') LIMIT 1");
        $pChk->execute([$projectId, $uid]);
        if (!$pChk->fetch()) {
            setFlash('danger', 'Milestones can only be added to Approved or In Progress projects.');
        } elseif ($title === '' || $deadline === '') {
            setFlash('danger', 'Milestone title and deadline are required.');
        } else {
            $ins = $pdo->prepare(
                "INSERT INTO milestones (project_id, title, description, deadline, status, created_at)
                 VALUES (?, ?, ?, ?, 'Pending', NOW())"
            );
            $ins->execute([$projectId, $title, $description ?: null, $deadline]);
            setFlash('success', 'Milestone created successfully.');
        }
    } elseif ($action === 'update_milestone') {
        $mid = (int)($_POST['milestone_id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? ''));
        if (in_array($status, ['Pending', 'In Progress', 'Completed', 'Delayed'], true)) {
            $upd = $pdo->prepare(
                'UPDATE milestones m
                 INNER JOIN projects p ON p.id = m.project_id
                 SET m.status = ?
                 WHERE m.id = ? AND p.researcher_id = ?'
            );
            $upd->execute([$status, $mid, $uid]);
            setFlash('success', 'Milestone status updated.');
        }
    } elseif ($action === 'delete_milestone') {
        $mid = (int)($_POST['milestone_id'] ?? 0);
        $del = $pdo->prepare(
            'DELETE m FROM milestones m INNER JOIN projects p ON p.id = m.project_id WHERE m.id = ? AND p.researcher_id = ?'
        );
        $del->execute([$mid, $uid]);
        setFlash('info', 'Milestone removed.');
    }

    header('Location: ' . BASE_URL . '/researcher/milestones.php');
    exit;
}

$eligibleStmt = $pdo->prepare(
    "SELECT id, project_code, title FROM projects WHERE researcher_id = ? AND status IN ('Approved', 'In Progress') ORDER BY submitted_at DESC"
);
$eligibleStmt->execute([$uid]);
$eligibleProjects = $eligibleStmt->fetchAll();

$mStmt = $pdo->prepare(
    "SELECT m.*, p.project_code, p.title AS project_title
     FROM milestones m
     INNER JOIN projects p ON p.id = m.project_id
     WHERE p.researcher_id = ?
     ORDER BY m.deadline ASC"
);
$mStmt->execute([$uid]);
$milestones = $mStmt->fetchAll();

$pageTitle = 'Project Milestones';
$activeNav = 'milestones';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-solid fa-flag-checkered me-2 text-teal"></i>Define Milestone</h2>
            </div>
            <div class="rpms-card-body">
                <?php if (empty($eligibleProjects)): ?>
                    <div class="alert alert-info small mb-0">
                        You need at least one <strong>Approved</strong> or <strong>In Progress</strong> project to define milestones.
                    </div>
                <?php else: ?>
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="create_milestone">

                        <div class="mb-3">
                            <label class="form-label">Project *</label>
                            <select name="project_id" class="form-select" required>
                                <?php foreach ($eligibleProjects as $ep): ?>
                                    <option value="<?= (int)$ep['id'] ?>"><?= e($ep['project_code']) ?> — <?= e($ep['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Milestone Title *</label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g., M2: Experiment Evaluation">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Target Deadline *</label>
                            <input type="date" name="deadline" class="form-control" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-teal w-100">Add Milestone</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Defined Milestones (<?= count($milestones) ?>)</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Milestone</th>
                            <th>Project</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($milestones)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No milestones defined yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($milestones as $m): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($m['title']) ?></div>
                                        <?php if (!empty($m['description'])): ?>
                                            <div class="small text-muted"><?= e($m['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small fw-medium text-nowrap"><?= e($m['project_code']) ?></td>
                                    <td class="small text-nowrap"><?= e($m['deadline']) ?></td>
                                    <td>
                                        <form method="post">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="update_milestone">
                                            <input type="hidden" name="milestone_id" value="<?= (int)$m['id'] ?>">
                                            <select name="status" class="form-select form-select-sm" style="width:130px;" onchange="this.form.submit()">
                                                <?php foreach (['Pending', 'In Progress', 'Completed', 'Delayed'] as $st): ?>
                                                    <option value="<?= e($st) ?>" <?= $m['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="text-end">
                                        <form method="post" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_milestone">
                                            <input type="hidden" name="milestone_id" value="<?= (int)$m['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Delete this milestone?">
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
