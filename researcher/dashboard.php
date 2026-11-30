<?php
/**
 * Researcher Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['researcher']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

// Statistics
$statStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_projects,
        SUM(CASE WHEN status IN ('Approved','In Progress','Completed') THEN 1 ELSE 0 END) AS approved_projects,
        SUM(CASE WHEN status IN ('Pending Review','Under Review','Modification Required') THEN 1 ELSE 0 END) AS pending_projects,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_projects
     FROM projects WHERE researcher_id = ?"
);
$statStmt->execute([$uid]);
$pStats = $statStmt->fetch();

$tStatStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_tasks,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed_tasks
     FROM tasks WHERE researcher_id = ?"
);
$tStatStmt->execute([$uid]);
$tStats = $tStatStmt->fetch();

// Recent Projects
$projStmt = $pdo->prepare(
    "SELECT p.*, s.name AS supervisor_name
     FROM projects p
     LEFT JOIN users s ON s.id = p.supervisor_id
     WHERE p.researcher_id = ?
     ORDER BY p.updated_at DESC
     LIMIT 5"
);
$projStmt->execute([$uid]);
$recentProjects = $projStmt->fetchAll();

// Upcoming Deadlines (Tasks & Milestones)
$deadlineStmt = $pdo->prepare(
    "SELECT t.title, t.due_date, t.status, t.priority, p.project_code
     FROM tasks t
     INNER JOIN projects p ON p.id = t.project_id
     WHERE t.researcher_id = ? AND t.status != 'Completed'
     ORDER BY t.due_date ASC
     LIMIT 6"
);
$deadlineStmt->execute([$uid]);
$upcomingDeadlines = $deadlineStmt->fetchAll();

// Supervisor Feedback
$fbStmt = $pdo->prepare(
    "SELECT pr.*, p.project_code, p.title AS project_title, u.name AS supervisor_name
     FROM project_reviews pr
     INNER JOIN projects p ON p.id = pr.project_id
     INNER JOIN users u ON u.id = pr.supervisor_id
     WHERE p.researcher_id = ?
     ORDER BY pr.reviewed_at DESC
     LIMIT 5"
);
$fbStmt->execute([$uid]);
$feedbacks = $fbStmt->fetchAll();

// Recent Notifications
$dashNotifs = getRecentNotifications($pdo, $uid, 5);

$totalTasks = (int)($tStats['total_tasks'] ?? 0);
$completedTasks = (int)($tStats['completed_tasks'] ?? 0);
$taskPct = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

$pageTitle = 'Researcher Dashboard';
$activeNav = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Projects</div>
                <div class="stat-value"><?= (int)$pStats['total_projects'] ?></div>
            </div>
            <div class="stat-icon stat-icon-navy"><i class="fa-solid fa-folder-open"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Approved</div>
                <div class="stat-value"><?= (int)$pStats['approved_projects'] ?></div>
            </div>
            <div class="stat-icon stat-icon-emerald"><i class="fa-solid fa-circle-check"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Pending</div>
                <div class="stat-value"><?= (int)$pStats['pending_projects'] ?></div>
            </div>
            <div class="stat-icon stat-icon-amber"><i class="fa-solid fa-hourglass-half"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Rejected</div>
                <div class="stat-value"><?= (int)$pStats['rejected_projects'] ?></div>
            </div>
            <div class="stat-icon stat-icon-rose"><i class="fa-solid fa-circle-xmark"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Tasks</div>
                <div class="stat-value"><?= $totalTasks ?></div>
            </div>
            <div class="stat-icon stat-icon-indigo"><i class="fa-solid fa-list-check"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div>
                <div class="stat-label">Completed Tasks</div>
                <div class="stat-value"><?= $completedTasks ?></div>
            </div>
            <div class="stat-icon stat-icon-teal"><i class="fa-solid fa-check-double"></i></div>
        </div>
    </div>
</div>

<!-- Quick Action & Task Progress -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Recent Research Projects</h2>
                <a href="<?= BASE_URL ?>/researcher/create_project.php" class="btn btn-sm btn-teal">
                    <i class="fa-solid fa-plus me-1"></i> Submit New Proposal
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Project ID</th>
                            <th>Title</th>
                            <th>Supervisor</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentProjects)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">You haven't submitted any proposals yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentProjects as $proj): ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap"><?= e($proj['project_code']) ?></td>
                                    <td><?= e($proj['title']) ?></td>
                                    <td><?= $proj['supervisor_name'] ? e($proj['supervisor_name']) : '<span class="text-muted">Pending</span>' ?></td>
                                    <td><?= statusBadge($proj['status']) ?></td>
                                    <td class="text-nowrap">
                                        <a href="<?= BASE_URL ?>/researcher/projects.php?view=<?= (int)$proj['id'] ?>" class="btn btn-sm btn-outline-navy">View</a>
                                        <?php if (in_array($proj['status'], ['Pending Review', 'Modification Required'], true)): ?>
                                            <a href="<?= BASE_URL ?>/researcher/edit_project.php?id=<?= (int)$proj['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Task Progress</h2>
                <a href="<?= BASE_URL ?>/researcher/tasks.php" class="btn btn-sm btn-outline-navy">Manage</a>
            </div>
            <div class="rpms-card-body">
                <div class="d-flex justify-content-between align-items-end mb-2">
                    <span class="small text-muted">Overall Completion</span>
                    <span class="fs-4 fw-bold" style="color:var(--rpms-navy);"><?= $taskPct ?>%</span>
                </div>
                <div class="progress mb-4" style="height:10px;border-radius:999px;">
                    <div class="progress-bar" style="width:<?= $taskPct ?>%;background:var(--rpms-teal);"></div>
                </div>

                <h6 class="fw-bold small text-uppercase text-muted mb-3">Upcoming Deadlines</h6>
                <?php if (empty($upcomingDeadlines)): ?>
                    <p class="text-muted small mb-0">No pending task deadlines.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($upcomingDeadlines as $dl): ?>
                            <div class="p-2 rounded-3 border bg-light d-flex justify-content-between align-items-center gap-2">
                                <div class="text-truncate">
                                    <div class="fw-semibold small text-truncate"><?= e($dl['title']) ?></div>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= e($dl['project_code']) ?> &middot; Due <?= e($dl['due_date']) ?></div>
                                </div>
                                <?= statusBadge($dl['status']) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Supervisor Feedback & Recent Notifications -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-regular fa-comments me-2 text-teal"></i>Supervisor Feedback</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($feedbacks)): ?>
                    <div class="p-4 text-center text-muted small">No supervisor feedback received yet.</div>
                <?php else: ?>
                    <?php foreach ($feedbacks as $fb): ?>
                        <div class="list-group-item py-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold small"><?= e($fb['project_code']) ?> — <?= e($fb['supervisor_name']) ?></span>
                                <?= statusBadge($fb['review_status']) ?>
                            </div>
                            <p class="small text-secondary mb-1"><?= nl2br(e($fb['feedback'])) ?></p>
                            <div class="text-muted" style="font-size:0.72rem;"><?= e(timeAgo($fb['reviewed_at'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-regular fa-bell me-2 text-primary"></i>Recent Notifications</h2>
                <a href="<?= BASE_URL ?>/notifications.php" class="btn btn-sm btn-outline-navy">All</a>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($dashNotifs)): ?>
                    <div class="p-4 text-center text-muted small">No notifications yet.</div>
                <?php else: ?>
                    <?php foreach ($dashNotifs as $dn): ?>
                        <a href="<?= e($dn['link'] ?: BASE_URL . '/notifications.php') ?>" class="list-group-item list-group-item-action py-3 <?= $dn['is_read'] ? '' : 'bg-light' ?>">
                            <div class="small <?= $dn['is_read'] ? 'text-secondary' : 'fw-semibold text-dark' ?>"><?= e($dn['message']) ?></div>
                            <div class="text-muted" style="font-size:0.72rem;"><?= e(timeAgo($dn['created_at'])) ?></div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
