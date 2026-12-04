<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'donor') {
    header("Location: ../login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$stats = $conn->query("SELECT SUM(CASE WHEN donation_type='funds' AND status='approved' THEN amount ELSE 0 END) as total_cash, COUNT(*) as total_count FROM donations WHERE user_id = $user_id")->fetch_assoc();

$impact_query = "SELECT u.name as full_name, r.region, d.wheelchair_details, r.date as fulfilled_date 
                 FROM requests r 
                 JOIN donations d ON r.assigned_donation_id = d.id 
                 JOIN users u ON r.user_id = u.id
                 WHERE d.user_id = ? AND r.status = 'fulfilled'
                 ORDER BY r.date DESC";
$impact_stmt = $conn->prepare($impact_query);
$impact_stmt->bind_param("i", $user_id);
$impact_stmt->execute();
$impact_results = $impact_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donor Dashboard - MobilityBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .stats-container { display: flex; gap: 20px; margin: 20px 0; }
        .stat-card { flex: 1; padding: 25px; border-radius: 12px; color: #fff; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .bg-blue { background: linear-gradient(135deg, #0288d1, #01579b); }
        .bg-green { background: linear-gradient(135deg, #2e7d32, #1b5e20); }
        .impact-card { background: #fff; padding: 20px; margin-bottom: 15px; border-radius: 10px; border-left: 6px solid #2e7d32; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
        .status-badge { background: #e8f5e9; color: #2e7d32; padding: 6px 15px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-top: 30px; }
        .btn-action { text-align: center; padding: 15px; background: #fff; text-decoration: none; color: #333; border-radius: 8px; border: 1px solid #ddd; font-weight: 600; }
    </style>
</head>
<body>
<div class="container">
    <h2>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h2>
    
    <div class="stats-container">
        <div class="stat-card bg-blue"><h3>KES <?= number_format($stats['total_cash'] ?? 0) ?></h3><p>Financial Impact</p></div>
        <div class="stat-card bg-green"><h3><?= $stats['total_count'] ?></h3><p>Total Donations</p></div>
    </div>

    <div class="impact-section">
        <h3>Direct Impact Tracking 🌍</h3>
        <?php if ($impact_results->num_rows > 0): ?>
            <?php while($row = $impact_results->fetch_assoc()): ?>
                <div class="impact-card">
                    <div>
                        <h4>Recipient: <?= htmlspecialchars($row['full_name']) ?></h4>
                        <p style="color: #666;"><?= htmlspecialchars($row['region']) ?> | <?= htmlspecialchars($row['wheelchair_details']) ?></p>
                        <small style="color: #999;">Filled: <?= date('M d, Y', strtotime($row['fulfilled_date'])) ?></small>
                    </div>
                    <div class="status-badge">Fulfilled</div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align:center; padding: 20px; border: 1px dashed #ccc;">No matches found yet. We will notify you!</p>
        <?php endif; ?>
    </div>

    <div class="action-grid">
        <a href="../donate.php" class="btn-action" style="background:#0288d1; color:white; border:none;">➕ New Donation</a>
        <a href="../my_donations.php" class="btn-action">📋 My History</a>
        <a href="../logout.php" class="btn-action">Logout</a>
    </div>
</div>
</body>
</html>