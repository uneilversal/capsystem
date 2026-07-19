<?php
require_once 'config.php';

// Enable error reporting (for development)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$error   = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $firstname  = trim($_POST['first_name']);
    $middlename = trim($_POST['middle_name']);
    $lastname   = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $password   = trim($_POST['password']);
    $phonenum   = trim($_POST['phone_number']);
    $course     = trim($_POST['course']);
    $year_graduated = trim($_POST['year_graduated']);
    $confirm    = trim($_POST['confirm-password']);

    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else { 
        // Check if email already exists 
        $check_email = "SELECT id FROM alumni WHERE email = ?"; 
        if ($check_stmt = $conn->prepare($check_email)) { 
            $check_stmt->bind_param("s", $email); 
            $check_stmt->execute(); $check_stmt->store_result();
            
            if ($check_stmt->num_rows > 0) {
                $error = "This email is already registered."; 
            } else {
                // Safe to insert
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $sql = "INSERT INTO alumni (first_name, middle_name, last_name, email, password, phone_number, course, year_graduated) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                
                if ($stmt = $conn->prepare($sql)) {
                    $stmt->bind_param("ssssssss", $firstname, $middlename, $lastname, $email, $hashed_password, $phonenum, $course, $year_graduated);
                    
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


<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumni Registration | CAPS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.3.1/dist/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Logo and Card Transparency Fix */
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

        .reg-card {
            width: 100%;
            max-width: 700px;
            background: transparent;  /* Removed white card */
            padding: 40px;
        }

        /* Make text readable on the blurred background */
        .reg-card h2, .form-label, .text-muted, .text-center p {
            color: #ffffff !important;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.8);
        }
        /* Base alert style */
        .alert {
          padding: 12px 20px;
          margin-bottom: 15px;
          border-radius: 4px;
          font-weight: 500;
        }

        /* Error (red) */
        .alert-danger {
          background-color: #C43131;
          color: #FFFFFF;
          border: 1px solid #C43131;
        }

        /* Success (green) */
        .alert-success {
          background-color: #d4edda;
          color: #155724;
          border: 1px solid #c3e6cb;
        }
		.registration-container {
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh; /* full viewport height */
    }
        .registration-container {
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
    }

    /* The Rectangular Glass Background */
		.reg-card {
    		width: 100%;
    		max-width: 750px; 
    		background: rgba(255, 255, 255, 0.1); 
    		backdrop-filter: blur(12px); 
    		-webkit-backdrop-filter: blur(12px);
    		padding: 40px;
    
    /* ROUNDED CORNERS SETTINGS */
    		border-radius: 50px; /* This uses the 20px rounding from theme.css */
    		border: 1px solid rgba(255, 255, 255, 0.2);
    
    		box-shadow: var(--shadow-md); /* Adds the depth from your unified theme */
		}

    /* Text Contrast Fixes */
    .reg-card h2, .form-label {
        color: #ffffff !important;
        text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
    }

    /* Centered Footer Logic */
    .form-footer {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 12px;
        margin-top: 25px;
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.9rem;
    }

    .btn-back {
        padding: 4px 12px;
        border: 1px solid rgba(255,255,255,0.4);
        border-radius: var(--radius-sm);
        color: white !important;
        text-decoration: none;
        transition: 0.3s;
    }

    .btn-back:hover {
        background: rgba(255,255,255,0.15);
    }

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
                <h2 class="fw-bold" style="color: #172554;">Alumni Registration</h2>
                <p class="text-muted">Fill in your details to join the network</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger text-center"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="alert alert-success text-center"><?php echo $success; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" class="form-control" placeholder="Juan" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Middle Name</label>
                        <input type="text" name="middle_name" class="form-control" placeholder="Dela">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" class="form-control" placeholder="Cruz" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="juan@example.com" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone_number" class="form-control" placeholder="09123456789" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Course</label>
                        <input type="text" name="course" class="form-control" placeholder="BS in Information Technology" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label class="form-label">Year Graduated</label>
                        <input type="number" name="year_graduated" class="form-control" 
                               placeholder="2024" min="1950" max="2030" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" id="reg-password" class="form-control" required>
                        <div class="strength-meter mt-2"><div id="strength-bar" class="bar"></div></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm-password" class="form-control" required>
                    </div>
                </div>

				<div class="mt-4">
    				<button type="submit" class="btn w-100 py-2 fw-bold" style="background-color: var(--primary); color: white; border: none;">
        				Register Account
    				</button>
				</div>

				<div class="form-footer">
    				<span>Already have an account?   <a href="login.php" class="btn-back">Login</a></span>
    					<span class="opacity-50">|</span>
    				<a href="registration.html" class="btn-back">Back</a>
				</div>
                
            </form>

    </div>

    <script src="script.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>