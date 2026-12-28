<?php
session_start();
require_once __DIR__ . '/../config/db_login.php';
rps_require_post();
$username = trim(rps_post('username'));
$password = rps_post('password');
$db = rps_database();
$stmt = $db->prepare('SELECT AccountID, Username, Password, Wins, Losses FROM Account WHERE Username = ? LIMIT 1');
$stmt->bind_param('s', $username);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
if ($row && $password !== '' && strlen($password) <= 72 &&
    !str_contains($password, chr(0)) && password_verify($password, $row['Password'])) {
    session_regenerate_id(true);
    $_SESSION = ['accountID' => (int)$row['AccountID'], 'username' => $row['Username'],
                'wins' => (int)$row['Wins'], 'losses' => (int)$row['Losses']];
    header('Location: RockPaperScissors.html', true, 303);
} else {
    $_SESSION = ['login failed' => true];
    header('Location: user_login.php', true, 303);
}
exit;
