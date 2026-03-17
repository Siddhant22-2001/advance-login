<?php
session_start();
include 'db.php';

if (isset($_POST['credential'])) {
    $id_token = $_POST['credential'];

    // Verify the ID token with Google's tokeninfo endpoint
    // In a production environment, you should use a library like google-api-php-client
    $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $id_token;
    $response = file_get_contents($url);
    $payload = json_decode($response, true);

    if ($payload && isset($payload['email'])) {
        $email = $payload['email'];
        $name = $payload['name'];
        $google_id = $payload['sub']; // Unique ID from Google

        // Check if user already exists
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user) {
            // User exists, log them in
            $_SESSION['id'] = $user['id'];
        } else {
            // New user, register them
            // We set a random password because it won't be used (they login via Google)
            $dummy_password = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $name, $email, $dummy_password);
            
            if ($stmt->execute()) {
                $_SESSION['id'] = $stmt->insert_id;
            } else {
                die("Error creating user: " . $conn->error);
            }
        }

        header("Location: dashboard.php");
        exit();
    } else {
        echo "Invalid Google Token";
    }
} else {
    header("Location: login.php");
    exit();
}
?>
