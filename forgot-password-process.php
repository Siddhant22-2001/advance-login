<?php
session_start();
include 'db.php';
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $token = bin2hex(random_bytes(32)); // Secure token
        
        // Save token and expiry to DB using MySQL's clock to avoid timezone mismatches
        $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_expiry = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE email = ?");
        
        if (!$update) {
            die("Database Error: " . $conn->error);
        }

        $update->bind_param("ss", $token, $email);
        $update->execute();

        $resetLink = "http://localhost/secure-login/reset-password.php?token=" . $token;

        // Try to send email
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'siddhant.sawardekar@tssconsultancy.com';
            $mail->Password   = 'jyzchonrluhiycwr'; 
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('siddhant.sawardekar@tssconsultancy.com', 'Secure Login');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request';
            $mail->Body    = "Click the link below to reset your password. This link will expire in 30 minutes.<br><br><a href='$resetLink'>$resetLink</a>";

            $mail->send();
            echo "
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css' rel='stylesheet'>
            <div class='container mt-5'>
                <div class='alert alert-success'>Reset link has been sent to your email.</div>
                <a href='login.php' class='btn btn-primary'>Back to Login</a>
            </div>";
        } catch (Exception $e) {
            // FALLBACK: If email fails, show the link on screen for development
            echo "
            <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css' rel='stylesheet'>
            <div class='container mt-5'>
                <div class='card border-danger shadow'>
                    <div class='card-body text-center'>
                        <h4 class='text-danger'>DEBUG: Email Delivery Blocked</h4>
                        <p>Your code is working, but the SMTP server blocked the mail.</p>
                        <p>For development, use this link to reset your password:</p>
                        <a href='$resetLink' class='btn btn-success p-3 fw-bold'>Click to Reset Password</a>
                        <hr>
                        <p class='small text-muted'>Error: {$mail->ErrorInfo}</p>
                    </div>
                </div>
            </div>";
        }
    } else {
        echo "
        <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css' rel='stylesheet'>
        <div class='container mt-5'>
            <div class='alert alert-danger'>Email not found in our system.</div>
            <a href='forgot-password.php' class='btn btn-secondary'>Try Again</a>
        </div>";
    }
}
?>
