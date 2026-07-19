<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to CAPS</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preload" href="img/caps_logo2.png" as="image">
</head>
<body style="background: #172554;"> 
    <div class="welcome-overlay">
        <h1 class="splash-text">Welcome to...</h1>
        <img src="img/caps_logo2.webp" alt="CAPS Logo" class="splash-logo">
    </div>

    <script>
        // Delays for 4.5 seconds, then redirects to the PHP login page
        setTimeout(() => {
            window.location.href = "./login.php";
        }, 4500);
    </script>
</body>
</html>