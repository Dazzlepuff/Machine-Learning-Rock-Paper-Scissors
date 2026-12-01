<?php session_start(); 
require_once __DIR__ . '/../config/db_login.php';
$conn = new mysqli($hn, $un, $pw, $db);
if($conn -> connect_error) die ("Fatal Error");

if(isset($_SESSION['accountID'])) {
    $outcome = $_POST['outcomeSet'];
    $playerChoice = $_POST['playerChoiceSet'];
    $computerChoice = $_POST['computerChoiceSet'];

    $storeRoundQuery = $conn->query("INSERT INTO Rounds (AccountID, Outcome, PlayerChoice, ComputerChoice) VALUES ({$_SESSION['accountID']}, '{$outcome}', '{$playerChoice}', '{$computerChoice}')");
    # $storeRoundQuery = $conn->query("INSERT INTO Round VALUES ({$_SESSION['accountID']}, {$outcome}, {$playerChoice}, {$computerChoice})");
}
?>