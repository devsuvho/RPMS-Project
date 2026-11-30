<?php
/**
 * Notifications Center (Shared across Admin, Researcher, Supervisor)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$currentUser = requireAuth(['admin', 'researcher', 'supervisor']);
$pdo = getDB();

// Handle Mark Read / Mark All Read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_all_read') {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
        $stmt->execute([(int)$currentUser['id']]);
        setFlash('success', 'All notifications marked as read.');
    } elseif ($action === 'mark_read' && !empty($_POST['notification_id'])) {
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['notification_id'], (int)$currentUser['id']]);
    } elseif ($action === 'clear_read') {
        $stmt = $pdo->prepare('DELETE FROM notifications WHERE user_id = ? AND is_read = 1');
        $stmt->execute([(int)$currentUser['id']]);
        setFlash('info', 'Read notifications cleared.');
    }
    header('Location: ' . BASE_URL . '/notifications.php');
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$sql = 'SELECT * FROM notifications WHERE user_id = ?';
if ($filter === 'unread') {
    $sql .= ' AND is_read = 0';
}
$sql .= ' ORDER BY created_at DESC LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute([(int)$currentUser['id']]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
$activeNav = 'notifications';
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="btn-group" role="group">
        <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-navy' : 'btn-outline-secondary' ?>">All</a>
        <a href="?filter=unread" class="btn btn-sm <?= $filter === 'unread' ? 'btn-navy' : 'btn-outline-secondary' ?>">Unread</a>
    </div>

    <div class="d-flex gap-2">
        <form method="post" class="d-inline">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-sm btn-teal">
                <i class="fa-solid fa-check-double me-1"></i> Mark All Read
            </button>
        </form>
        <form method="post" class="d-inline">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="clear_read">
            <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Remove all read notifications?">
                <i class="fa-regular fa-trash-can me-1"></i> Clear Read
            </button>
        </form>
    </div>
</div>

<div class="rpms-card">
    <div class="rpms-card-header">
        <h2 class="rpms-card-title"><i class="fa-regular fa-bell me-2 text-teal"></i>Notification Feed</h2>
        <span class="text-muted small"><?= count($notifications) ?> items</span>
    </div>
    <div class="list-group list-group-flush">
        <?php if (empty($notifications)): ?>
            <div class="p-5 text-center text-muted">
                <i class="fa-regular fa-bell-slash fa-2x mb-2 d-block"></i>
                No notifications to display.
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $n): ?>
                <div class="list-group-item d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 py-3 px-4 <?= $n['is_read'] ? '' : 'bg-light' ?>">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <?php if (!$n['is_read']): ?>
                                <span class="badge bg-primary" style="font-size:0.65rem;">NEW</span>
                            <?php endif; ?>
                            <span class="badge badge-soft-secondary"><?= e(str_replace('_', ' ', ucfirst($n['notification_type']))) ?></span>
                            <span class="text-muted small"><?= e(date('M d, Y h:i A', strtotime($n['created_at']))) ?> (<?= e(timeAgo($n['created_at'])) ?>)</span>
                        </div>
                        <div class="<?= $n['is_read'] ? 'text-secondary' : 'fw-semibold text-dark' ?>">
                            <?= e($n['message']) ?>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <?php if (!empty($n['link'])): ?>
                            <a href="<?= e($n['link']) ?>" class="btn btn-sm btn-outline-navy">Open</a>
                        <?php endif; ?>
                        <?php if (!$n['is_read']): ?>
                            <form method="post" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">Mark Read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
