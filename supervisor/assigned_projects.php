<?php
/**
 * Supervisor: Assigned Projects & Completion Management
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['supervisor']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $projectId = (int)($_POST['project_id'] ?? 0);
    $newStatus = trim((string)($_POST['new_status'] ?? ''));

    if (in_array($newStatus, ['In Progress', 'Completed'], true)) {
        $chk = $pdo->prepare("SELECT id, project_code, researcher_id, status FROM projects WHERE id = ? AND supervisor_id = ? LIMIT 1");
        $chk->execute([$projectId, $uid]);
        $proj = $chk->fetch();
        if ($proj && in_array($proj['status'], ['Approved', 'In Progress'], true)) {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE projects SET status = ?, updated_at = NOW() WHERE id = ?')->execute([$newStatus, $projectId]);
            createNotification(
                $pdo,
                (int)$proj['researcher_id'],
                sprintf('Project %s status updated to "%s" by supervisor %s.', $proj['project_code'], $newStatus, $currentUser['name']),
                'project_status',
                BASE_URL . '/researcher/projects.php?view=' . $projectId
            );
            $pdo->commit();
            setFlash('success', "Project {$proj['project_code']} marked as {$newStatus}.");
        }
    }
    header('Location: ' . BASE_URL . '/supervisor/assigned_projects.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT p.*, r.name AS researcher_name, r.department AS researcher_dept,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'Completed') AS completed_tasks,
            (SELECT COUNT(*) FROM milestones m WHERE m.project_id = p.id) AS total_milestones,
            (SELECT COUNT(*) FROM milestones m WHERE m.project_id = p.id AND m.status = 'Completed') AS completed_milestones
     FROM projects p
     INNER JOIN users r ON r.id = p.researcher_id
     WHERE p.supervisor_id = ?
     ORDER BY p.updated_at DESC"
);
$stmt->execute([$uid]);
$projects = $stmt->fetchAll();

$pageTitle = 'Assigned Projects';
$activeNav = 'assigned';
include __DIR__ . '/../includes/header.php';
?>

<div class="rpms-card">
    <div class="rpms-card-header">
        <h2 class="rpms-card-title">My Assigned Research Projects (<?= count($projects) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-rpms">
            <thead>
                <tr>
                    <th>Project ID</th>
                    <th>Title &amp; Domain</th>
                    <th>Researcher</th>
                    <th>Tasks / Milestones</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($projects)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No research projects are currently assigned to you.</td></tr>
                <?php else: ?>
                    <?php foreach ($projects as $p): ?>
                        <tr>
                            <td class="fw-semibold text-nowrap"><?= e($p['project_code']) ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($p['title']) ?></div>
                                <div class="small text-muted"><?= e($p['research_domain']) ?></div>
                            </td>
                            <td>
                                <div><?= e($p['researcher_name']) ?></div>
                                <div class="small text-muted"><?= e($p['researcher_dept']) ?></div>
                            </td>
                            <td class="small">
                                <div>Tasks: <strong><?= (int)$p['completed_tasks'] ?>/<?= (int)$p['total_tasks'] ?></strong></div>
                                <div>Milestones: <strong><?= (int)$p['completed_milestones'] ?>/<?= (int)$p['total_milestones'] ?></strong></div>
                            </td>
                            <td><?= statusBadge($p['status']) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= BASE_URL ?>/supervisor/review_project.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-navy">Inspect / Review</a>
                                <?php if (in_array($p['status'], ['Approved', 'In Progress'], true)): ?>
                                    <form method="post" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="project_id" value="<?= (int)$p['id'] ?>">
                                        <input type="hidden" name="new_status" value="Completed">
                                        <button type="submit" class="btn btn-sm btn-teal" data-confirm="Mark project <?= e($p['project_code']) ?> as Completed?">
                                            Mark Completed
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
