<?php
session_start();
require_once __DIR__ . '/../config/db_login.php';
header('Content-Type: application/json');
$wins = $losses = 0;
if (isset($_SESSION['accountID'])) {
    $id = (int)$_SESSION['accountID'];
    $db = rps_database();
    $stmt = $db->prepare('SELECT Wins, Losses FROM Account WHERE AccountID = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $wins = (int)($row['Wins'] ?? 0);
    $losses = (int)($row['Losses'] ?? 0);
}
echo json_encode(['wins' => $wins, 'losses' => $losses]);
