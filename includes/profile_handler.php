<?php
/**
 * Shared Profile Management Handler & View
 * Included by admin/profile.php, researcher/profile.php, and supervisor/profile.php
 */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? 'update_profile';

    if ($action === 'update_profile') {
        $name        = trim((string)($_POST['name'] ?? ''));
        $department  = trim((string)($_POST['department'] ?? ''));
        $institution = trim((string)($_POST['institution'] ?? ''));
        $phone       = trim((string)($_POST['phone'] ?? ''));

        if (strlen($name) < 2 || $department === '' || $institution === '') {
            setFlash('danger', 'Name, department, and institution are required.');
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ?, department = ?, institution = ?, phone = ? WHERE id = ?');
            $stmt->execute([$name, $department, $institution, $phone ?: null, (int)$currentUser['id']]);
            setFlash('success', 'Profile information updated successfully.');
        }
    } elseif ($action === 'change_password') {
        $currentPwd = (string)($_POST['current_password'] ?? '');
        $newPwd     = (string)($_POST['new_password'] ?? '');
        $confirmPwd = (string)($_POST['confirm_password'] ?? '');

        $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int)$currentUser['id']]);
        $hash = (string)$stmt->fetchColumn();

        if (!password_verify($currentPwd, $hash)) {
            setFlash('danger', 'Current password is incorrect.');
        } elseif (strlen($newPwd) < 8) {
            setFlash('danger', 'New password must be at least 8 characters long.');
        } elseif ($newPwd !== $confirmPwd) {
            setFlash('danger', 'New password and confirmation do not match.');
        } else {
            $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->execute([password_hash($newPwd, PASSWORD_DEFAULT), (int)$currentUser['id']]);
            setFlash('success', 'Password changed successfully.');
        }
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$pageTitle = 'My Profile';
$activeNav = 'profile';
include __DIR__ . '/header.php';
?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-regular fa-id-card me-2 text-teal"></i>Personal Information</h2>
                <span class="badge badge-soft-primary"><?= e(ucfirst($currentUser['role'])) ?></span>
            </div>
            <div class="rpms-card-body">
                <form method="post" class="needs-validation" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="name" class="form-control" value="<?= e($currentUser['name']) ?>" required minlength="2">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control bg-light" value="<?= e($currentUser['email']) ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Department *</label>
                            <input type="text" name="department" class="form-control" value="<?= e($currentUser['department']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Institution *</label>
                            <input type="text" name="institution" class="form-control" value="<?= e($currentUser['institution']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?= e($currentUser['phone']) ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-teal mt-4">Save Changes</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="rpms-card">
            <div class="rpms-card-header">
                <h2 class="rpms-card-title"><i class="fa-solid fa-lock me-2 text-warning"></i>Change Password</h2>
            </div>
            <div class="rpms-card-body">
                <form method="post" class="needs-validation" novalidate>
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label">Current Password *</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password (min 8 chars) *</label>
                        <input type="password" name="new_password" class="form-control" minlength="8" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password *</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                    </div>
                    <button type="submit" class="btn btn-navy w-100">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
