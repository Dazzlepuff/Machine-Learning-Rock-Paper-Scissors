<?php session_start(); 
require_once __DIR__ . '/../config/database.php';
$conn = db_connect();

if(isset($_SESSION['accountID'])) {
    $gameData = ["wins" => $_SESSION['wins'], "losses" => $_SESSION['losses']];
} else {
    $gameData = ["wins" => 0, "losses" => 0];
}
echo json_encode($gameData); 
?>
