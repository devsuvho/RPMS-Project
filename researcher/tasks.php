<?php
/**
 * Researcher: Task Management (FR-17, FR-19)
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['researcher']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_task') {
        $projectId   = (int)($_POST['project_id'] ?? 0);
        $title       = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $priority    = trim((string)($_POST['priority'] ?? 'Medium'));
        $startDate   = trim((string)($_POST['start_date'] ?? ''));
        $dueDate     = trim((string)($_POST['due_date'] ?? ''));
        $status      = trim((string)($_POST['status'] ?? 'Not Started'));

        // Verify ownership & approved/active state
        $pChk = $pdo->prepare("SELECT id, status FROM projects WHERE id = ? AND researcher_id = ? AND status IN ('Approved', 'In Progress') LIMIT 1");
        $pChk->execute([$projectId, $uid]);
        $proj = $pChk->fetch();

        if (!$proj) {
            setFlash('danger', 'Tasks can only be added to your Approved or In Progress projects.');
        } elseif ($title === '' || !in_array($priority, ['Low', 'Medium', 'High', 'Critical'], true) || !in_array($status, ['Not Started', 'In Progress', 'Completed', 'Overdue'], true) || $startDate === '' || $dueDate === '') {
            setFlash('danger', 'Please fill in all required task fields.');
        } elseif ($dueDate < $startDate) {
            setFlash('danger', 'Deadline cannot be earlier than the start date.');
        } else {
            if ($dueDate < date('Y-m-d') && in_array($status, ['Not Started', 'In Progress'], true)) {
                $status = 'Overdue';
            }
            $pdo->beginTransaction();
            $ins = $pdo->prepare(
                'INSERT INTO tasks (project_id, researcher_id, title, description, priority, start_date, due_date, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
            );
            $ins->execute([$projectId, $uid, $title, $description ?: null, $priority, $startDate, $dueDate, $status]);

            if ($proj['status'] === 'Approved') {
                $pdo->prepare("UPDATE projects SET status = 'In Progress' WHERE id = ?")->execute([$projectId]);
            }
            $pdo->commit();
            setFlash('success', 'Task created successfully.');
        }
    } elseif ($action === 'update_status') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $newStatus = trim((string)($_POST['status'] ?? ''));
        if (in_array($newStatus, ['Not Started', 'In Progress', 'Completed', 'Overdue'], true)) {
            $upd = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND researcher_id = ?');
            $upd->execute([$newStatus, $taskId, $uid]);
            setFlash('success', 'Task status updated.');
        }
    } elseif ($action === 'delete_task') {
        $taskId = (int)($_POST['task_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND researcher_id = ?');
        $del->execute([$taskId, $uid]);
        setFlash('info', 'Task deleted.');
    }

    header('Location: ' . BASE_URL . '/researcher/tasks.php');
    exit;
}

// Approved / In Progress projects eligible for tasks
$eligibleStmt = $pdo->prepare(
    "SELECT id, project_code, title FROM projects WHERE researcher_id = ? AND status IN ('Approved', 'In Progress') ORDER BY submitted_at DESC"
);
$eligibleStmt->execute([$uid]);
$eligibleProjects = $eligibleStmt->fetchAll();

// All tasks for this researcher
$tasksStmt = $pdo->prepare(
    "SELECT t.*, p.project_code, p.title AS project_title
     FROM tasks t
     INNER JOIN projects p ON p.id = t.project_id
     WHERE t.researcher_id = ?
     ORDER BY FIELD(t.status, 'Overdue', 'In Progress', 'Not Started', 'Completed'), t.due_date ASC"
);
$tasksStmt->execute([$uid]);
$tasks = $tasksStmt->fetchAll();

$pageTitle = 'Research Tasks';
$activeNav = 'tasks';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-solid fa-plus-circle me-2 text-teal"></i>Create Task</h2>
            </div>
            <div class="rpms-card-body">
                <?php if (empty($eligibleProjects)): ?>
                    <div class="alert alert-info small mb-0">
                        You need at least one <strong>Approved</strong> or <strong>In Progress</strong> project before creating tasks.
                    </div>
                <?php else: ?>
                    <form method="post" class="needs-validation" novalidate>
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="create_task">

                        <div class="mb-3">
                            <label class="form-label">Project *</label>
                            <select name="project_id" class="form-select" required>
                                <?php foreach ($eligibleProjects as $ep): ?>
                                    <option value="<?= (int)$ep['id'] ?>"><?= e($ep['project_code']) ?> — <?= e($ep['title']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Task Title *</label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g., Prepare dataset preprocessing script">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Optional task details..."></textarea>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Priority *</label>
                                <select name="priority" class="form-select" required>
                                    <option value="Low">Low</option>
                                    <option value="Medium" selected>Medium</option>
                                    <option value="High">High</option>
                                    <option value="Critical">Critical</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Status *</label>
                                <select name="status" class="form-select" required>
                                    <option value="Not Started">Not Started</option>
                                    <option value="In Progress">In Progress</option>
                                    <option value="Completed">Completed</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Start Date *</label>
                                <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Deadline *</label>
                                <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-teal w-100">Add Task</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">My Research Tasks (<?= count($tasks) ?>)</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Task &amp; Project</th>
                            <th>Priority</th>
                            <th>Timeline</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tasks)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No tasks created yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($tasks as $t): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= e($t['title']) ?></div>
                                        <div class="small text-muted"><?= e($t['project_code']) ?></div>
                                        <?php if (!empty($t['description'])): ?>
                                            <div class="small text-secondary mt-1"><?= e($t['description']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= priorityBadge($t['priority']) ?></td>
                                    <td class="small text-nowrap">
                                        <div>Start: <?= e($t['start_date']) ?></div>
                                        <div class="<?= $t['status'] === 'Overdue' ? 'text-danger fw-semibold' : '' ?>">Due: <?= e($t['due_date']) ?></div>
                                    </td>
                                    <td>
                                        <form method="post">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                                            <select name="status" class="form-select form-select-sm" style="width:135px;" onchange="this.form.submit()">
                                                <?php foreach (['Not Started', 'In Progress', 'Completed', 'Overdue'] as $st): ?>
                                                    <option value="<?= e($st) ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    </td>
                                    <td class="text-end">
                                        <form method="post" class="d-inline">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete_task">
                                            <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Delete this task?">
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
