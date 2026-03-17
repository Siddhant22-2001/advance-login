<?php
session_start();
include 'db.php';
require_once 'GoogleAuthenticator.php';

if (!isset($_SESSION['temp_user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $entered_otp = $_POST['otp'];
    $user_id = $_SESSION['temp_user_id'];

    $stmt = $conn->prepare("SELECT twofa_secret FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && !empty($user['twofa_secret'])) {
        $ga = new PHPGangsta_GoogleAuthenticator();
        $checkResult = $ga->verifyCode($user['twofa_secret'], $entered_otp, 2); // 2 = 2*30sec clock tolerance

        if ($checkResult) {
            $_SESSION['id'] = $user_id;
            $_SESSION['last_activity'] = time();
            unset($_SESSION['temp_user_id']);
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid Authenticator code. Please try again.";
        }
    } else {
        $error = "2FA setup is incomplete or invalid. Please contact support.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify 2FA - Secure Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background: #f4f7f6; }
        .otp-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .otp-input {
            letter-spacing: 12px;
            font-size: 24px;
            font-weight: bold;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card otp-card mt-5">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="display-4 text-primary mb-3">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <h3>2-Step Verification</h3>
                            <p class="text-muted small">Open Google Authenticator on your device and enter the 6-digit code.</p>
                        </div>

                        <?php if($error): ?>
                            <div class="alert alert-danger py-2 small text-center"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-4">
                                <input type="text" name="otp" class="form-control otp-input" maxlength="6" pattern="\d{6}" placeholder="000000" required autofocus>
                            </div>
                            <div class="d-grid mb-3">
                                <button type="submit" class="btn btn-primary btn-lg rounded-pill shadow-sm">Verify & Login</button>
                            </div>
                            <div class="text-center">
                                <a href="login.php" class="text-decoration-none small text-muted">Back to Login</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
