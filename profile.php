<?php
session_start();

if(!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit();
}

$timeout_duration = 1800; // 30 minutes in seconds
if (isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $timeout_duration) {
        session_unset();
        session_destroy();
        header("Location: login.php?msg=session_expired");
        exit();
    }
}
$_SESSION['last_activity'] = time();

include 'db.php';

$user_id = $_SESSION['id'];
$success_msg = '';
$error_msg = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'update_profile') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        
        // Prevent duplicate emails
        $check = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $check->bind_param("si", $email, $user_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error_msg = "Email is already taken by another account.";
        } else {
            $stmt = $conn->prepare("UPDATE users SET name=?, email=? WHERE id=?");
            $stmt->bind_param("ssi", $name, $email, $user_id);
            if ($stmt->execute()) {
                $success_msg = "Profile updated successfully.";
            } else {
                $error_msg = "Error updating profile.";
            }
        }
    } elseif ($action == 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        $stmt = $conn->prepare("SELECT password FROM users WHERE id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $user_data = $res->fetch_assoc();

        if (password_verify($current_password, $user_data['password'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 6) {
                    $hashed_pw = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_pw = $conn->prepare("UPDATE users SET password=? WHERE id=?");
                    $update_pw->bind_param("si", $hashed_pw, $user_id);
                    if ($update_pw->execute()) {
                        $success_msg = "Password changed successfully.";
                    } else {
                        $error_msg = "Error changing password.";
                    }
                } else {
                    $error_msg = "New password must be at least 6 characters.";
                }
            } else {
                $error_msg = "New passwords do not match.";
            }
        } else {
            $error_msg = "Current password is incorrect.";
        }
    } elseif ($action == 'toggle_2fa') {
        $status = isset($_POST['twofa_enabled']) ? 1 : 0;
        
        if ($status == 1) {
            // Redirect to setup page
            header("Location: setup-2fa.php");
            exit();
        } else {
            // Disable 2FA
            $stmt = $conn->prepare("UPDATE users SET twofa_enabled=0, twofa_secret=NULL WHERE id=?");
            $stmt->bind_param("i", $user_id);
            if ($stmt->execute()) {
                $success_msg = "2FA has been disabled.";
            } else {
                $error_msg = "Error updating 2FA settings.";
            }
        }
    }
}

// Fetch current user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if(!$user) {
    header("Location: logout.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { height: 100vh; background: #2c3e50; color: white; position: fixed; width: 250px; transition: all 0.3s; z-index: 1000; }
        .sidebar .nav-link { color: rgba(255,255,255,0.7); padding: 15px 25px; border-radius: 0; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { color: white; background: rgba(255,255,255,0.1); border-left: 4px solid #3498db; }
        .main-content { margin-left: 250px; padding: 30px; }
        .navbar { background: white !important; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-left: 250px; }
        .profile-card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); margin-bottom: 25px; overflow: hidden; }
        .profile-card .card-header { background: #fff; border-bottom: 1px solid #f1f1f1; padding: 20px 25px; font-weight: 600; font-size: 1.1rem; }
        .profile-card .card-body { padding: 25px; }
        @media (max-width: 768px) {
            .sidebar { margin-left: -250px; }
            .sidebar.active { margin-left: 0; }
            .main-content, .navbar { margin-left: 0; }
        }
    </style>
</head>
<body>

    <!-- Sidebar -->
    <div class="sidebar d-flex flex-column" id="sidebar">
        <div class="p-4 text-center">
            <h4 class="fw-bold"><i class="fas fa-shield-alt me-2"></i>SecureApp</h4>
        </div>
        <ul class="nav flex-column mt-3">
            <li class="nav-item border-top border-secondary">
                <a class="nav-link" href="dashboard.php"><i class="fas fa-home me-3"></i>Overview</a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="profile.php"><i class="fas fa-user-circle me-3"></i>Profile</a>
            </li>
            <li class="nav-item border-top border-secondary mt-auto">
                <a class="nav-link text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-3"></i>Logout</a>
            </li>
        </ul>
    </div>

    <!-- Top Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light sticky-top">
        <div class="container-fluid">
            <button class="btn border-0 d-md-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="ms-auto d-flex align-items-center">
                <div class="dropdown">
                    <a class="text-decoration-none text-dark dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['name']); ?>&background=random" class="rounded-circle me-2" width="35" height="35">
                        <span class="d-none d-sm-inline"><?php echo htmlspecialchars($user['name']); ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-3">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2 small"></i>My Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2 small"></i>Logout</a></li>
                        <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteAccountModal"><i class="fas fa-trash-alt me-2 small"></i>Delete Account</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="main-content">
        <div class="container-fluid max-w-1000">
            <h2 class="fw-bold mb-4">My Profile</h2>

            <?php if($success_msg): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if($error_msg): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8">
                    <!-- General Details -->
                    <div class="card profile-card">
                        <div class="card-header"><i class="fas fa-user-edit me-2"></i>Personal Information</div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="update_profile">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label text-muted">Full Name</label>
                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    </div>
                                    <div class="col-md-6 mt-3 mt-md-0">
                                        <label class="form-label text-muted">Email Address</label>
                                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="card profile-card">
                        <div class="card-header"><i class="fas fa-lock me-2"></i>Change Password</div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="change_password">
                                <div class="mb-3">
                                    <label class="form-label text-muted">Current Password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label text-muted">New Password</label>
                                        <input type="password" name="new_password" class="form-control" required minlength="6">
                                    </div>
                                    <div class="col-md-6 mt-3 mt-md-0">
                                        <label class="form-label text-muted">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                    </div>
                                </div>
                                <div class="text-end">
                                    <button type="submit" class="btn btn-dark px-4">Update Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                </div>
                <div class="col-lg-4">
                    <!-- Two-Factor Authentication -->
                    <div class="card profile-card">
                        <div class="card-header"><i class="fas fa-shield-alt me-2 text-primary"></i>Two-Factor Authentication</div>
                        <div class="card-body text-center">
                            <p class="text-muted small">Enable 2FA (Google Authenticator) to add an extra layer of security to your account.</p>
                            
                            <form method="POST">
                                <input type="hidden" name="action" value="toggle_2fa">
                                <div class="form-check form-switch d-flex justify-content-center align-items-center mb-4 ps-0">
                                    <div class="me-3 fw-bold <?php echo $user['twofa_enabled'] ? 'text-success' : 'text-secondary'; ?>">
                                        <?php echo $user['twofa_enabled'] ? 'Enabled' : 'Disabled'; ?>
                                    </div>
                                    <input class="form-check-input ms-0" type="checkbox" role="switch" name="twofa_enabled" id="flexSwitchCheckChecked" <?php echo $user['twofa_enabled'] ? 'checked' : ''; ?> style="width: 50px; height: 25px;" onchange="this.form.submit()">
                                </div>
                                <?php if($user['twofa_enabled']): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success p-2 px-3 rounded-pill"><i class="fas fa-check-circle me-1"></i> Your account is fully secured</span>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Delete Account -->
                    <div class="card profile-card border-danger">
                        <div class="card-header bg-white border-danger text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</div>
                        <div class="card-body">
                            <p class="text-muted small">Once you delete your account, there is no going back. Please be certain.</p>
                            <div class="d-grid mt-4">
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                                    Delete My Account
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delete Account Confirmation Modal -->
            <div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content border-danger">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title">Confirm Account Deletion</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="delete-account.php" method="POST">
                            <div class="modal-body">
                                <p>Are you sure you want to delete your account? This action <strong>cannot be undone</strong>.</p>
                                <p>Please enter your password to confirm:</p>
                                <div class="mb-3">
                                    <label class="form-label text-danger fw-bold">Password</label>
                                    <input type="password" class="form-control border-danger" name="password" required>
                                </div>
                            </div>
                            <div class="modal-footer bg-light">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Yes, Delete My Account</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
    </script>
</body>
</html>
