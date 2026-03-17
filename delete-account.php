<?php
session_start();
include 'db.php';

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password = $_POST['password'];

    
    $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        // Password is correct, delete the user
        $delete_stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $delete_stmt->bind_param("i", $user_id);
        
        if ($delete_stmt->execute()) {
            // Destroy session and logout
            session_unset();
            session_destroy();
            
            // Redirect to login with success message (though we can't use session here, we could use a GET param)
            header("Location: login.php?msg=account_deleted");
            exit();
        } else {
            $_SESSION['error'] = "An error occurred while deleting your account. Please try again.";
        }
    } else {
        // Incorrect password
        $_SESSION['error'] = "Incorrect password. Account deletion failed.";
    }
}

header("Location: dashboard.php");
exit();
?>
