<?php
/**
 * Shared Helper Functions for RPMS
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

/**
 * Escapes output for safe HTML rendering (XSS prevention).
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generates a unique project code in the format RPMS-YYYY-XXXX.
 */
function generateProjectCode(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "RPMS-{$year}-";

    $stmt = $pdo->prepare('SELECT project_code FROM projects WHERE project_code LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$prefix . '%']);
    $lastCode = $stmt->fetchColumn();

    $nextNum = 1;
    if ($lastCode && preg_match('/^RPMS-\d{4}-(\d+)$/', (string)$lastCode, $matches)) {
        $nextNum = (int)$matches[1] + 1;
    }

    // Ensure uniqueness in case of concurrent inserts or gaps
    do {
        $candidate = $prefix . str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);
        $check = $pdo->prepare('SELECT 1 FROM projects WHERE project_code = ? LIMIT 1');
        $check->execute([$candidate]);
        $exists = (bool)$check->fetchColumn();
        if ($exists) {
            $nextNum++;
        }
    } while ($exists);

    return $candidate;
}

/**
 * Returns Bootstrap badge HTML for project, task, milestone, or review status.
 */
function statusBadge(string $status): string
{
    $map = [
        'Pending Review'        => 'badge-soft-warning',
        'Under Review'          => 'badge-soft-info',
        'Approved'              => 'badge-soft-success',
        'Rejected'              => 'badge-soft-danger',
        'Modification Required' => 'badge-soft-orange',
        'In Progress'           => 'badge-soft-primary',
        'Completed'             => 'badge-soft-teal',
        'Not Started'           => 'badge-soft-secondary',
        'Overdue'               => 'badge-soft-danger',
        'Pending'               => 'badge-soft-warning',
        'Delayed'               => 'badge-soft-danger',
        'active'                => 'badge-soft-success',
        'inactive'              => 'badge-soft-secondary',
    ];

    $cls = $map[$status] ?? 'badge-soft-secondary';
    $label = ucfirst($status);
    if (in_array($status, ['Pending Review', 'Under Review', 'Modification Required', 'In Progress', 'Not Started'], true)) {
        $label = $status;
    }
    return '<span class="badge ' . $cls . '">' . e($label) . '</span>';
}

/**
 * Returns Bootstrap badge HTML for task priority.
 */
function priorityBadge(string $priority): string
{
    $map = [
        'Low'      => 'badge-soft-secondary',
        'Medium'   => 'badge-soft-info',
        'High'     => 'badge-soft-warning',
        'Critical' => 'badge-soft-danger',
    ];
    $cls = $map[$priority] ?? 'badge-soft-secondary';
    return '<span class="badge ' . $cls . '">' . e($priority) . '</span>';
}

/**
 * Inserts a notification for a specific user.
 */
function createNotification(PDO $pdo, int $userId, string $message, string $type = 'info', ?string $link = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, message, notification_type, link, is_read, created_at)
         VALUES (?, ?, ?, ?, 0, NOW())'
    );
    $stmt->execute([$userId, $message, $type, $link]);
}

/**
 * Notifies all active administrators.
 */
function notifyAdmins(PDO $pdo, string $message, string $type = 'info', ?string $link = null): void
{
    $stmt = $pdo->query("SELECT id FROM users WHERE role = 'admin' AND account_status = 'active'");
    $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($admins as $adminId) {
        createNotification($pdo, (int)$adminId, $message, $type, $link);
    }
}

/**
 * Automatically updates overdue tasks and generates approaching/overdue deadline notifications
 * for researchers and supervisors without creating duplicates on the same day.
 */
function syncTaskDeadlinesAndNotifications(PDO $pdo): void
{
    // 1. Mark past-due incomplete tasks as Overdue
    $pdo->exec(
        "UPDATE tasks
         SET status = 'Overdue'
         WHERE due_date < CURDATE()
           AND status IN ('Not Started', 'In Progress')"
    );

    // 2. Find overdue tasks and notify researcher (and supervisor if assigned)
    $overdueStmt = $pdo->query(
        "SELECT t.id, t.title, t.due_date, t.researcher_id, p.project_code, p.supervisor_id
         FROM tasks t
         INNER JOIN projects p ON p.id = t.project_id
         WHERE t.status = 'Overdue'"
    );
    foreach ($overdueStmt->fetchAll() as $task) {
        $msg = sprintf('Overdue Task: "%s" (%s) was due on %s.', $task['title'], $task['project_code'], $task['due_date']);
        $check = $pdo->prepare(
            "SELECT 1 FROM notifications WHERE user_id = ? AND message = ? AND DATE(created_at) = CURDATE() LIMIT 1"
        );
        $check->execute([(int)$task['researcher_id'], $msg]);
        if (!$check->fetchColumn()) {
            createNotification($pdo, (int)$task['researcher_id'], $msg, 'task_overdue', BASE_URL . '/researcher/tasks.php');
        }
        if (!empty($task['supervisor_id'])) {
            $check->execute([(int)$task['supervisor_id'], $msg]);
            if (!$check->fetchColumn()) {
                createNotification($pdo, (int)$task['supervisor_id'], $msg, 'task_overdue', BASE_URL . '/supervisor/monitor_tasks.php');
            }
        }
    }

    // 3. Find tasks due within the next 3 days (including today)
    $upcomingStmt = $pdo->query(
        "SELECT t.id, t.title, t.due_date, t.researcher_id, p.project_code
         FROM tasks t
         INNER JOIN projects p ON p.id = t.project_id
         WHERE t.status IN ('Not Started', 'In Progress')
           AND t.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)"
    );
    foreach ($upcomingStmt->fetchAll() as $task) {
        $msg = sprintf('Upcoming Deadline: Task "%s" (%s) is due on %s.', $task['title'], $task['project_code'], $task['due_date']);
        $check = $pdo->prepare(
            "SELECT 1 FROM notifications WHERE user_id = ? AND message = ? AND DATE(created_at) = CURDATE() LIMIT 1"
        );
        $check->execute([(int)$task['researcher_id'], $msg]);
        if (!$check->fetchColumn()) {
            createNotification($pdo, (int)$task['researcher_id'], $msg, 'deadline_approaching', BASE_URL . '/researcher/tasks.php');
        }
    }
}

/**
 * Returns unread notification count for a user.
 */
function getUnreadNotificationCount(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Returns recent notifications for a user.
 */
function getRecentNotifications(PDO $pdo, int $userId, int $limit = 6): array
{
    $stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?');
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Validates and stores an uploaded project document securely.
 * Allowed extensions: pdf, doc, docx, csv, xlsx, zip
 * Returns ['success' => true, 'document_id' => int] or ['success' => false, 'error' => string].
 */
function handleDocumentUpload(PDO $pdo, int $projectId, string $projectCode, int $userId, array $file, ?string $customTitle = null): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid file upload parameters.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload_max_filesize limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form MAX_FILE_SIZE limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary upload folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        ];
        return ['success' => false, 'error' => $errors[$file['error']] ?? 'Unknown upload error.'];
    }

    if ((int)$file['size'] <= 0 || (int)$file['size'] > UPLOAD_MAX_SIZE) {
        return ['success' => false, 'error' => 'File size must be between 1 byte and 10 MB.'];
    }

    $originalName = basename((string)$file['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    $allowedMimeMap = [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'csv'  => ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'zip'  => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
    ];

    if (!array_key_exists($ext, $allowedMimeMap)) {
        return ['success' => false, 'error' => 'Unsupported file extension. Allowed: PDF, DOC, DOCX, CSV, XLSX, ZIP.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($file['tmp_name']);
    if ($detectedMime === false || !in_array($detectedMime, $allowedMimeMap[$ext], true)) {
        return ['success' => false, 'error' => 'File content MIME type (' . e((string)$detectedMime) . ') does not match the .' . strtoupper($ext) . ' extension.'];
    }

    $safeProjectCode = preg_replace('/[^A-Za-z0-9\-_]/', '', $projectCode);
    $relativeDir = 'uploads/projects/' . $safeProjectCode;
    $absoluteDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);

    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true)) {
        return ['success' => false, 'error' => 'Could not create project upload directory.'];
    }

    $safeFilename = bin2hex(random_bytes(16)) . '.' . $ext;
    $relativePath = $relativeDir . '/' . $safeFilename;
    $absolutePath = $absoluteDir . DIRECTORY_SEPARATOR . $safeFilename;

    if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file on server.'];
    }

    $displayName = trim((string)$customTitle);
    if ($displayName === '') {
        $displayName = $originalName;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO project_documents (project_id, uploaded_by, document_name, file_path, file_type, file_size, uploaded_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())'
    );
    $stmt->execute([
        $projectId,
        $userId,
        $displayName,
        $relativePath,
        strtoupper($ext),
        (int)$file['size'],
    ]);

    return ['success' => true, 'document_id' => (int)$pdo->lastInsertId()];
}

/**
 * Formats byte sizes into human-readable strings.
 */
function formatBytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return round($bytes / 1048576, 2) . ' MB';
}

/**
 * Formats a datetime string as relative time (e.g., "2 hours ago").
 */
function timeAgo(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        $m = (int)floor($diff / 60);
        return $m . ' min' . ($m > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 86400) {
        $h = (int)floor($diff / 3600);
        return $h . ' hour' . ($h > 1 ? 's' : '') . ' ago';
    }
    if ($diff < 604800) {
        $d = (int)floor($diff / 86400);
        return $d . ' day' . ($d > 1 ? 's' : '') . ' ago';
    }
    return date('M d, Y', $ts);
}
