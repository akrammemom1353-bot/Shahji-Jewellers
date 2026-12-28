<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Return shared mysqli connection using environment configuration.
 */
function get_db(): mysqli
{
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }

    mysqli_report(MYSQLI_REPORT_OFF);

    $host = app_config('db_host', '127.0.0.1');
    $port = (int)app_config('db_port', 3306);
    $name = app_config('db_name', 'shahji');
    $user = app_config('db_user', 'root');
    $pass = (string)app_config('db_pass', '');

    $conn = @new mysqli($host, $user, $pass, $name, $port);
    if ($conn->connect_errno) {
        error_log('Database connection failed: ' . $conn->connect_error);
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Database connection failed: {$conn->connect_error}\n");
            exit(1);
        }
        http_response_code(503);
        die('We are temporarily unable to connect to the database. Please try again shortly.');
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

// Backwards-compatible global $conn used by existing scripts
$conn = get_db();
