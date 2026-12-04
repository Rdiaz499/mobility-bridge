<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT donation_type, amount, wheelchair_details, comment, status, date FROM donations WHERE user_id = ? ORDER BY date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Donations - MobilityBridge</title>
    <style>
        table { border-collapse: collapse; width: 90%; margin: 20px auto; font-family: sans-serif; }
        th, td { border: 1px solid #ccc; padding: 12px; text-align: left; }
        th { background-color: #1e88e5; color: white; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 0.85em; font-weight: bold; }
        .status-awaiting_payment { background: #fff3e0; color: #ef6c00; }
        .status-approved { background: #e8f5e9; color: #2e7d32; }
        .status-pending { background: #e3f2fd; color: #1565c0; }
    </style>
</head>
<body>
    <div style="max-width: 1000px; margin: auto;">
        <h2>My Donation History</h2>
        <p>User: <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong></p>

        <table>
            <tr>
                <th>Type</th>
                <th>Amount/Qty</th>
                <th>Details</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo ucfirst($row['donation_type']); ?></td>
                <td><?php echo $row['amount'] ? 'KES ' . number_format($row['amount'], 2) : '-'; ?></td>
                <td><?php echo htmlspecialchars($row['wheelchair_details'] ?? $row['comment'] ?? '-'); ?></td>
                <td>
                    <span class="status-badge status-<?php echo $row['status']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $row['status'])); ?>
                    </span>
                </td>
                <td><?php echo date('d M Y', strtotime($row['date'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
        <p style="text-align:center;"><a href="donate.php">New Donation</a> | <a href="donor/dashboard.php">Dashboard</a></p>
    </div>
</body>
</html>