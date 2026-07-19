<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $studentnumber = trim($_POST['studentnumber']);
    $firstname     = trim($_POST['firstname']);
    $lastname      = trim($_POST['lastname']);
    $email         = trim($_POST['email']);
    $phonenum      = trim($_POST['phonenum']);
    $batchyear     = intval($_POST['batchyear']);
    $course        = trim($_POST['course']);
    $password      = trim($_POST['password']);

    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    $sql = "INSERT INTO alumni (studentnumber, firstname, lastname, email, password, phonenum, batchyear, course)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssssssis", $studentnumber, $firstname, $lastname, $email, $hashed_password, $phonenum, $batchyear, $course);

        if ($stmt->execute()) {
            header("Location: dashboard_admin.php");
            exit();
        } else {
            echo "Error inserting record: " . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}
?>
