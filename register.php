<?php
/**
 * User Registration Page (Researcher & Supervisor only)
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

redirectIfAuthenticated();

$errors = [];
$old = [
    'name'        => '',
    'email'       => '',
    'department'  => '',
    'institution' => '',
    'phone'       => '',
    'role'        => 'researcher',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $old['name']        = trim((string)($_POST['name'] ?? ''));
    $old['email']       = trim((string)($_POST['email'] ?? ''));
    $old['department']  = trim((string)($_POST['department'] ?? ''));
    $old['institution'] = trim((string)($_POST['institution'] ?? ''));
    $old['phone']       = trim((string)($_POST['phone'] ?? ''));
    $old['role']        = trim((string)($_POST['role'] ?? ''));
    $password           = (string)($_POST['password'] ?? '');
    $confirmPassword    = (string)($_POST['confirm_password'] ?? '');

    if (strlen($old['name']) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if (!in_array($old['role'], ['researcher', 'supervisor'], true)) {
        $errors[] = 'Invalid role selected. Public registration is restricted to Researcher or Supervisor.';
    }
    if ($old['department'] === '') {
        $errors[] = 'Department is required.';
    }
    if ($old['institution'] === '') {
        $errors[] = 'Institution is required.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirmation password do not match.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email address already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password, role, department, institution, phone, account_status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())"
            );
            $stmt->execute([
                $old['name'],
                $old['email'],
                $hash,
                $old['role'],
                $old['department'],
                $old['institution'],
                $old['phone'] !== '' ? $old['phone'] : null,
            ]);

            notifyAdmins(
                $pdo,
                sprintf('New %s registered: %s (%s).', $old['role'], $old['name'], $old['email']),
                'user_registered',
                BASE_URL . '/admin/users.php'
            );

            setFlash('success', 'Registration successful! You can now sign in with your credentials.');
            header('Location: ' . BASE_URL . '/login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | RPMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page">

<div class="auth-card auth-card-wide">
    <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none mb-2">
            <span class="brand-mark"><i class="fa-solid fa-microscope"></i></span>
            <span class="fs-4 fw-bold" style="color:var(--rpms-navy);">RPMS</span>
        </a>
        <h1 class="h4 fw-bold mt-2 mb-1" style="color:var(--rpms-navy);">Create Your RPMS Account</h1>
        <p class="text-muted small mb-0">Register as a Researcher or Faculty Supervisor</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger py-2 small">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="needs-validation" novalidate>
        <?= csrfField() ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Full Name *</label>
                <input type="text" class="form-control" id="name" name="name" value="<?= e($old['name']) ?>" required minlength="2">
                <div class="invalid-feedback">Full name is required.</div>
            </div>

            <div class="col-md-6">
                <label for="email" class="form-label">Email Address *</label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" required>
                <div class="invalid-feedback">Valid email address is required.</div>
            </div>

            <div class="col-md-6">
                <label for="role" class="form-label">Account Role *</label>
                <select class="form-select" id="role" name="role" required>
                    <option value="researcher" <?= $old['role'] === 'researcher' ? 'selected' : '' ?>>Researcher</option>
                    <option value="supervisor" <?= $old['role'] === 'supervisor' ? 'selected' : '' ?>>Supervisor</option>
                </select>
                <div class="form-text">Administrator accounts are provisioned internally.</div>
            </div>

            <div class="col-md-6">
                <label for="phone" class="form-label">Phone Number</label>
                <input type="text" class="form-control" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="+1-555-0199">
            </div>

            <div class="col-md-6">
                <label for="department" class="form-label">Department *</label>
                <input type="text" class="form-control" id="department" name="department" value="<?= e($old['department']) ?>" placeholder="e.g., Computer Science" required>
                <div class="invalid-feedback">Department is required.</div>
            </div>

            <div class="col-md-6">
                <label for="institution" class="form-label">Institution *</label>
                <input type="text" class="form-control" id="institution" name="institution" value="<?= e($old['institution']) ?>" placeholder="e.g., National Institute of Technology" required>
                <div class="invalid-feedback">Institution is required.</div>
            </div>

            <div class="col-md-6">
                <label for="password" class="form-label">Password *</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="password" name="password" required minlength="8">
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="password"><i class="fa-regular fa-eye"></i></button>
                    <div class="invalid-feedback">Minimum 8 characters required.</div>
                </div>
            </div>

            <div class="col-md-6">
                <label for="confirm_password" class="form-label">Confirm Password *</label>
                <div class="input-group">
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8">
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="confirm_password"><i class="fa-regular fa-eye"></i></button>
                    <div class="invalid-feedback">Please confirm your password.</div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-teal w-100 py-2 mt-4">
            <i class="fa-solid fa-user-plus me-1"></i> Create Account
        </button>
    </form>

    <div class="text-center mt-3 small">
        <span class="text-muted">Already registered?</span>
        <a href="<?= BASE_URL ?>/login.php" class="fw-semibold" style="color:var(--rpms-navy);">Sign in here</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
