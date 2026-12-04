<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'recipient') {
    header("Location: ../login.php"); exit;
}
$user_id = $_SESSION['user_id'];

// Get the latest request
$query = "SELECT r.*, d.wheelchair_details, d.county as donor_county 
          FROM requests r 
          LEFT JOIN donations d ON r.assigned_donation_id = d.id 
          WHERE r.user_id = ? ORDER BY r.date DESC LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Recipient Dashboard - MobilityBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .dashboard-header { margin-bottom: 30px; }
        .status-hero { padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 30px; color: white; }
        .hero-pending { background: linear-gradient(135deg, #1e88e5, #1565c0); }
        .hero-fulfilled { background: linear-gradient(135deg, #2e7d32, #1b5e20); }
        
        .status-card { 
            background: white; padding: 25px; border-radius: 12px; margin: 20px 0; 
            border-left: 8px solid #ddd; box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            display: flex; justify-content: space-between; align-items: center;
        }
        .fulfilled-border { border-left-color: #2e7d32; }
        .pending-border { border-left-color: #f9a825; }

        .status-badge { padding: 6px 15px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; }
        .badge-pending { background: #fff3e0; color: #ef6c00; }
        .badge-fulfilled { background: #e8f5e9; color: #2e7d32; }

        .action-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-top: 30px; }
        .btn-action { text-align: center; padding: 18px; background: #fff; text-decoration: none; color: #333; border-radius: 10px; border: 1px solid #ddd; font-weight: 600; transition: 0.3s; }
        .btn-action:hover { border-color: #1e88e5; transform: translateY(-3px); }
        .btn-primary { background: #1e88e5; color: white !important; border: none; }
    </style>
</head>
<body>
<div class="container">
    <div class="dashboard-header">
        <h2>Welcome Back, <?= htmlspecialchars($_SESSION['user_name']) ?> 👋</h2>
    </div>

    <?php if ($request): ?>
        <?php $isFulfilled = ($request['status'] == 'fulfilled'); ?>

        <div class="status-hero <?= $isFulfilled ? 'hero-fulfilled' : 'hero-pending' ?>">
            <h3 style="margin-top:0;">Wheelchair Request #<?= $request['id'] ?></h3>
            <div style="font-size: 1.8rem; font-weight: bold;">
                <?= $isFulfilled ? '✅ Assignment Complete' : '🔍 Current Status: In Review' ?>
            </div>
            <p style="opacity: 0.9; margin-bottom: 0;">
                <?php if ($isFulfilled): ?>
                    Request <strong>#<?= $request['id'] ?></strong> has been successfully fulfilled.
                <?php else: ?>
                    Request <strong>#<?= $request['id'] ?></strong> is currently being matched with available inventory.
                <?php endif; ?>
            </p>
        </div>

        <div class="status-card <?= $isFulfilled ? 'fulfilled-border' : 'pending-border' ?>">
            <div class="info-group">
                <h4 style="margin:0 0 5px 0;">Request Information</h4>
                <p style="margin:0; color:#666;">Location: <strong><?= htmlspecialchars($request['region']) ?></strong></p>
                <?php if ($isFulfilled): ?>
                    <p style="margin:5px 0 0; color:#2e7d32;"><strong>Assigned:</strong> <?= htmlspecialchars($request['wheelchair_details'] ?? 'Standard Mobility Unit') ?></p>
                <?php else: ?>
                    <p style="margin:5px 0 0; color:#666;">Condition: <?= htmlspecialchars($request['medical_condition']) ?></p>
                <?php endif; ?>
            </div>
            <div class="status-badge <?= $isFulfilled ? 'badge-fulfilled' : 'badge-pending' ?>">
                <?= ucfirst($request['status']) ?>
            </div>
        </div>
    <?php else: ?>
        <div style="text-align:center; padding: 60px 20px; background: white; border-radius: 15px; border: 2px dashed #cbd5e0;">
            <h3>Need Mobility Assistance?</h3>
            <p>Apply for a wheelchair today to be added to our matching system.</p>
            <a href="request.php" class="btn-action btn-primary" style="display:inline-block; margin-top:10px;">Start Application</a>
        </div>
    <?php endif; ?>

    <div class="action-grid">
        <a href="request.php" class="btn-action btn-primary">➕ New Request</a>
        <a href="my_requests.php" class="btn-action">📋 View My Requests</a>
        <a href="../logout.php" class="btn-action" style="color: #e53e3e;">Logout</a>
    </div>
</div>
</body>
</html>