<?php
session_start();
include("../includes/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'recipient') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// fetch notifications
$notifs = $conn->query("SELECT * FROM notifications WHERE user_id=$user_id ORDER BY date DESC");

// mark all as read
$conn->query("UPDATE notifications SET status='read' WHERE user_id=$user_id");
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Notifications</title>
</head>
<body>
<h2>🔔 Notifications</h2>

<table border="1" cellpadding="8">
<tr>
    <th>Message</th>
    <th>Date</th>
</tr>

<?php while($n = $notifs->fetch_assoc()) { ?>
<tr>
    <td><?php echo $n['message']; ?></td>
    <td><?php echo $n['date']; ?></td>
</tr>
<?php } ?>

</table>

<br>
<a href="dashboard.php">⬅ Back to Dashboard</a>
</body>
</html>
