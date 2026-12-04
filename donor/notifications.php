<?php
session_start();
include '../includes/db.php';

// Ensure donor is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'donor') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch notifications
$stmt = $conn->prepare(
    "SELECT message, date 
     FROM notifications 
     WHERE user_id = ? 
     ORDER BY date DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Notifications - MobilityBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }
        th {
            background-color: #f4f4f4;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>🔔 Notifications</h2>

    <?php if ($notifications->num_rows > 0): ?>
        <table>
            <tr>
                <th>Message</th>
                <th>Date</th>
            </tr>
            <?php while ($row = $notifications->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['message']); ?></td>
                    <td><?php echo $row['date']; ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php else: ?>
        <p>No notifications yet.</p>
    <?php endif; ?>

    <p><a href="dashboard.php">⬅ Back to Dashboard</a></p>
</div>

</body>
</html>