<?php
session_start();
require_once __DIR__ . '/../config/db_login.php';
rps_require_post();
if (!isset($_SESSION['accountID'])) {
    http_response_code(204);
    exit;
}
$id = (int)$_SESSION['accountID'];
$options = ['options' => ['min_range' => 0, 'max_range' => 2147483647]];
$wins = filter_var(rps_post('winsSet'), FILTER_VALIDATE_INT, $options);
$losses = filter_var(rps_post('lossesSet'), FILTER_VALIDATE_INT, $options);
if ($wins === false || $losses === false) {
    http_response_code(400);
    exit;
}
$db = rps_database();
$stmt = $db->prepare('UPDATE Account SET Wins = ?, Losses = ? WHERE AccountID = ?');
$stmt->bind_param('iii', $wins, $losses, $id);
$stmt->execute();
header('Content-Type: application/json');
echo json_encode($wins);
