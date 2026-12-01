<?php session_start(); 
require_once __DIR__ . '/../config/db_login.php';
$conn = new mysqli($hn, $un, $pw, $db);
if($conn -> connect_error) die ("Fatal Error");

if(isset($_SESSION['accountID'])) {
    $resetDataQuery = $conn->query("DELETE FROM Rounds WHERE AccountID={$_SESSION['accountID']}");
}
?>