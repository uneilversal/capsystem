<?php
require_once 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id     = intval($_POST['id']);
    $firstname     = trim($_POST['first_name']);
    $middlename     = trim($_POST['middle_name']);
    $lastname      = trim($_POST['last_name']);
    $email         = trim($_POST['email']);
    $phonenum      = trim($_POST['phone_number']);
    $course        = trim($_POST['course']);

    $sql = "UPDATE alumni 
            SET first_name=?, middle_name=?, last_name=?, email=?, phone_number=?, course=? 
            WHERE id=?";

    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("ssssssi", $firstname, $middlename, $lastname, $email, $phonenum,  $course, $id);

        if ($stmt->execute()) {
            header("Location: alumni_list.php");
            exit();
        } else {
            echo "Error updating record: " . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}
?>
