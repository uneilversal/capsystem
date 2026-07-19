<?php
require_once 'config.php';

session_start();

$error = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Prepare SQL to fetch admin by username
    $sql = "SELECT id, username, password, full_name FROM admins WHERE username = ?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        // Check if user exists
        if ($stmt->num_rows == 1) {
            $stmt->bind_result($id, $user, $hashed_password, $full_name);
            $stmt->fetch();

            // Verify password
            if ($password === $hashed_password) {
                // Success: store session and redirect
                $_SESSION['admin_id'] = $id;
                $_SESSION['admin_username'] = $user;
                $_SESSION['admin_name'] = $full_name;

                header("Location: admin_dashboard.php");
                exit;
            } else {
                $error= "Invalid password.";
            }
        } else {
            $error= "Admin not found.";
        }

        $stmt->close();
    } else {
        $error= "Database error: " . $conn->error;
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAPS - Admin Login</title>
    <link rel="stylesheet" href="style.css">
     <style>
        .error-message { 
        background: #e53935; 
        color: #fff; 
        padding: 10px; 
        margin-bottom: 15px; 
        border-radius: 5px; 
        font-weight: bold; 
        }
    </style>
</head>
<body class="admin-page">
    <div class="bg-image"></div>

    <img src="img/loa_with_acpes.webp" alt="School Logo" class="web-logo top-left">
    <img src="img/caps_logo1.webp" alt="CAPS Logo" class="web-logo top-right">

    <main class="main-content center-layout">
        <div class="login-card admin-card">
            <div class="form-header">
                <h2 style="color: #1e3a8a;">Admin Portal</h2>
                    <?php if (!empty($error)): ?>
                        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                <p>Please enter your administrator credentials</p>
            </div>
            
            <form id="adminLoginForm" action="admin_login.php" method="POST">
                <div class="input-group">
                    <label for="admin-user">Admin Username</label>
                    <input type="text" name="username" id="admin-user" placeholder="Admin ID" required>
                </div>

                <div class="input-group">
                    <label for="admin-pass">Password</label>
                    <input type="password" name="password" id="admin-pass" placeholder="••••••••" required>
                </div>

                <div class="form-options">
                    <label class="show-pass">
                        <input type="checkbox" class="toggle-pass" data-target="admin-pass"> Show Password
                    </label>
                </div>

                <button type="submit" class="login-btn admin-btn">Access Dashboard</button>

                <p class="register-text">
                    Not an admin? <br>
                    <a href="login.php" class="register-link">Login Here</a> or 
                    <a href="registration.php" class="register-link">Register Now!</a>
                </p>
            </form>
        </div>
    </main>

    <script src="script.js"></script>
</body>
</html>