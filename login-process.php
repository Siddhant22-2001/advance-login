<?php
session_start();
include 'db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        
        if ($user['twofa_enabled'] == 1) {
            // 2FA is enabled (Google Authenticator)
            $_SESSION['temp_user_id'] = $user['id'];
            header("Location: verify-2fa.php");
            exit();
        } else {
            // 2FA is compulsory, force setup
            $_SESSION['temp_user_id'] = $user['id'];
            header("Location: setup-2fa.php");
            exit();
        }
    } else {
        echo "<script>alert('Invalid email or password'); window.location='login.php';</script>";
    }
} else {
    header("Location: login.php");
    exit();
}
?>