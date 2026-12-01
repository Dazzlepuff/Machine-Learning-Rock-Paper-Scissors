<?php

require_once __DIR__ . '/db_login.php';

function db_connect(): mysqli
{
    global $hn, $db, $un, $pw, $dbSslCa;

    try {
        $conn = mysqli_init();
        $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        if ($dbSslCa !== null) {
            $conn->ssl_set(null, null, $dbSslCa, null, null);
            $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
        }
        $conn->real_connect($hn, $un, $pw, $db, 3306, null, $dbSslCa ? MYSQLI_CLIENT_SSL : 0);
        $conn->set_charset('utf8mb4');
        return $conn;
    } catch (mysqli_sql_exception $error) {
        error_log('Database connection failed: ' . $error->getMessage());
        http_response_code(503);
        exit('Database temporarily unavailable. Please try again later.');
    }
}
