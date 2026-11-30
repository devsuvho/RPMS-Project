<?php
/**
 * Administrator Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['admin']);
$pdo = getDB();

// KPI Statistics
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalResearchers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'researcher'")->fetchColumn();
$totalSupervisors = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'supervisor'")->fetchColumn();
$totalProjects = (int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$pendingApprovals = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status IN ('Pending Review', 'Under Review')")->fetchColumn();
$completedProjects = (int)$pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'Completed'")->fetchColumn();

// Chart 1: Project Status Distribution
$statusStmt = $pdo->query('SELECT status, COUNT(*) AS cnt FROM projects GROUP BY status');
$statusRows = $statusStmt->fetchAll();
$statusLabels = array_column($statusRows, 'status');
$statusCounts = array_map('intval', array_column($statusRows, 'cnt'));

// Chart 2: Monthly Project Submissions (last 6 months / all months in DB)
$monthStmt = $pdo->query(
    "SELECT DATE_FORMAT(submitted_at, '%Y-%m') AS ym, DATE_FORMAT(submitted_at, '%b %Y') AS label, COUNT(*) AS cnt
     FROM projects
     GROUP BY ym, label
     ORDER BY ym ASC
     LIMIT 12"
);
$monthRows = $monthStmt->fetchAll();
$monthLabels = array_column($monthRows, 'label');
$monthCounts = array_map('intval', array_column($monthRows, 'cnt'));

// Chart 3: User Role Distribution
$roleStmt = $pdo->query('SELECT role, COUNT(*) AS cnt FROM users GROUP BY role');
$roleRows = $roleStmt->fetchAll();
$roleLabels = array_map(fn($r) => ucfirst($r), array_column($roleRows, 'role'));
$roleCounts = array_map('intval', array_column($roleRows, 'cnt'));

// Tables
$recentProjects = $pdo->query(
    "SELECT p.*, r.name AS researcher_name, s.name AS supervisor_name
     FROM projects p
     INNER JOIN users r ON r.id = p.researcher_id
     LEFT JOIN users s ON s.id = p.supervisor_id
     ORDER BY p.updated_at DESC
     LIMIT 6"
)->fetchAll();

$recentUsers = $pdo->query(
    'SELECT id, name, email, role, department, account_status, created_at
     FROM users ORDER BY created_at DESC LIMIT 6'
)->fetchAll();

$unassignedProjects = $pdo->query(
    "SELECT p.id, p.project_code, p.title, p.research_domain, p.submitted_at, r.name AS researcher_name
     FROM projects p
     INNER JOIN users r ON r.id = p.researcher_id
     WHERE p.supervisor_id IS NULL
     ORDER BY p.submitted_at ASC
     LIMIT 6"
)->fetchAll();

// Recent System Activity (combined recent reviews, submissions, registrations)
$activityStmt = $pdo->query(
    "(SELECT CONCAT('Proposal ', project_code, ' submitted') AS summary, submitted_at AS ts, 'submission' AS kind FROM projects)
     UNION ALL
     (SELECT CONCAT('Review (', review_status, ') on project #', project_id) AS summary, reviewed_at AS ts, 'review' AS kind FROM project_reviews)
     UNION ALL
     (SELECT CONCAT('User registered: ', name, ' (', role, ')') AS summary, created_at AS ts, 'user' AS kind FROM users)
     ORDER BY ts DESC LIMIT 8"
);
$activities = $activityStmt->fetchAll();

$pageTitle = 'Administrator Dashboard';
$activeNav = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Users</div>
                <div class="stat-value"><?= $totalUsers ?></div>
            </div>
            <div class="stat-icon stat-icon-navy"><i class="fa-solid fa-users"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Researchers</div>
                <div class="stat-value"><?= $totalResearchers ?></div>
            </div>
            <div class="stat-icon stat-icon-teal"><i class="fa-solid fa-flask"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Supervisors</div>
                <div class="stat-value"><?= $totalSupervisors ?></div>
            </div>
            <div class="stat-icon stat-icon-indigo"><i class="fa-solid fa-user-tie"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Projects</div>
                <div class="stat-value"><?= $totalProjects ?></div>
            </div>
            <div class="stat-icon stat-icon-navy"><i class="fa-solid fa-folder-open"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Pending</div>
                <div class="stat-value"><?= $pendingApprovals ?></div>
            </div>
            <div class="stat-icon stat-icon-amber"><i class="fa-solid fa-hourglass-half"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Completed</div>
                <div class="stat-value"><?= $completedProjects ?></div>
            </div>
            <div class="stat-icon stat-icon-emerald"><i class="fa-solid fa-circle-check"></i></div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Project Status Distribution</h2>
            </div>
            <div class="rpms-card-body">
                <canvas id="statusChart" height="230"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Monthly Project Submissions</h2>
            </div>
            <div class="rpms-card-body">
                <canvas id="monthlyChart" height="230"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">User Role Distribution</h2>
            </div>
            <div class="rpms-card-body">
                <canvas id="roleChart" height="230"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Pending Supervisor Assignments & Recent Activity -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-solid fa-user-plus me-2 text-warning"></i>Pending Supervisor Assignments</h2>
                <a href="<?= BASE_URL ?>/admin/assign_supervisor.php" class="btn btn-sm btn-teal">Assign Supervisors</a>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Title</th>
                            <th>Researcher</th>
                            <th>Submitted</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($unassignedProjects)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">All projects currently have an assigned supervisor.</td></tr>
                        <?php else: ?>
                            <?php foreach ($unassignedProjects as $up): ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap"><?= e($up['project_code']) ?></td>
                                    <td><?= e($up['title']) ?></td>
                                    <td><?= e($up['researcher_name']) ?></td>
                                    <td class="text-nowrap"><?= e($up['submitted_at']) ?></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/admin/assign_supervisor.php?project_id=<?= (int)$up['id'] ?>" class="btn btn-sm btn-outline-navy">Assign</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i>Recent System Activity</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($activities)): ?>
                    <div class="p-4 text-center text-muted small">No recent activity.</div>
                <?php else: ?>
                    <?php foreach ($activities as $act): ?>
                        <div class="list-group-item px-3 py-2 d-flex justify-content-between align-items-center gap-2">
                            <div class="small text-dark"><?= e($act['summary']) ?></div>
                            <span class="text-muted text-nowrap" style="font-size:0.75rem;"><?= e(timeAgo($act['ts'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent Research Projects & Recently Registered Users -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Recent Research Projects</h2>
                <a href="<?= BASE_URL ?>/admin/projects.php" class="btn btn-sm btn-outline-navy">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Project ID</th>
                            <th>Title</th>
                            <th>Researcher</th>
                            <th>Supervisor</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentProjects as $proj): ?>
                            <tr>
                                <td class="fw-semibold text-nowrap"><?= e($proj['project_code']) ?></td>
                                <td><?= e($proj['title']) ?></td>
                                <td><?= e($proj['researcher_name']) ?></td>
                                <td><?= $proj['supervisor_name'] ? e($proj['supervisor_name']) : '<span class="text-muted">Unassigned</span>' ?></td>
                                <td><?= statusBadge($proj['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Recently Registered Users</h2>
                <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-sm btn-outline-navy">Manage Users</a>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentUsers as $u): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($u['name']) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= e($u['email']) ?></div>
                                </td>
                                <td><?= e(ucfirst($u['role'])) ?></td>
                                <td><?= statusBadge($u['account_status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($statusLabels) ?>,
                datasets: [{
                    data: <?= json_encode($statusCounts) ?>,
                    backgroundColor: ['#142B4A', '#14B8A6', '#F59E0B', '#EF4444', '#6366F1', '#0EA5E9', '#10B981'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const monthlyCtx = document.getElementById('monthlyChart');
    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthLabels) ?>,
                datasets: [{
                    label: 'Proposals Submitted',
                    data: <?= json_encode($monthCounts) ?>,
                    backgroundColor: '#14B8A6',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }

    const roleCtx = document.getElementById('roleChart');
    if (roleCtx) {
        new Chart(roleCtx, {
            type: 'pie',
            data: {
                labels: <?= json_encode($roleLabels) ?>,
                datasets: [{
                    data: <?= json_encode($roleCounts) ?>,
                    backgroundColor: ['#142B4A', '#14B8A6', '#F59E0B'],
                    borderWidth: 0
                }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
