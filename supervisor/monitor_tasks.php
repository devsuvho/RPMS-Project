<?php
/**
 * Supervisor: Task & Milestone Monitoring (Assigned Projects Only)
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

$taskSql = "SELECT t.*, p.project_code, r.name AS researcher_name
            FROM tasks t
            INNER JOIN projects p ON p.id = t.project_id
            INNER JOIN users r ON r.id = t.researcher_id
            WHERE p.supervisor_id = ?";
$params = [$uid];
if ($selectedProjectId > 0) {
    $taskSql .= ' AND t.project_id = ?';
    $params[] = $selectedProjectId;
}
$taskSql .= " ORDER BY FIELD(t.status, 'Overdue', 'In Progress', 'Not Started', 'Completed'), t.due_date ASC";

$tStmt = $pdo->prepare($taskSql);
$tStmt->execute($params);
$tasks = $tStmt->fetchAll();

$mSql = "SELECT m.*, p.project_code
         FROM milestones m
         INNER JOIN projects p ON p.id = m.project_id
         WHERE p.supervisor_id = ?";
$mParams = [$uid];
if ($selectedProjectId > 0) {
    $mSql .= ' AND m.project_id = ?';
    $mParams[] = $selectedProjectId;
}
$mSql .= ' ORDER BY m.deadline ASC';

$mStmt = $pdo->prepare($mSql);
$mStmt->execute($mParams);
$milestones = $mStmt->fetchAll();

$pageTitle = 'Task & Milestone Monitoring';
$activeNav = 'tasks';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted small mb-0">Monitor researcher task execution, upcoming deadlines, and milestone progress.</p>
    <form method="get" class="d-flex gap-2">
        <select name="project_id" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="0">All Assigned Projects</option>
            <?php foreach ($assignedProjects as $ap): ?>
                <option value="<?= (int)$ap['id'] ?>" <?= $selectedProjectId === (int)$ap['id'] ? 'selected' : '' ?>>
                    <?= e($ap['project_code']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="rpms-card mb-4">
    <div class="rpms-card-header">
        <h2 class="rpms-card-title">Project Tasks (<?= count($tasks) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-rpms">
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Project</th>
                    <th>Researcher</th>
                    <th>Priority</th>
                    <th>Deadline</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tasks)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No tasks recorded for your assigned projects.</td></tr>
                <?php else: ?>
                    <?php foreach ($tasks as $t): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($t['title']) ?></div>
                                <?php if (!empty($t['description'])): ?>
                                    <div class="small text-muted"><?= e($t['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-nowrap fw-medium"><?= e($t['project_code']) ?></td>
                            <td class="small"><?= e($t['researcher_name']) ?></td>
                            <td><?= priorityBadge($t['priority']) ?></td>
                            <td class="small text-nowrap <?= $t['status'] === 'Overdue' ? 'text-danger fw-bold' : '' ?>"><?= e($t['due_date']) ?></td>
                            <td><?= statusBadge($t['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="rpms-card">
    <div class="rpms-card-header">
        <h2 class="rpms-card-title">Project Milestones (<?= count($milestones) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-rpms">
            <thead>
                <tr>
                    <th>Milestone</th>
                    <th>Project</th>
                    <th>Deadline</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($milestones)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-4">No milestones defined for your assigned projects.</td></tr>
                <?php else: ?>
                    <?php foreach ($milestones as $m): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($m['title']) ?></div>
                                <?php if (!empty($m['description'])): ?>
                                    <div class="small text-muted"><?= e($m['description']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="small text-nowrap fw-medium"><?= e($m['project_code']) ?></td>
                            <td class="small text-nowrap"><?= e($m['deadline']) ?></td>
                            <td><?= statusBadge($m['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
