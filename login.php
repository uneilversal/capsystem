<?php
session_start();
require_once 'config.php'; 

// Enable error reporting (for development)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$error = ""; // Fixed: Added semicolon

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Fixed: Changed to match the 'name' attribute in the HTML form below
    $identifier = trim($_POST["identifier"]); 
    $password = $_POST["password"];

    // Define tables and their respective dashboards
    $tables = [
        "alumni" => "alumni_dashboard.php",
        "industry" => "industry_dashboard.php",
    ];

    foreach ($tables as $table => $redirect) {
        // Updated to MySQLi syntax to match your config.php
        $stmt = $conn->prepare("SELECT id, password FROM $table WHERE email = ?");
        $stmt->bind_param("s", $identifier);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        // Note: I changed 'password_hash' to 'password' to match your insert_alumni.php
        if ($user && password_verify($password, $user["password"])) {
            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_role"] = $table; 

            header("Location: $redirect");
            exit;
        }
        $stmt->close();
    }

    $error = "Invalid email or password.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to CAPS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .error-message { 
            background: #e53935; 
            color: #fff; 
            padding: 10px; 
            margin-bottom: 15px; 
            border-radius: 5px; 
            font-weight: bold; 
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="bg-image"></div>

    <main class="main-content" style="opacity: 1; animation: none;">
        <div class="branding-side">
            <div class="logo-wrapper">
                <img src="img/loa_with_acpes.webp" alt="School Logo" class="web-logo school-logo">
                <img src="img/caps_logo1.webp" alt="CAPS Logo" class="web-logo caps-logo">
            </div>
        </div>

        <div class="form-side">
            <div class="login-card">
                <h2>Login</h2>
                <?php if (!empty($error)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form id="loginForm" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                    <div class="input-group">
                        <label for="identifier">Email</label>
                        <input type="text" name="identifier" id="identifier" placeholder="Enter your email" required>
                    </div>
                    <div class="input-group">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" placeholder="••••••••" required>
                    </div>
                    <div class="form-options">
                        <label class="show-pass">
                            <input type="checkbox" id="togglePassword"> Show Password
                        </label>
                        <a href="#" class="forgot-link">Forgot Password?</a>
                    </div>
                    <button type="submit" class="login-btn">Login</button>
                    <p class="register-text">
                        No Account yet? <a href="registration.html" class="register-link">Register Now!</a>
                    </p>
                </form>
            </div>
        </div>
    </main>

    <script src="script.js"></script>
</body>
</html>