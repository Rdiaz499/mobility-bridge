<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include("../includes/db.php");

// Helper function for clean counts
function getCount($conn, $table, $where = "1") {
    $res = $conn->query("SELECT COUNT(*) as total FROM $table WHERE $where");
    return $res->fetch_assoc()['total'] ?? 0;
}

// Donation Stats
$stats = [
    'don_total'     => getCount($conn, 'donations'),
    'don_pending'   => getCount($conn, 'donations', "status='pending'"),
    'don_approved'  => getCount($conn, 'donations', "status='approved'"),
    'req_total'     => getCount($conn, 'requests'),
    'req_pending'   => getCount($conn, 'requests', "status='pending'"),
    'req_approved'  => getCount($conn, 'requests', "status='approved'"),
    'matches'       => getCount($conn, 'requests', "status='fulfilled'")
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - MobilityBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1e88e5;
            --success: #2e7d32;
            --warning: #f57c00;
            --danger: #d32f2f;
            --dark: #263238;
            --light: #f4f7f6;
        }
        body { font-family: 'Inter', sans-serif; background: var(--light); margin: 0; display: flex; }
        
        /* Sidebar Navigation */
        .sidebar { width: 260px; background: var(--dark); height: 100vh; color: white; padding: 20px; position: fixed; }
        .sidebar h2 { font-size: 1.2rem; color: var(--primary); margin-bottom: 30px; }
        .nav-link { display: block; color: #b0bec5; text-decoration: none; padding: 12px; border-radius: 8px; margin-bottom: 10px; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); color: white; }

        /* Main Content Area */
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        
        /* Stat Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.02); position: relative; overflow: hidden; }
        .stat-card h3 { margin: 0; font-size: 0.85rem; color: #777; text-transform: uppercase; letter-spacing: 1px; }
        .stat-card .value { font-size: 2rem; font-weight: 700; margin: 10px 0; color: var(--dark); }
        .stat-card .indicator { font-size: 0.8rem; font-weight: 600; }
        .stat-card::after { content: ''; position: absolute; left: 0; top: 0; height: 100%; width: 5px; }
        
        .card-blue::after { background: var(--primary); }
        .card-orange::after { background: var(--warning); }
        .card-green::after { background: var(--success); }

        /* Quick Action Buttons */
        .action-bar { display: flex; gap: 15px; margin-top: 20px; }
        .btn-action { 
            background: white; border: 1px solid #ddd; padding: 15px 25px; border-radius: 10px; 
            text-decoration: none; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 10px;
            transition: 0.3s;
        }
        .btn-action:hover { border-color: var(--primary); color: var(--primary); box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        
        .logout-btn { color: var(--danger); font-weight: bold; text-decoration: none; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>MobilityBridge</h2>
        <a href="dashboard.php" class="nav-link active">🏠 Dashboard</a>
        <a href="donations.php" class="nav-link">🎁 Donations</a>
        <a href="requests.php" class="nav-link">♿ Requests</a>
        <a href="match_requests.php" class="nav-link">🔗 Matchmaker</a>
        <a href="analytics.php" class="nav-link">📊 Analytics</a>
        <div style="margin-top: 50px;">
            <a href="../logout.php" class="logout-btn">✕ Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <div>
                <h1 style="margin:0;">System Overview</h1>
                <p style="color:#777;">Welcome back, Admin. Here is what's happening today.</p>
            </div>
            <a href="match_requests.php" class="btn-action" style="background: var(--primary); color: white; border: none;">
                🚀 Start Matching
            </a>
        </div>

        <h2 style="font-size: 1.1rem; margin-bottom: 20px;">Donation Inventory</h2>
        <div class="stats-grid">
            <div class="stat-card card-blue">
                <h3>Total Received</h3>
                <div class="value"><?= $stats['don_total'] ?></div>
                <a href="donations.php" class="indicator" style="color:var(--primary)">View All Items →</a>
            </div>
            <div class="stat-card card-orange">
                <h3>Pending Review</h3>
                <div class="value"><?= $stats['don_pending'] ?></div>
                <span class="indicator" style="color:var(--warning)">Requires Attention</span>
            </div>
            <div class="stat-card card-green">
                <h3>Available Stock</h3>
                <div class="value"><?= $stats['don_approved'] ?></div>
                <span class="indicator" style="color:var(--success)">Ready to Match</span>
            </div>
        </div>

        <h2 style="font-size: 1.1rem; margin-bottom: 20px;">Recipient Requests</h2>
        <div class="stats-grid">
            <div class="stat-card card-blue">
                <h3>Total Requests</h3>
                <div class="value"><?= $stats['req_total'] ?></div>
                <a href="requests.php" class="indicator" style="color:var(--primary)">View All Requests →</a>
            </div>
            <div class="stat-card card-orange">
                <h3>Unprocessed</h3>
                <div class="value"><?= $stats['req_pending'] ?></div>
                <span class="indicator" style="color:var(--warning)">New Applications</span>
            </div>
            <div class="stat-card card-green">
                <h3>Impact Made</h3>
                <div class="value"><?= $stats['matches'] ?></div>
                <span class="indicator" style="color:var(--success)">Fulfilled Matches</span>
            </div>
        </div>

        <h2 style="font-size: 1.1rem; margin-bottom: 20px;">Quick Tasks</h2>
        <div class="action-bar">
            <a href="donations.php?status=pending" class="btn-action">Verify New Donations</a>
            <a href="requests.php?status=pending" class="btn-action">Review New Requests</a>
            <a href="analytics.php" class="btn-action">Download Reports</a>
        </div>
    </div>

</body>
</html>