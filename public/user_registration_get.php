<?php
session_start();
require_once __DIR__ . '/../config/db_login.php';
rps_require_post();
$username = trim(rps_post('username'));
$password = rps_post('password');
$_SESSION['registrationStatus'] = 3;
if ($username !== '' && strlen($username) <= 255 && $password !== '' &&
    strlen($password) <= 72 && !str_contains($password, chr(0))) {
    $db = rps_database();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare('INSERT INTO Account (Username, Password) VALUES (?, ?)');
    $stmt->bind_param('ss', $username, $hash);
    try {
        $stmt->execute();
        $_SESSION['registrationStatus'] = 1;
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1062) throw $error;
        $_SESSION['registrationStatus'] = 2;
    }
}
header('Location: user_registration.php', true, 303);
exit;
