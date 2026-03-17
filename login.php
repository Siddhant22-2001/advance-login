<!DOCTYPE html>

<html lang="en">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <script src="https://accounts.google.com/gsi/client" async></script>
</head>

<body> 
    <div class="bg-light d-flex align-items-center justify-content-center" style="height:100vh;">

        <div class="container">

            <div class="row justify-content-center">

                <div class="col-md-4">

                    <div class="card shadow-lg border-0">

                        <div class="card-body p-4">

                            <h4 class="text-center mb-4">Login</h4>

                            <?php if(isset($_GET['registered'])): ?>
                                <div class="alert alert-success">Registration successful! Please login.</div>
                            <?php endif; ?>

                            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'account_deleted'): ?>
                                <div class="alert alert-info">Your account has been successfully deleted.</div>
                            <?php endif; ?>

                            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'session_expired'): ?>
                                <div class="alert alert-warning border-warning">
                                    <i class="fas fa-clock me-2"></i>Session expired due to inactivity. Please log in again.
                                </div>
                            <?php endif; ?>

                            <form action="login-process.php" method="POST">

                            <div class="mb-3">

                                <label class="form-label">Email</label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                    <i class="fa fa-envelope"></i>
                                    </span>

                                    <input type="email" name="email" class="form-control" placeholder="Enter Email" required>

                                </div>

                            </div>

                            <div class="mb-3">

                                <label class="form-label">Password</label>

                                <div class="input-group">

                                    <span class="input-group-text">
                                    <i class="fa fa-lock"></i>
                                    </span>

                                    <input type="password" id="password" name="password" class="form-control" placeholder="Enter Password" required>

                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword()">
                                    <i class="fa fa-eye"></i>
                                    </button>

                                </div>

                            </div>

                            <div class="d-flex justify-content-between mb-3">

                                <div class="form-check">

                                    <input class="form-check-input" type="checkbox">

                                    <label class="form-check-label">
                                    Remember me
                                    </label>

                                </div>

                                <a href="forgot-password.php">Forgot password?</a>

                            </div>

                            <div class="d-grid">

                                <button class="btn btn-primary">
                                <i class="fa fa-sign-in-alt"></i> Login
                                </button>

                            </div>

                            </form>
                            <hr>

                            <div class="d-grid mb-3">
                                <div id="g_id_onload"
                                    data-client_id="110096229172-6nvkg4dku259q31rk4djltn0qst0q8gn.apps.googleusercontent.com"
                                    data-context="signin"
                                    data-ux_mode="popup"
                                    data-callback="handleCredentialResponse"
                                    data-auto_prompt="false">
                                </div>

                                <div class="g_id_signin"
                                    data-type="standard"
                                    data-shape="rectangular"
                                    data-theme="outline"
                                    data-text="signin_with"
                                    data-size="large"
                                    data-logo_alignment="left">
                                </div>
                            </div>
                            
                            <p class="text-center mb-0">
                            Don't have an account?
                            <a href="register.php">Register</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>

            function togglePassword(){

                var pass = document.getElementById("password");

                if(pass.type === "password"){
                    pass.type = "text";
                }else{
                    pass.type = "password";
                }

            }

            function handleCredentialResponse(response) {
                // Send the token to your server
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'google-login-process.php';
                
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'credential';
                input.value = response.credential;
                
                form.appendChild(input);
                document.body.appendChild(form);
                form.submit();
            }

        </script>

    </div>
</body>
</html>