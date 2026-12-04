<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MobilityBridge - Admin</title>
    <style>
        body {
    margin: 0;
    font-family: Arial, sans-serif;
    display: flex;
    height: 100vh;
}

.sidebar {
    width: 220px;
    background: #333;
    color: #fff;
    height: 100vh;
    padding-top: 20px;
    position: fixed; /* keep sidebar fixed */
    left: 0;
    top: 0;
}

.sidebar a {
    display: block;
    color: #fff;
    padding: 12px 20px;
    text-decoration: none;
}

.sidebar a:hover {
    background: #575757;
}

.content {
    margin-left: 240px; /* give space for sidebar */
    padding: 30px;
    flex: 1;
    background: #f9f9f9; /* light background for contrast */
    min-height: 100vh;
}
    </style>
</head>
<body>
    <div class="sidebar">
        <h2 style="text-align:center;">Admin Panel</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="donations.php">Donations</a>
        <a href="requests.php">Requests</a>
        <a href="analytics.php">Analytics</a>
        <a href="../logout.php">Logout</a>
    </div>
    <div class="content">
