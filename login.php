<?php
/**
 * User Login Page
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

redirectIfAuthenticated();

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $emailValue = $email;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare('SELECT id, name, email, password, role, account_status FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } elseif ($user['account_status'] !== 'active') {
            $error = 'Your account has been deactivated. Please contact the system administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            setFlash('success', 'Welcome back, ' . $user['name'] . '!');
            header('Location: ' . roleDashboardUrl($user['role']));
            exit;
        }
    }
}

$flashes = getFlashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | RPMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page">

<div class="auth-card">
    <div class="text-center mb-4">
        <a href="<?= BASE_URL ?>/index.php" class="d-inline-flex align-items-center gap-2 text-decoration-none mb-2">
            <span class="brand-mark"><i class="fa-solid fa-microscope"></i></span>
            <span class="fs-4 fw-bold" style="color:var(--rpms-navy);">RPMS</span>
        </a>
        <h1 class="h4 fw-bold mt-2 mb-1" style="color:var(--rpms-navy);">Sign in to your account</h1>
        <p class="text-muted small mb-0">Access your Research Project Management workspace</p>
    </div>

    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?> py-2 small"><?= e($f['message']) ?></div>
    <?php endforeach; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger py-2 small">
            <i class="fa-solid fa-circle-exclamation me-1"></i> <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="needs-validation" novalidate>
        <?= csrfField() ?>

        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($emailValue) ?>" placeholder="name@institution.edu" required autofocus>
            <div class="invalid-feedback">Please enter a valid email address.</div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <div class="input-group">
                <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Show or hide password">
                    <i class="fa-regular fa-eye"></i>
                </button>
                <div class="invalid-feedback">Please enter your password.</div>
            </div>
        </div>

        <button type="submit" class="btn btn-navy w-100 py-2 mt-2">
            <i class="fa-solid fa-right-to-bracket me-1"></i> Sign In
        </button>
    </form>

    <div class="text-center mt-3 small">
        <span class="text-muted">Don't have an account?</span>
        <a href="<?= BASE_URL ?>/register.php" class="fw-semibold" style="color:var(--rpms-teal-dark);">Create an account</a>
    </div>

    <div class="mt-4 pt-3 border-top">
        <div class="small fw-semibold text-muted mb-2"><i class="fa-solid fa-key me-1"></i> Sample Demo Accounts</div>
        <div class="bg-light rounded-3 p-2 small text-muted" style="font-size:0.78rem;">
            <div><strong>Admin:</strong> <code>admin@rpms.edu</code> / <code>Admin@123</code></div>
            <div><strong>Researcher:</strong> <code>researcher1@rpms.edu</code> / <code>Researcher@123</code></div>
            <div><strong>Supervisor:</strong> <code>supervisor1@rpms.edu</code> / <code>Supervisor@123</code></div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/script.js"></script>
</body>
</html>
