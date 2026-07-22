<?php
/**
 * Creates the shared $conn MySQLi connection using environment settings.
 */
declare(strict_types=1);

require_once __DIR__ . '/src/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(
        config('DB_HOST', 'localhost'),
        config('DB_USER', 'root'),
        config('DB_PASS', ''),
        config('DB_NAME', 'crud'),
        (int)config('DB_PORT', '3306')
    );
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    // Details go to the log; the user sees a generic message only.
    error_log('Database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    exit('Sherbimi nuk eshte i disponueshem per momentin. Provoni me vone.');
}
