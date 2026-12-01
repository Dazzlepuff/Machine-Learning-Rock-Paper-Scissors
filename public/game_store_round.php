<?php session_start(); 
require_once __DIR__ . '/../config/database.php';
$conn = db_connect();

if(isset($_SESSION['accountID'])) {
    $outcome = $_POST['outcomeSet'] ?? null;
    $playerChoice = $_POST['playerChoiceSet'] ?? null;
    $computerChoice = $_POST['computerChoiceSet'] ?? null;
    if (!in_array($outcome, ['Win', 'Loss', 'Tie'], true)
        || !in_array($playerChoice, ['Rock', 'Paper', 'Scissors'], true)
        || !in_array($computerChoice, ['Rock', 'Paper', 'Scissors'], true)) {
        http_response_code(400);
        exit('Invalid round.');
    }

    $storeRoundQuery = $conn->prepare('INSERT INTO Rounds (AccountID, Outcome, PlayerChoice, ComputerChoice) VALUES (?, ?, ?, ?)');
    $storeRoundQuery->bind_param('isss', $_SESSION['accountID'], $outcome, $playerChoice, $computerChoice);
    $storeRoundQuery->execute();
}
?>
