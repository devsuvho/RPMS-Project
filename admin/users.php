<?php
/**
 * Admin: User Account Management
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAuth(['admin']);
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_status') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId === (int)$currentUser['id']) {
            setFlash('warning', 'You cannot deactivate your own administrator account.');
        } else {
            $stmt = $pdo->prepare('SELECT account_status, name FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$targetId]);
            $target = $stmt->fetch();
            if ($target) {
                $newStatus = $target['account_status'] === 'active' ? 'inactive' : 'active';
                $upd = $pdo->prepare('UPDATE users SET account_status = ? WHERE id = ?');
                $upd->execute([$newStatus, $targetId]);
                setFlash('success', sprintf('Account for %s is now %s.', $target['name'], $newStatus));
            }
        }
    } elseif ($action === 'create_user') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $role = trim((string)($_POST['role'] ?? 'researcher'));
        $department = trim((string)($_POST['department'] ?? ''));
        $institution = trim((string)($_POST['institution'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['admin', 'researcher', 'supervisor'], true) || strlen($password) < 8 || $department === '' || $institution === '') {
            setFlash('danger', 'Please fill in all required fields with a valid email and at least 8-character password.');
        } else {
            $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $chk->execute([$email]);
            if ($chk->fetch()) {
                setFlash('danger', 'Email address is already registered.');
            } else {
                $ins = $pdo->prepare(
                    "INSERT INTO users (name, email, password, role, department, institution, phone, account_status, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())"
                );
                $ins->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $department, $institution, $phone ?: null]);
                setFlash('success', "User {$name} ({$role}) created successfully.");
            }
        }
    } elseif ($action === 'update_role') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $newRole = trim((string)($_POST['role'] ?? ''));
        if ($targetId === (int)$currentUser['id']) {
            setFlash('warning', 'You cannot change your own role.');
        } elseif (in_array($newRole, ['admin', 'researcher', 'supervisor'], true)) {
            $upd = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
            $upd->execute([$newRole, $targetId]);
            setFlash('success', 'User role updated successfully.');
        }
    }

    header('Location: ' . BASE_URL . '/admin/users.php');
    exit;
}

$search = trim((string)($_GET['q'] ?? ''));
$roleFilter = trim((string)($_GET['role'] ?? ''));

$sql = 'SELECT * FROM users WHERE 1=1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR email LIKE ? OR department LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if (in_array($roleFilter, ['admin', 'researcher', 'supervisor'], true)) {
    $sql .= ' AND role = ?';
    $params[] = $roleFilter;
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'User Management';
$activeNav = 'users';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <form method="get" class="d-flex flex-wrap gap-2">
        <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" style="width:240px;" placeholder="Search name, email, department...">
        <select name="role" class="form-select form-select-sm" style="width:150px;">
            <option value="">All Roles</option>
            <option value="researcher" <?= $roleFilter === 'researcher' ? 'selected' : '' ?>>Researcher</option>
            <option value="supervisor" <?= $roleFilter === 'supervisor' ? 'selected' : '' ?>>Supervisor</option>
            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
        </select>
        <button type="submit" class="btn btn-sm btn-navy">Filter</button>
        <?php if ($search !== '' || $roleFilter !== ''): ?>
            <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-sm btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </form>

    <button class="btn btn-teal btn-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
        <i class="fa-solid fa-user-plus me-1"></i> Add New User
    </button>
</div>

<div class="rpms-card">
    <div class="rpms-card-header">
        <h2 class="rpms-card-title">Registered Accounts (<?= count($users) ?>)</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-rpms">
            <thead>
                <tr>
                    <th>Name &amp; Email</th>
                    <th>Role</th>
                    <th>Department &amp; Institution</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No users match your filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($u['name']) ?></div>
                                <div class="small text-muted"><?= e($u['email']) ?></div>
                            </td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$currentUser['id']): ?>
                                    <form method="post" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="update_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="role" class="form-select form-select-sm" style="width:130px;" onchange="this.form.submit()">
                                            <option value="researcher" <?= $u['role'] === 'researcher' ? 'selected' : '' ?>>Researcher</option>
                                            <option value="supervisor" <?= $u['role'] === 'supervisor' ? 'selected' : '' ?>>Supervisor</option>
                                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                    </form>
                                <?php else: ?>
                                    <span class="badge badge-soft-primary">Admin (You)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="small fw-medium"><?= e($u['department']) ?></div>
                                <div class="small text-muted"><?= e($u['institution']) ?></div>
                            </td>
                            <td><?= statusBadge($u['account_status']) ?></td>
                            <td class="small text-muted text-nowrap"><?= e(date('M d, Y', strtotime($u['created_at']))) ?></td>
                            <td class="text-end">
                                <?php if ((int)$u['id'] !== (int)$currentUser['id']): ?>
                                    <form method="post" class="d-inline">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <?php if ($u['account_status'] === 'active'): ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Deactivate <?= e($u['name']) ?>?">
                                                Deactivate
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                Activate
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" class="modal-content needs-validation" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_user">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Create New User Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Role *</label>
                        <select name="role" class="form-select" required>
                            <option value="researcher">Researcher</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Department *</label>
                        <input type="text" name="department" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Institution *</label>
                        <input type="text" name="institution" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Initial Password (min 8 chars) *</label>
                        <input type="password" name="password" class="form-control" minlength="8" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-teal">Create User</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
