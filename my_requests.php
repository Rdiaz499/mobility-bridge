<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'recipient') {
    header("Location: login.php");
    exit;
}

include("includes/db.php");

$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM requests WHERE user_id = ? ORDER BY date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Requests - MobilityBridge</title>
</head>
<body>
    <h2>My Wheelchair Requests</h2>
    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Full Name</th>
            <th>Gender</th>
            <th>Age</th>
            <th>Region</th>
            <th>Medical Need</th>
            <th>Status</th>
            <th>Date</th>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['full_name']); ?></td>
            <td><?php echo ucfirst($row['gender']); ?></td>
            <td><?php echo $row['age']; ?></td>
            <td><?php echo htmlspecialchars($row['region']); ?></td>
            <td><?php echo htmlspecialchars($row['medical_need']); ?></td>
            <td><?php echo ucfirst($row['status']); ?></td>
            <td><?php echo $row['date']; ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>
