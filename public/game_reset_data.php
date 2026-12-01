<?php session_start(); 
require_once __DIR__ . '/../config/database.php';
$conn = db_connect();

if(isset($_SESSION['accountID'])) {
    $resetDataQuery = $conn->prepare('DELETE FROM Rounds WHERE AccountID = ?');
    $resetDataQuery->bind_param('i', $_SESSION['accountID']);
    $resetDataQuery->execute();
}
?>
