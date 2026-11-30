<?php
/**
 * Admin: Analytical Reports & CSV Export
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['admin']);
$pdo = getDB();

// Optional CSV export
if (isset($_GET['export']) && $_GET['export'] === 'projects_csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rpms_projects_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Project Code', 'Title', 'Domain', 'Researcher', 'Supervisor', 'Status', 'Submitted At']);
    $rows = $pdo->query(
        "SELECT p.project_code, p.title, p.research_domain, r.name AS researcher, COALESCE(s.name, 'Unassigned') AS supervisor, p.status, p.submitted_at
         FROM projects p
         INNER JOIN users r ON r.id = p.researcher_id
         LEFT JOIN users s ON s.id = p.supervisor_id
         ORDER BY p.submitted_at DESC"
    )->fetchAll();
    foreach ($rows as $row) {
        fputcsv($out, array_values($row));
    }
    fclose($out);
    exit;
}

$domainRows = $pdo->query(
    'SELECT research_domain, COUNT(*) AS cnt FROM projects GROUP BY research_domain ORDER BY cnt DESC'
)->fetchAll();

$supervisorWorkload = $pdo->query(
    "SELECT u.name, u.department,
            COUNT(p.id) AS total_assigned,
            SUM(CASE WHEN p.status IN ('Pending Review','Under Review') THEN 1 ELSE 0 END) AS pending_reviews,
            SUM(CASE WHEN p.status = 'Completed' THEN 1 ELSE 0 END) AS completed_projects
     FROM users u
     LEFT JOIN projects p ON p.supervisor_id = u.id
     WHERE u.role = 'supervisor'
     GROUP BY u.id, u.name, u.department
     ORDER BY total_assigned DESC"
)->fetchAll();

$taskStats = $pdo->query(
    "SELECT status, COUNT(*) AS cnt FROM tasks GROUP BY status"
)->fetchAll();

$pageTitle = 'Reports & Analytics';
$activeNav = 'reports';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0 small">Real-time institutional research metrics and supervisor workload breakdown.</p>
    <a href="?export=projects_csv" class="btn btn-teal btn-sm">
        <i class="fa-solid fa-file-csv me-1"></i> Export Projects CSV
    </a>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="rpms-card h-100">
            <div class="rpms-card-header"><h2 class="rpms-card-title">Projects by Research Domain</h2></div>
            <div class="rpms-card-body">
                <canvas id="domainChart" height="220"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="rpms-card h-100">
            <div class="rpms-card-header"><h2 class="rpms-card-title">System-Wide Task Status</h2></div>
            <div class="rpms-card-body">
                <canvas id="taskChart" height="220"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="rpms-card">
    <div class="rpms-card-header"><h2 class="rpms-card-title">Supervisor Workload Summary</h2></div>
    <div class="table-responsive">
        <table class="table table-rpms">
            <thead>
                <tr>
                    <th>Supervisor</th>
                    <th>Department</th>
                    <th>Assigned Projects</th>
                    <th>Pending Reviews</th>
                    <th>Completed</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($supervisorWorkload as $sw): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($sw['name']) ?></td>
                        <td><?= e($sw['department']) ?></td>
                        <td><span class="badge badge-soft-primary"><?= (int)$sw['total_assigned'] ?></span></td>
                        <td><span class="badge badge-soft-warning"><?= (int)$sw['pending_reviews'] ?></span></td>
                        <td><span class="badge badge-soft-teal"><?= (int)$sw['completed_projects'] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    new Chart(document.getElementById('domainChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($domainRows, 'research_domain')) ?>,
            datasets: [{
                label: 'Projects',
                data: <?= json_encode(array_map('intval', array_column($domainRows, 'cnt'))) ?>,
                backgroundColor: '#142B4A',
                borderRadius: 6
            }]
        },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });

    new Chart(document.getElementById('taskChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($taskStats, 'status')) ?>,
            datasets: [{
                data: <?= json_encode(array_map('intval', array_column($taskStats, 'cnt'))) ?>,
                backgroundColor: ['#64748B', '#0EA5E9', '#14B8A6', '#EF4444'],
                borderWidth: 0
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
