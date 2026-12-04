<?php
session_start();
include("../includes/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];

    // Update request status
    $conn->query("UPDATE requests SET status='$status' WHERE id=$id");

    // Fetch the user who made the request
    $req = $conn->query("SELECT user_id FROM requests WHERE id=$id")->fetch_assoc();
    $user_id = $req['user_id'];

    // Generate notification message
    $msg = "Your wheelchair request #$id status is now: $status";

    // Insert notification
    $conn->query("INSERT INTO notifications (user_id, message) VALUES ($user_id, '$msg')");

    echo "<script>alert('Request status updated & user notified!'); window.location='requests.php';</script>";
}
?>
