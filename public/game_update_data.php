<?php session_start(); 
require_once __DIR__ . '/../config/db_login.php';
$conn = new mysqli($hn, $un, $pw, $db);
if($conn -> connect_error) die ("Fatal Error");

if(isset($_SESSION['accountID']) && isset($_POST['winsSet'])) {
    $winsSet = $_POST['winsSet'];
    $lossesSet = $_POST['lossesSet'];

    $updateDataQuery = $conn->query("UPDATE Account SET Wins={$winsSet}, Losses={$lossesSet} WHERE accountID={$_SESSION['accountID']}");
    echo json_encode($winsSet); 
}
?>