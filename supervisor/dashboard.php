<?php
/**
 * Supervisor Dashboard
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['supervisor']);
$pdo = getDB();
$uid = (int)$currentUser['id'];

$statStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS assigned_projects,
        SUM(CASE WHEN status IN ('Pending Review','Under Review') THEN 1 ELSE 0 END) AS pending_reviews,
        SUM(CASE WHEN status IN ('Approved','In Progress') THEN 1 ELSE 0 END) AS approved_projects,
        SUM(CASE WHEN status = 'Modification Required' THEN 1 ELSE 0 END) AS modification_requests,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed_projects
     FROM projects WHERE supervisor_id = ?"
);
$statStmt->execute([$uid]);
$stats = $statStmt->fetch();

$assignedStmt = $pdo->prepare(
    "SELECT p.*, r.name AS researcher_name,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
            (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'Completed') AS completed_tasks
     FROM projects p
     INNER JOIN users r ON r.id = p.researcher_id
     WHERE p.supervisor_id = ?
     ORDER BY p.updated_at DESC"
);
$assignedStmt->execute([$uid]);
$assignedProjects = $assignedStmt->fetchAll();

$pendingProposals = array_filter($assignedProjects, fn($p) => in_array($p['status'], ['Pending Review', 'Under Review', 'Modification Required'], true));

$deadlineStmt = $pdo->prepare(
    "SELECT t.title, t.due_date, t.status, p.project_code, r.name AS researcher_name
     FROM tasks t
     INNER JOIN projects p ON p.id = t.project_id
     INNER JOIN users r ON r.id = t.researcher_id
     WHERE p.supervisor_id = ? AND t.status != 'Completed'
     ORDER BY t.due_date ASC
     LIMIT 6"
);
$deadlineStmt->execute([$uid]);
$upcomingDeadlines = $deadlineStmt->fetchAll();

$actStmt = $pdo->prepare(
    "SELECT pr.review_status, pr.reviewed_at, p.project_code
     FROM project_reviews pr
     INNER JOIN projects p ON p.id = pr.project_id
     WHERE pr.supervisor_id = ?
     ORDER BY pr.reviewed_at DESC
     LIMIT 6"
);
$actStmt->execute([$uid]);
$recentActivity = $actStmt->fetchAll();

$pageTitle = 'Supervisor Dashboard';
$activeNav = 'dashboard';
include __DIR__ . '/../includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card">
            <div>
                <div class="stat-label">Assigned Projects</div>
                <div class="stat-value"><?= (int)$stats['assigned_projects'] ?></div>
            </div>
            <div class="stat-icon stat-icon-navy"><i class="fa-solid fa-diagram-project"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card">
            <div>
                <div class="stat-label">Pending Reviews</div>
                <div class="stat-value"><?= (int)$stats['pending_reviews'] ?></div>
            </div>
            <div class="stat-icon stat-icon-amber"><i class="fa-solid fa-clipboard-question"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl">
        <div class="stat-card">
            <div>
                <div class="stat-label">Approved / Active</div>
                <div class="stat-value"><?= (int)$stats['approved_projects'] ?></div>
            </div>
            <div class="stat-icon stat-icon-emerald"><i class="fa-solid fa-circle-check"></i></div>
        </div>
    </div>
    <div class="col-6 col-md-6 col-xl">
        <div class="stat-card">
            <div>
                <div class="stat-label">Modifications</div>
                <div class="stat-value"><?= (int)$stats['modification_requests'] ?></div>
            </div>
            <div class="stat-icon stat-icon-rose"><i class="fa-solid fa-pen-ruler"></i></div>
        </div>
    </div>
    <div class="col-12 col-md-6 col-xl">
        <div class="stat-card">
            <div>
                <div class="stat-label">Completed</div>
                <div class="stat-value"><?= (int)$stats['completed_projects'] ?></div>
            </div>
            <div class="stat-icon stat-icon-teal"><i class="fa-solid fa-award"></i></div>
        </div>
    </div>
</div>

<!-- Pending Proposals & Upcoming Deadlines -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="rpms-card h-100">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-solid fa-clipboard-check me-2 text-warning"></i>Pending Proposals for Review</h2>
                <a href="<?= BASE_URL ?>/supervisor/review_project.php" class="btn btn-sm btn-teal">Review Queue</a>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Title</th>
                            <th>Researcher</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendingProposals)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No pending proposals awaiting review.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pendingProposals as $pp): ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap"><?= e($pp['project_code']) ?></td>
                                    <td><?= e($pp['title']) ?></td>
                                    <td><?= e($pp['researcher_name']) ?></td>
                                    <td><?= statusBadge($pp['status']) ?></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/supervisor/review_project.php?id=<?= (int)$pp['id'] ?>" class="btn btn-sm btn-navy">Review</a>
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
                <h2 class="rpms-card-title"><i class="fa-regular fa-calendar-clock me-2 text-danger"></i>Upcoming Task Deadlines</h2>
                <a href="<?= BASE_URL ?>/supervisor/monitor_tasks.php" class="btn btn-sm btn-outline-navy">Monitor</a>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($upcomingDeadlines)): ?>
                    <div class="p-4 text-center text-muted small">No active task deadlines.</div>
                <?php else: ?>
                    <?php foreach ($upcomingDeadlines as $dl): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center gap-2 py-2 px-3">
                            <div class="text-truncate">
                                <div class="fw-semibold small text-truncate"><?= e($dl['title']) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= e($dl['project_code']) ?> &middot; <?= e($dl['researcher_name']) ?> &middot; Due <?= e($dl['due_date']) ?></div>
                            </div>
                            <?= statusBadge($dl['status']) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Assigned Projects Progress & Recent Activity -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Researcher Progress on Assigned Projects</h2>
                <a href="<?= BASE_URL ?>/supervisor/assigned_projects.php" class="btn btn-sm btn-outline-navy">All Assigned</a>
            </div>
            <div class="table-responsive">
                <table class="table table-rpms">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Title</th>
                            <th>Researcher</th>
                            <th>Progress</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assignedProjects)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No projects assigned to you yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($assignedProjects as $ap): ?>
                                <?php $pct = (int)$ap['total_tasks'] > 0 ? round(((int)$ap['completed_tasks'] / (int)$ap['total_tasks']) * 100) : 0; ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap"><?= e($ap['project_code']) ?></td>
                                    <td><?= e($ap['title']) ?></td>
                                    <td><?= e($ap['researcher_name']) ?></td>
                                    <td style="min-width:120px;">
                                        <div class="small text-muted mb-1"><?= (int)$ap['completed_tasks'] ?>/<?= (int)$ap['total_tasks'] ?> tasks (<?= $pct ?>%)</div>
                                        <div class="progress" style="height:6px;">
                                            <div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div>
                                        </div>
                                    </td>
                                    <td><?= statusBadge($ap['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title">Recent Review Activity</h2>
            </div>
            <div class="list-group list-group-flush">
                <?php if (empty($recentActivity)): ?>
                    <div class="p-4 text-center text-muted small">No reviews submitted yet.</div>
                <?php else: ?>
                    <?php foreach ($recentActivity as $ra): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                            <div>
                                <div class="fw-semibold small"><?= e($ra['project_code']) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= e(timeAgo($ra['reviewed_at'])) ?></div>
                            </div>
                            <?= statusBadge($ra['review_status']) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
