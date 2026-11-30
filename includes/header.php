<?php
/**
 * Shared Authenticated Page Header & Topbar
 * Expects $pageTitle (string), $currentUser (array), $activeNav (string)
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

$pdo = getDB();
syncTaskDeadlinesAndNotifications($pdo);

$unreadCount = getUnreadNotificationCount($pdo, (int)$currentUser['id']);
$recentNotifs = getRecentNotifications($pdo, (int)$currentUser['id'], 5);
$flashes = getFlashes();
$notifPageUrl = BASE_URL . '/notifications.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Dashboard') ?> | <?= e(APP_SHORT) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="rpms-wrapper">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div id="sidebarBackdrop" class="sidebar-backdrop"></div>

    <div class="rpms-main">
        <header class="rpms-topbar">
            <div class="d-flex align-items-center gap-3">
                <button id="sidebarToggle" class="btn btn-light btn-sm d-lg-none border" type="button" aria-label="Toggle navigation">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h1 class="h5 mb-0 fw-bold text-dark"><?= e($pageTitle ?? 'Dashboard') ?></h1>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <!-- Notification Bell Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light btn-sm position-relative border rounded-circle" style="width:38px;height:38px;" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                        <i class="fa-regular fa-bell text-secondary"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                                <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
                            </span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-0" style="width: 340px; border-radius: 12px; overflow: hidden;">
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center bg-light">
                            <span class="fw-semibold small text-dark">Notifications</span>
                            <span class="badge badge-soft-teal"><?= $unreadCount ?> unread</span>
                        </div>
                        <div style="max-height: 280px; overflow-y: auto;">
                            <?php if (empty($recentNotifs)): ?>
                                <div class="p-3 text-center text-muted small">No notifications yet.</div>
                            <?php else: ?>
                                <?php foreach ($recentNotifs as $n): ?>
                                    <a href="<?= e($n['link'] ?: $notifPageUrl) ?>" class="dropdown-item py-2 px-3 border-bottom text-wrap <?= $n['is_read'] ? 'opacity-75' : 'bg-light' ?>">
                                        <div class="small text-dark <?= $n['is_read'] ? '' : 'fw-semibold' ?>"><?= e($n['message']) ?></div>
                                        <div class="text-muted" style="font-size: 0.72rem;"><?= e(timeAgo($n['created_at'])) ?></div>
                                    </a>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <a href="<?= e($notifPageUrl) ?>" class="dropdown-item text-center py-2 small fw-semibold text-primary">
                            View all notifications
                        </a>
                    </div>
                </div>

                <!-- User Info -->
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" style="width:36px;height:36px;background:var(--rpms-navy);font-size:0.85rem;">
                        <?= e(strtoupper(substr($currentUser['name'], 0, 1))) ?>
                    </div>
                    <div class="d-none d-md-block lh-sm">
                        <div class="fw-semibold small text-dark"><?= e($currentUser['name']) ?></div>
                        <div class="text-muted" style="font-size:0.72rem;"><?= e(ucfirst($currentUser['role'])) ?></div>
                    </div>
                </div>
            </div>
        </header>

        <main class="rpms-content">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
