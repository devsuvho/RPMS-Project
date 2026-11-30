<?php
/**
 * Secure Document Download Endpoint
 * Enforces authentication and role-based project ownership/assignment checks.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$currentUser = requireAuth(['admin', 'researcher', 'supervisor']);
$docId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($docId <= 0) {
    http_response_code(400);
    exit('Invalid document ID.');
}

$pdo = getDB();
$stmt = $pdo->prepare(
    'SELECT d.*, p.researcher_id, p.supervisor_id
     FROM project_documents d
     INNER JOIN projects p ON p.id = d.project_id
     WHERE d.id = ? LIMIT 1'
);
$stmt->execute([$docId]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}

$role = $currentUser['role'];
$uid = (int)$currentUser['id'];
$authorized = ($role === 'admin')
    || ($role === 'researcher' && (int)$doc['researcher_id'] === $uid)
    || ($role === 'supervisor' && (int)$doc['supervisor_id'] === $uid);

if (!$authorized) {
    http_response_code(403);
    exit('Access denied: you are not authorized to download this document.');
}

$baseDir = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads');
$targetPath = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $doc['file_path']));

if ($baseDir === false || $targetPath === false || strpos($targetPath, $baseDir) !== 0 || !is_file($targetPath)) {
    http_response_code(404);
    exit('File no longer exists on server.');
}

$downloadName = preg_replace('/[^A-Za-z0-9.\-_ ]/', '_', $doc['document_name']);
if (pathinfo($downloadName, PATHINFO_EXTENSION) === '') {
    $downloadName .= '.' . strtolower($doc['file_type']);
}

header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($targetPath));
header('Cache-Control: must-revalidate');
header('Pragma: public');

readfile($targetPath);
exit;
