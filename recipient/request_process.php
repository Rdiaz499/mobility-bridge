<?php
session_start();
include("../includes/db.php");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['user_id'])) {
    $gender = $_POST['gender'];
    $age    = intval($_POST['age']);
    $user_id   = $_SESSION['user_id'];
    $full_name = trim($_POST['name']);
    $phone     = trim($_POST['phone']);
    $region    = trim($_POST['location']);
    $medical   = trim($_POST['condition']);
    $notes     = trim($_POST['notes']);

    // Prepared & secure insert — correct parameter count (6 variables)
    $sql = "INSERT INTO requests (user_id, full_name, gender, age, phone, region, medical_condition, notes, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ississss", $user_id, $full_name, $gender, $age, $phone, $region, $medical, $notes);


    if ($stmt->execute()) {
        echo "<script>alert('Request Submitted Successfully'); window.location='my_requests.php';</script>";
    } else {
        echo "ERROR: " . $stmt->error;
    }

    $stmt->close();
}
?>
