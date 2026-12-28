<?php
declare(strict_types=1);

// Supply settings to the PHP process. Never put real credentials in this file.
function rps_database(): mysqli {
    $user = getenv('RPS_DB_USER');
    $pass = getenv('RPS_DB_PASSWORD');
    if ($user === false || $user === '' || $pass === false || $pass === '') {
        http_response_code(503);
        exit('Account storage is unavailable.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli(getenv('RPS_DB_HOST') ?: 'localhost', $user, $pass,
                       getenv('RPS_DB_NAME') ?: 'rock_paper_scissors');
    $conn->set_charset('utf8mb4');
    return $conn;
}

function rps_post(string $name): string {
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

function rps_require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
}

set_exception_handler(static function (Throwable $error): void {
    error_log('RPS request failed (' . get_class($error) . ').');
    http_response_code(500);
    exit('Request failed.');
});
