<?php
/**
 * Admin: Assign Supervisors to Research Projects
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['admin']);
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $projectId = (int)($_POST['project_id'] ?? 0);
    $supervisorId = (int)($_POST['supervisor_id'] ?? 0);

    if ($projectId <= 0 || $supervisorId <= 0) {
        setFlash('danger', 'Please select both a valid project and a supervisor.');
    } else {
        $projStmt = $pdo->prepare('SELECT id, project_code, title, researcher_id, status FROM projects WHERE id = ? LIMIT 1');
        $projStmt->execute([$projectId]);
        $project = $projStmt->fetch();

        $supStmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'supervisor' AND account_status = 'active' LIMIT 1");
        $supStmt->execute([$supervisorId]);
        $supervisor = $supStmt->fetch();

        if (!$project || !$supervisor) {
            setFlash('danger', 'Invalid project or inactive supervisor selected.');
        } else {
            try {
                $pdo->beginTransaction();

                $newStatus = $project['status'] === 'Pending Review' ? 'Under Review' : $project['status'];
                $upd = $pdo->prepare('UPDATE projects SET supervisor_id = ?, status = ?, updated_at = NOW() WHERE id = ?');
                $upd->execute([$supervisorId, $newStatus, $projectId]);

                createNotification(
                    $pdo,
                    $supervisorId,
                    sprintf('You have been assigned to supervise project %s: "%s".', $project['project_code'], $project['title']),
                    'supervisor_assigned',
                    BASE_URL . '/supervisor/review_project.php?id=' . $projectId
                );

                createNotification(
                    $pdo,
                    (int)$project['researcher_id'],
                    sprintf('Supervisor %s has been assigned to your project %s.', $supervisor['name'], $project['project_code']),
                    'supervisor_assigned',
                    BASE_URL . '/researcher/projects.php'
                );

                $pdo->commit();
                setFlash('success', sprintf('Assigned %s to %s (%s).', $supervisor['name'], $project['project_code'], $newStatus));
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                setFlash('danger', 'Failed to assign supervisor. Please try again.');
            }
        }
    }

    header('Location: ' . BASE_URL . '/admin/assign_supervisor.php');
    exit;
}

$selectedProjectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

$projects = $pdo->query(
    "SELECT p.id, p.project_code, p.title, p.research_domain, p.status, p.submitted_at,
            r.name AS researcher_name, p.supervisor_id, s.name AS supervisor_name
     FROM projects p
     INNER JOIN users r ON r.id = p.researcher_id
     LEFT JOIN users s ON s.id = p.supervisor_id
     ORDER BY (p.supervisor_id IS NULL) DESC, p.submitted_at DESC"
)->fetchAll();

$supervisors = $pdo->query(
    "SELECT id, name, department, institution,
            (SELECT COUNT(*) FROM projects p WHERE p.supervisor_id = users.id) AS assigned_count
     FROM users
     WHERE role = 'supervisor' AND account_status = 'active'
     ORDER BY name ASC"
)->fetchAll();

$pageTitle = 'Supervisor Assignment';
$activeNav = 'assign';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-solid fa-user-tie me-2 text-teal"></i>Assign Supervisor</h2>
            </div>
            <div class="rpms-card-body">
                <form method="post" class="needs-validation" novalidate>
                    <?= csrfField() ?>
                    <div class="mb-3">
                        <label for="project_id" class="form-label">Select Research Project *</label>
                        <select name="project_id" id="project_id" class="form-select" required>
                            <option value="">-- Choose Project --</option>
                            <?php foreach ($projects as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" <?= $selectedProjectId === (int)$p['id'] ? 'selected' : '' ?>>
                                    <?= e($p['project_code']) ?> — <?= e($p['title']) ?> (<?= $p['supervisor_name'] ? 'Current: ' . e($p['supervisor_name']) : 'Unassigned' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select a project.</div>
                    </div>

                    <div class="mb-3">
                        <label for="supervisor_id" class="form-label">Select Supervisor *</label>
                        <select name="supervisor_id" id="supervisor_id" class="form-select" required>
                            <option value="">-- Choose Supervisor --</option>
                            <?php foreach ($supervisors as $sup): ?>
                                <option value="<?= (int)$sup['id'] ?>">
                                    <?= e($sup['name']) ?> — <?= e($sup['department']) ?> (<?= (int)$sup['assigned_count'] ?> projects)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Please select a supervisor.</div>
                    </div>

                    <button type="submit" class="btn btn-teal w-100">
                        <i class="fa-solid fa-check me-1"></i> Save Supervisor Assignment
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Project Assignment Overview</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Project Title</th>
                            <th>Researcher</th>
                            <th>Supervisor</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $p): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= e($p['project_code']) ?></td>
                                <td><?= e($p['title']) ?></td>
                                <td><?= e($p['researcher_name']) ?></td>
                                <td>
                                    <?= $p['supervisor_name']
                                        ? '<span class="fw-medium">' . e($p['supervisor_name']) . '</span>'
                                        : '<span class="badge badge-soft-warning">Unassigned</span>' ?>
                                </td>
                                <td><?= statusBadge($p['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
