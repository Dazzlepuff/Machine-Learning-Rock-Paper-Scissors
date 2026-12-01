<?php session_start(); 
require_once __DIR__ . '/../config/db_login.php';
$conn = new mysqli($hn, $un, $pw, $db);
if($conn -> connect_error) die ("Fatal Error");

if(isset($_SESSION['accountID'])) {
    $userWinsQuery = $conn->query("SELECT Wins FROM Account WHERE accountID={$_SESSION['accountID']}");
    $userLossesQuery = $conn->query("SELECT Losses FROM Account WHERE accountID={$_SESSION['accountID']}");
    $gameData = ["wins" => $_SESSION['wins'], "losses" => $_SESSION['losses']];
} else {
    $gameData = ["wins" => 0, "losses" => 0];
}
echo json_encode($gameData); 
?>