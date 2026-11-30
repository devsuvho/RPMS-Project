<?php
/**
 * Authentication, Session & Role-Based Access Control
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

/**
 * Generates or returns the current CSRF token.
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Outputs a hidden CSRF input field.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verifies submitted CSRF token; terminates on mismatch.
 */
function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid or expired security token (CSRF). Please go back, refresh the page, and try again.');
    }
}

/**
 * Checks if a user is logged in.
 */
function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_role']);
}

/**
 * Returns the dashboard URL for a given role.
 */
function roleDashboardUrl(string $role): string
{
    return match ($role) {
        'admin'      => BASE_URL . '/admin/dashboard.php',
        'supervisor' => BASE_URL . '/supervisor/dashboard.php',
        default      => BASE_URL . '/researcher/dashboard.php',
    };
}

/**
 * Enforces login and optional role restriction.
 * Re-validates account_status against the database on each request.
 */
function requireAuth(?array $allowedRoles = null): array
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Please log in to access that page.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT id, name, email, role, department, institution, phone, account_status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['account_status'] !== 'active') {
        session_unset();
        session_destroy();
        session_start();
        setFlash('danger', 'Your account is inactive or unavailable. Please contact the administrator.');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    // Keep session metadata synchronized with DB
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_email'] = $user['email'];

    if ($allowedRoles !== null && !in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        setFlash('danger', 'Access denied: you do not have permission to view that page.');
        header('Location: ' . roleDashboardUrl($user['role']));
        exit;
    }

    return $user;
}

/**
 * Redirects already-authenticated users away from login/register pages.
 */
function redirectIfAuthenticated(): void
{
    if (isLoggedIn()) {
        header('Location: ' . roleDashboardUrl((string)$_SESSION['user_role']));
        exit;
    }
}

/**
 * Stores a one-time flash message in session.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieves and clears flash messages.
 */
function getFlashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}
