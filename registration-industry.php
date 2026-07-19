<?php 
    require_once 'config.php';

    // Enable error reporting (development only) 
    ini_set('display_errors', 1); 
    ini_set('display_startup_errors', 1); 
    error_reporting(E_ALL);

    $error = "";
    $success = "";

    if ($_SERVER["REQUEST_METHOD"] === "POST") { 
        $company = trim($_POST['company_name']); 
        $contact = trim($_POST['contact_person']); 
        $email = trim($_POST['email']); 
        $phone = trim($_POST['phone_number']); 
        $password = trim($_POST['password']); 
        $confirm = trim($_POST['confirm_password']); 
        
        if ($password !== $confirm) { 
            $error = "Passwords do not match.";
        } else { 
            $check_sql = "SELECT id FROM industry WHERE email = ?"; 
            if ($check_stmt = $conn->prepare($check_sql)) { 
                $check_stmt->bind_param("s", $email);
                $check_stmt->execute(); $check_stmt->store_result();

                if ($check_stmt->num_rows > 0) {
                    $error = "This email is already registered.";
                } else { 
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT); 
                    $sql = "INSERT INTO industry (company_name, contact_person, email, phone_number, password) VALUES (?, ?, ?, ?, ?)"; 
                    if ($stmt = $conn->prepare($sql)) { 
                        $stmt->bind_param("sssss", $company, $contact, $email, $phone, $hashed_password); 
                        if ($stmt->execute()) { 
                            $success = "Registration successful! Redirecting..."; 
                            header("refresh:3;url=login.php"); 
                        } else { 
                            $error = "Error: Could not register."; 
                        } 
                        $stmt->close(); 
                    } 
                } 
                $check_stmt->close(); 
            } 
        }
    } 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Industry Registration | CAPS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    
    <style>
        .top-left-logo {
            position: absolute;
            top: 20px;
            left: 20px;
            width: 100px;
            height: 100px;
            object-fit: contain;
            background: transparent; /* Removed white */
            box-shadow: none;         /* Removed shadow */
        }
        
        /* Centering the card */
        .registration-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        /* The Rounded Rectangular Glass Background */
        .reg-card {
            width: 100%;
            max-width: 750px; 
            background: rgba(255, 255, 255, 0.1); 
            backdrop-filter: blur(12px); 
            -webkit-backdrop-filter: blur(12px);
            padding: 40px;
            border-radius: 50px; 
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: var(--shadow-md); 
        }

        /* Text Contrast for Glassmorphism */
        .reg-card h2, .form-label {
            color: #ffffff !important;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
        }

        .text-muted {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        /* Centered Footer */
        .form-footer {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            margin-top: 20px;
            color: white;
        }

        .btn-back {
            padding: 4px 12px;
            border: 1px solid rgba(255,255,255,0.4);
            border-radius: var(--radius-sm);
            color: white !important;
            text-decoration: none;
            font-size: 0.9rem;
            transition: 0.3s;
        }

        .btn-back:hover {
            background: rgba(255,255,255,0.15);
        }

        /* Custom form-control for the theme */
        .form-control {
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: var(--radius-sm);
        }

        /* Strength Meter height */
        .strength-meter { height: 6px; background: rgba(255,255,255,0.2); border-radius: 10px; overflow: hidden; }
        .bar { height: 100%; width: 0%; transition: 0.3s; }
    </style>
</head>
<body class="admin-page">
    <div class="bg-image"></div>

    <a href="index.html">
        <img src="img/caps_logo3.webp" alt="Logo" class="top-left-logo">
    </a>

    <div class="registration-container">
        <div class="reg-card">
            <div class="text-center mb-4">
                <h2 class="fw-bold">Industry Registration</h2>
                <p class="text-muted">Partner with us to find top talent</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger text-center"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="alert alert-success text-center"><?php echo $success; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Company Name</label>
                        <input type="text" name="company_name" class="form-control" placeholder="e.g. Tech Corp" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control" placeholder="Full Name" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="email@company.com" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone_number" class="form-control" placeholder="09XXXXXXXXX" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" id="reg-password" class="form-control" required>
                        <div class="strength-meter mt-2"><div id="strength-bar" class="bar"></div></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn w-100 py-2 fw-bold" style="background-color: var(--primary); color: white; border: none;">
                        Register Account
                    </button>
                </div>

                <div class="form-footer">
                    <span>Already have an account? <a href="login.php" class="btn-back">Login</a></span>
                    <span class="opacity-50">|</span>
                    <a href="registration.html" class="btn-back">Back</a>
                </div>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>