<?php

$hn = getenv('DB_HOST') ?: '127.0.0.1';
$db = getenv('DB_DATABASE') ?: 'rock_paper_scissors';
$un = getenv('DB_USERNAME') ?: 'root';
$pw = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : 'mysql';
$dbSslCa = getenv('DB_SSL_CA') ?: null;
$key = getenv('RPS_PASSWORD_KEY') ?: '4cbdaf72152f4e081707dda2d49b91be';

?>
