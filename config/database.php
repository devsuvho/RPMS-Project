
<?php
/**
 * RPMS - Production-ready PDO Database Configuration
 */

declare(strict_types=1);

// Database settings from environment variables.
// Local XAMPP defaults are retained for development.

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'rpms_db');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASSWORD') ?: '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Research Project Management System');
define('APP_SHORT', 'RPMS');

// Local XAMPP uses /rpms; Render serves from the domain root.
define('BASE_URL', getenv('APP_BASE_URL') ?: '/rpms');

define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024);

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('RPMS DB Connection Error: ' . $e->getMessage());
        http_response_code(500);
        exit('Database connection unavailable.');
    }

    return $pdo;
}
