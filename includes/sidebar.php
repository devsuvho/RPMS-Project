<?php
/**
 * Role-based Responsive Sidebar Navigation
 */
$role = $currentUser['role'] ?? 'researcher';
$active = $activeNav ?? 'dashboard';

$navItems = [];
if ($role === 'admin') {
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-chart-pie', 'url' => BASE_URL . '/admin/dashboard.php'],
        ['key' => 'users', 'label' => 'User Management', 'icon' => 'fa-users-gear', 'url' => BASE_URL . '/admin/users.php'],
        ['key' => 'projects', 'label' => 'Research Projects', 'icon' => 'fa-folder-open', 'url' => BASE_URL . '/admin/projects.php'],
        ['key' => 'assign', 'label' => 'Supervisor Assignment', 'icon' => 'fa-user-tie', 'url' => BASE_URL . '/admin/assign_supervisor.php'],
        ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'fa-bell', 'url' => BASE_URL . '/notifications.php', 'badge' => $unreadCount ?? 0],
        ['key' => 'reports', 'label' => 'Reports', 'icon' => 'fa-chart-line', 'url' => BASE_URL . '/admin/reports.php'],
        ['key' => 'profile', 'label' => 'Profile', 'icon' => 'fa-id-card', 'url' => BASE_URL . '/admin/profile.php'],
    ];
} elseif ($role === 'supervisor') {
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-chart-pie', 'url' => BASE_URL . '/supervisor/dashboard.php'],
        ['key' => 'assigned', 'label' => 'Assigned Projects', 'icon' => 'fa-diagram-project', 'url' => BASE_URL . '/supervisor/assigned_projects.php'],
        ['key' => 'reviews', 'label' => 'Proposal Reviews', 'icon' => 'fa-clipboard-check', 'url' => BASE_URL . '/supervisor/review_project.php'],
        ['key' => 'documents', 'label' => 'Research Documents', 'icon' => 'fa-file-lines', 'url' => BASE_URL . '/supervisor/documents.php'],
        ['key' => 'tasks', 'label' => 'Task Monitoring', 'icon' => 'fa-list-check', 'url' => BASE_URL . '/supervisor/monitor_tasks.php'],
        ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'fa-bell', 'url' => BASE_URL . '/notifications.php', 'badge' => $unreadCount ?? 0],
        ['key' => 'profile', 'label' => 'My Profile', 'icon' => 'fa-id-card', 'url' => BASE_URL . '/supervisor/profile.php'],
    ];
} else {
    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-chart-pie', 'url' => BASE_URL . '/researcher/dashboard.php'],
        ['key' => 'projects', 'label' => 'My Projects', 'icon' => 'fa-folder-open', 'url' => BASE_URL . '/researcher/projects.php'],
        ['key' => 'create_project', 'label' => 'Submit New Project', 'icon' => 'fa-file-circle-plus', 'url' => BASE_URL . '/researcher/create_project.php'],
        ['key' => 'tasks', 'label' => 'Tasks', 'icon' => 'fa-list-check', 'url' => BASE_URL . '/researcher/tasks.php'],
        ['key' => 'milestones', 'label' => 'Milestones', 'icon' => 'fa-flag-checkered', 'url' => BASE_URL . '/researcher/milestones.php'],
        ['key' => 'documents', 'label' => 'Documents', 'icon' => 'fa-file-arrow-up', 'url' => BASE_URL . '/researcher/documents.php'],
        ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'fa-bell', 'url' => BASE_URL . '/notifications.php', 'badge' => $unreadCount ?? 0],
        ['key' => 'profile', 'label' => 'My Profile', 'icon' => 'fa-id-card', 'url' => BASE_URL . '/researcher/profile.php'],
    ];
}
?>
<aside id="rpmsSidebar" class="rpms-sidebar">
    <div class="rpms-sidebar-brand">
        <a href="<?= e(roleDashboardUrl($role)) ?>" class="brand-logo">
            <span class="brand-mark"><i class="fa-solid fa-microscope"></i></span>
            <span>RPMS</span>
        </a>
        <button id="sidebarClose" class="btn btn-sm text-white d-lg-none" type="button" aria-label="Close sidebar">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="rpms-sidebar-role"><?= e(ucfirst($role)) ?> Workspace</div>

    <ul class="rpms-nav">
        <?php foreach ($navItems as $item): ?>
            <li>
                <a href="<?= e($item['url']) ?>" class="rpms-nav-link <?= $active === $item['key'] ? 'active' : '' ?>">
                    <span class="nav-left">
                        <i class="fa-solid <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </span>
                    <?php if (!empty($item['badge']) && (int)$item['badge'] > 0): ?>
                        <span class="badge bg-danger rounded-pill" style="font-size:0.68rem;"><?= (int)$item['badge'] ?></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
        <li class="mt-3 pt-3 border-top border-secondary border-opacity-25">
            <a href="<?= BASE_URL ?>/logout.php" class="rpms-nav-link text-danger-emphasis">
                <span class="nav-left">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>Logout</span>
                </span>
            </a>
        </li>
    </ul>

    <div class="rpms-sidebar-footer">
        <div class="text-truncate fw-medium text-white"><?= e($currentUser['institution']) ?></div>
        <div class="text-truncate"><?= e($currentUser['department']) ?></div>
    </div>
</aside>
