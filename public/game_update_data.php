<?php session_start(); 
require_once __DIR__ . '/../config/database.php';
$conn = db_connect();

if(isset($_SESSION['accountID']) && isset($_POST['winsSet'])) {
    $winsSet = filter_var($_POST['winsSet'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
    $lossesSet = filter_var($_POST['lossesSet'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
    if ($winsSet === false || $lossesSet === false) {
        http_response_code(400);
        exit('Invalid scores.');
    }

    $updateDataQuery = $conn->prepare('UPDATE Account SET Wins = ?, Losses = ? WHERE AccountID = ?');
    $updateDataQuery->bind_param('iii', $winsSet, $lossesSet, $_SESSION['accountID']);
    $updateDataQuery->execute();
    echo json_encode($_POST['winsSet']);
}
?>
