<?php
session_start();
require_once __DIR__ . '/../config/database.php';
$conn = db_connect();
if($_SERVER["REQUEST_METHOD"] == "POST") {
    # Get username and password from the form in user_login.php
    if (!is_string($_POST['username'] ?? null) || !is_string($_POST['password'] ?? null)) {
        http_response_code(400);
        exit('Invalid login details.');
    }
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    # Prepares statement for mysql, retrieves all accounts where username and password match (Assumes two accounts shouldn't share same user and pass)
    $login_statement=$conn->prepare("SELECT * FROM Account WHERE Username = ? AND Password = AES_ENCRYPT(?,?);");
    $login_statement->bind_param("sss", $username, $password, $key);
    $login_statement->execute();
    $statement_result = $login_statement->get_result();

    # If there is a row in the result, then an account matches the entered username and password
    if($statement_result->num_rows > 0) {
        session_regenerate_id(true);
        # Store the account's info to the session so other pages can access it
        $result_row = mysqli_fetch_assoc($statement_result);
        $_SESSION['accountID'] = $result_row['AccountID'];
        $_SESSION['username'] = $result_row['Username'];
        $_SESSION['wins'] = $result_row['Wins'];
        $_SESSION['losses'] = $result_row['Losses'];
        header("Location: RockPaperScissors.html"); # Redirect after successful login
    } else {
        $_SESSION['login failed'] = true;
        header("Location: user_login.php"); # Redirect to same page with unsuccessful login, will display message to user
    }
}
?>
