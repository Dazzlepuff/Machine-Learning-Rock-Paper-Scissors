<?php
session_start();
require_once __DIR__ . '/../config/db_login.php';
rps_require_post();
if (!isset($_SESSION['accountID'])) {
    http_response_code(204);
    exit;
}
$id = (int)$_SESSION['accountID'];
$player = rps_post('playerChoiceSet');
$computer = rps_post('computerChoiceSet');
$beats = ['Rock' => 'Scissors', 'Scissors' => 'Paper', 'Paper' => 'Rock'];
if (!isset($beats[$player], $beats[$computer])) {
    http_response_code(400);
    exit;
}
$outcome = $player === $computer ? 'Tie' : ($beats[$player] === $computer ? 'Win' : 'Loss');
$db = rps_database();
$stmt = $db->prepare('INSERT INTO Rounds (AccountID, Outcome, PlayerChoice, ComputerChoice) VALUES (?, ?, ?, ?)');
$stmt->bind_param('isss', $id, $outcome, $player, $computer);
$stmt->execute();
http_response_code(204);
