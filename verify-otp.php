<?php
session_start();
include 'db.php';

if (!isset($_SESSION['temp_user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $entered_otp = $_POST['otp'];
    $user_id = $_SESSION['temp_user_id'];

    $stmt = $conn->prepare("SELECT otp FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && $user['otp'] == $entered_otp) {
        
        $clear = $conn->prepare("UPDATE users SET otp = NULL WHERE id = ?");
        $clear->bind_param("i", $user_id);
        $clear->execute();

        $_SESSION['id'] = $user_id;
        unset($_SESSION['temp_user_id']);
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid OTP code. Please try again.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Secure Login</title>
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
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <h3>Verification</h3>
                            <p class="text-muted small">We've sent a 6-digit OTP to your email. Enter it below to continue.</p>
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
