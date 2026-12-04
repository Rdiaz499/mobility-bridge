<?php
session_start();
include '../includes/db.php';
include '../includes/email_functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

$update_msg = "";

// --- 1. CAPTURE FILTERS ---
$status        = $_GET['status'] ?? 'pending';
$filter_region = $_GET['region'] ?? 'all';
$filter_period = $_GET['period'] ?? 'all';

// --- 2. HANDLE APPROVAL ACTION ---
if (isset($_POST['approve_id'])) {
    $request_id = intval($_POST['approve_id']);
    $stmt = $conn->prepare("UPDATE requests SET status = 'approved' WHERE id = ?");
    $stmt->bind_param("i", $request_id);
    
    if ($stmt->execute()) {
        $update_msg = "Request #$request_id has been approved and recipient notified.";

        $getRecipient = $conn->prepare("
            SELECT u.email, u.name, r.region 
            FROM requests r 
            JOIN users u ON r.user_id = u.id 
            WHERE r.id = ?");
        $getRecipient->bind_param("i", $request_id);
        $getRecipient->execute();
        $recipient = $getRecipient->get_result()->fetch_assoc();

        if ($recipient) {
            $subject = "Update: Your Wheelchair Request #$request_id";
            $message = "Hello {$recipient['name']},<br><br>
                        Your request for a wheelchair in <strong>{$recipient['region']}</strong> (Request ID: #$request_id) has been <strong>Approved</strong>.<br><br>
                        Our team is now searching our inventory to match you with a suitable donor.";
            sendStatusNotification($recipient['email'], $recipient['name'], $subject, $message);
        }
    }
}

// --- 3. DYNAMIC QUERY BUILDING ---
$conditions = [];
$params = [];
$types = "";

// Always filter by status (from tabs)
$conditions[] = "r.status = ?";
$params[] = $status;
$types .= "s";

// Filter by Region
if ($filter_region !== 'all') {
    $conditions[] = "r.region = ?";
    $params[] = $filter_region;
    $types .= "s";
}

// Filter by Period
if ($filter_period === 'last_month') {
    $conditions[] = "r.date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
}

$where_clause = "WHERE " . implode(" AND ", $conditions);

$sql = "SELECT r.*, u.name as r_name 
        FROM requests r 
        JOIN users u ON r.user_id = u.id 
        $where_clause 
        ORDER BY r.date DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Get unique regions for the dropdown
$regions_list = $conn->query("SELECT DISTINCT region FROM requests WHERE region != '' ORDER BY region ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Requests Overview - MobilityBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; margin: 0; }
        .admin-nav { background: #1e88e5; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .container { max-width: 1200px; margin: 30px auto; padding: 25px; background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        
        /* Filter Styles */
        .filter-row { display: flex; gap: 15px; background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 20px; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-size: 0.7rem; font-weight: bold; color: #777; text-transform: uppercase; }
        .filter-group select { padding: 8px; border-radius: 4px; border: 1px solid #ddd; }

        .tabs { margin-bottom: 20px; display: flex; gap: 10px; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        .tab { padding: 10px 20px; text-decoration: none; border-radius: 5px; color: #666; font-weight: 500; }
        .tab.active { background: #1e88e5; color: white; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #f8f9fa; color: #888; font-size: 0.75rem; text-transform: uppercase; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; }
        .status-pending { background: #fff3e0; color: #ef6c00; }
        .status-approved { background: #e3f2fd; color: #1565c0; }
        .status-fulfilled { background: #e8f5e9; color: #2e7d32; }
        .btn-approve { background: #28a745; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; font-weight: bold; }
    </style>
</head>
<body>

    <nav class="admin-nav">
        <strong>Request Management</strong>
        <a href="dashboard.php" style="color:white; text-decoration:none;">← Back to Dashboard</a>
    </nav>

    <div class="container">
        <?php if ($update_msg): ?><div style="background:#d4edda; color:#155724; padding:15px; border-radius:8px; margin-bottom:20px;"><?= $update_msg ?></div><?php endif; ?>

        <div class="tabs">
            <a href="?status=pending&region=<?= $filter_region ?>&period=<?= $filter_period ?>" class="tab <?= $status=='pending'?'active':'' ?>">Pending</a>
            <a href="?status=approved&region=<?= $filter_region ?>&period=<?= $filter_period ?>" class="tab <?= $status=='approved'?'active':'' ?>">Approved</a>
            <a href="?status=fulfilled&region=<?= $filter_region ?>&period=<?= $filter_period ?>" class="tab <?= $status=='fulfilled'?'active':'' ?>">Fulfilled</a>
            <a href="match_requests.php" class="tab" style="margin-left:auto; background:#2e7d32; color:white;">🚀 Matchmaker Workbench</a>
        </div>

        <form method="GET" class="filter-row">
            <input type="hidden" name="status" value="<?= $status ?>">
            
            <div class="filter-group">
                <label>Filter by Region</label>
                <select name="region" onchange="this.form.submit()">
                    <option value="all">All Regions</option>
                    <?php while($r = $regions_list->fetch_assoc()): ?>
                        <option value="<?= $r['region'] ?>" <?= $filter_region==$r['region']?'selected':'' ?>><?= htmlspecialchars($r['region']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="filter-group">
                <label>Timeframe</label>
                <select name="period" onchange="this.form.submit()">
                    <option value="all" <?= $filter_period=='all'?'selected':'' ?>>All Time</option>
                    <option value="last_month" <?= $filter_period=='last_month'?'selected':'' ?>>Last 30 Days</option>
                </select>
            </div>

            <a href="requests.php?status=<?= $status ?>" style="color:#d32f2f; font-size:0.8rem; text-decoration:none;">Clear Filters</a>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Recipient</th><th>Region</th><th>Medical Condition</th><th>Date</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= $row['id'] ?></td>
                        <td><strong><?= htmlspecialchars($row['r_name']) ?></strong></td>
                        <td>📍 <?= htmlspecialchars($row['region']) ?></td>
                        <td><?= htmlspecialchars($row['medical_condition']) ?></td>
                        <td><?= date('M d, Y', strtotime($row['date'])) ?></td>
                        <td><span class="badge status-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
                        <td>
                            <?php if ($row['status'] == 'pending'): ?>
                                <form method="POST" style="margin:0;">
                                    <input type="hidden" name="approve_id" value="<?= $row['id'] ?>">
                                    <button type="submit" class="btn-approve">Approve</button>
                                </form>
                            <?php else: ?>
                                <span style="color:#bbb; font-size:0.8rem;">Processed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align: center; padding: 40px; color: #999;">No requests match these filters.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>