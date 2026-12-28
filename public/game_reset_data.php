<?php
session_start();
require_once __DIR__ . '/../config/db_login.php';
rps_require_post();
if (!isset($_SESSION['accountID'])) {
    http_response_code(204);
    exit;
}
$id = (int)$_SESSION['accountID'];
$db = rps_database();
$db->begin_transaction();
$stmt = $db->prepare('DELETE FROM Rounds WHERE AccountID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt = $db->prepare('UPDATE Account SET Wins = 0, Losses = 0 WHERE AccountID = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$db->commit();
http_response_code(204);
