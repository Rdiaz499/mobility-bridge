<?php
session_start();
include("../includes/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'recipient') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$result = $conn->query("SELECT * FROM requests WHERE user_id = $user_id ORDER BY date DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Wheelchair Requests</title>
</head>
<body>

<h2>📄 My Wheelchair Requests</h2>
<p>Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?> — here are your submissions:</p>

<table border="1" cellpadding="8">
    <tr>
        <th>ID</th>
        <th>Full Name</th>
        <th>Phone</th>
        <th>Region</th>
        <th>Condition</th>
        <th>Status</th>
        <th>Date</th>
    </tr>

    <?php while ($row = $result->fetch_assoc()) { ?>
    <tr>
        <td><?php echo $row['id']; ?></td>
        <td><?php echo $row['full_name']; ?></td>
        <td><?php echo $row['phone']; ?></td>
        <td><?php echo $row['region']; ?></td>
        <td><?php echo $row['medical_condition']; ?></td>
        <td><b style="color:
            <?php
                if ($row['status'] == 'pending') echo 'orange';
                elseif ($row['status'] == 'approved') echo 'green';
                else echo 'blue';
            ?>"><?php echo ucfirst($row['status']); ?></b>
        </td>
        <td><?php echo $row['date']; ?></td>
    </tr>
    <?php } ?>

</table>

<br>
<a href="dashboard.php">⬅ Back to Dashboard</a>

</body>
</html>
