<?php
session_start();

if(!isset($_SESSION['id']) && !isset($_SESSION['temp_user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'GoogleAuthenticator.php';
include 'db.php';

$user_id = isset($_SESSION['temp_user_id']) ? $_SESSION['temp_user_id'] : $_SESSION['id'];
$ga = new PHPGangsta_GoogleAuthenticator();
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $secret = $_POST['secret'];
    $otp = $_POST['otp'];

    $valid = $ga->verifyCode($secret, $otp, 2); // 2 = 2*30sec clock tolerance

    if ($valid) {
        $stmt = $conn->prepare("UPDATE users SET twofa_secret = ?, twofa_enabled = 1 WHERE id = ?");
        $stmt->bind_param("si", $secret, $user_id);
        $stmt->execute();
        
        if (isset($_SESSION['temp_user_id'])) {
            // First time setup complete, log them in
            $_SESSION['id'] = $user_id;
            $_SESSION['last_activity'] = time();
            unset($_SESSION['temp_user_id']);
            header("Location: dashboard.php");
            exit();
        } else {
            // Setup from profile page
            header("Location: profile.php?msg=2fa_enabled");
            exit();
        }
    } else {
        $error_msg = "Invalid verification code. Please try again.";
        // Reset the secret so it shows below again
        $current_secret = $secret;
    }
} else {
    // Generate a new secret key for the user
    $current_secret = $ga->createSecret();
}

// Get user data for the QR code
$stmt = $conn->prepare("SELECT email FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_email = $stmt->get_result()->fetch_assoc()['email'];

// Generate the QR code URL
$qrCodeUrl = $ga->getQRCodeGoogleUrl('SecureApp (' . $user_email . ')', $current_secret);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup 2FA - SecureApp</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow border-0">
                    <div class="card-body p-5">
                        <h4 class="text-center mb-4"><i class="fas fa-shield-alt text-primary me-2"></i>Setup Google Authenticator</h4>
                        
                        <?php if($error_msg): ?>
                            <div class="alert alert-danger"><?php echo $error_msg; ?></div>
                        <?php endif; ?>

                        <ol class="mb-4">
                            <li>Install <strong>Google Authenticator</strong> on your phone.</li>
                            <li>Open the app and select <strong>Scan a barcode</strong>.</li>
                            <li>Scan the image below:</li>
                        </ol>

                        <div class="text-center mb-4">
                            <img src="<?php echo $qrCodeUrl; ?>" alt="QR Code" class="img-fluid border p-2 bg-white rounded">
                        </div>

                        <p class="text-center small text-muted mb-4">
                            If you can't scan the barcode, enter this setup key manually:<br>
                            <code class="fs-5 bg-light p-1 rounded"><?php echo $current_secret; ?></code>
                        </p>

                        <form method="POST">
                            <input type="hidden" name="secret" value="<?php echo $current_secret; ?>">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Enter the 6-digit code from the app:</label>
                                <input type="text" name="otp" class="form-control text-center fs-4" style="letter-spacing: 12px;" maxlength="6" required autofocus placeholder="000000">
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">Verify and Enable</button>
                                <a href="profile.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
