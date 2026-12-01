<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = db_connect();

if(isset($_POST['username'])) {
    if (!is_string($_POST['username']) || !is_string($_POST['password'] ?? null)) {
        http_response_code(400);
        exit('Invalid registration details.');
    }
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $username_check_statement = $conn->prepare("SELECT * FROM Account WHERE Username = ?;");
    $username_check_statement->bind_param("s", $username);
    $username_check_statement->execute();
    $username_check_result = $username_check_statement->get_result();

    if($username_check_result->num_rows > 0) {
        $_SESSION['registrationStatus'] = 2;
    } else {
        $account_statement = $conn->prepare('INSERT INTO Account (Username, Password, Wins, Losses) VALUES (?, AES_ENCRYPT(?, ?), 0, 0)');
        $account_statement->bind_param('sss', $username, $password, $key);
        if($account_statement->execute()) {
            $_SESSION['registrationStatus'] = 1;
        } else {
            $_SESSION['registrationStatus'] = 3;
        }
    }
    header("Location: user_registration.php");
    $conn->close();
}
?>
