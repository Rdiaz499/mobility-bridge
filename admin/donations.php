<?php
session_start();
include '../includes/db.php';
include '../includes/email_functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

$update_msg = "";

// --- 1. CAPTURE ALL FILTERS ---
$filter_type   = $_GET['type'] ?? 'all'; 
$filter_status = $_GET['status'] ?? 'all';
$filter_county = $_GET['county'] ?? 'all';
$filter_period = $_GET['period'] ?? 'all';

// --- 2. HANDLE STATUS UPDATE ---
if (isset($_POST['donation_id']) && isset($_POST['status'])) {
    $donation_id = intval($_POST['donation_id']);
    $status = $_POST['status'];
    
    $stmt = $conn->prepare("UPDATE donations SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $donation_id);
    
    if ($stmt->execute()) {
        $update_msg = "Donation #$donation_id updated to " . ucfirst($status);
        
        $getDonor = $conn->prepare("
            SELECT u.email, u.name, d.user_id, d.donation_type, d.amount, d.quantity, d.wheelchair_details 
            FROM donations d 
            JOIN users u ON d.user_id = u.id 
            WHERE d.id = ?");
        $getDonor->bind_param("i", $donation_id);
        $getDonor->execute();
        $donorData = $getDonor->get_result()->fetch_assoc();
        
        if ($donorData && $status === 'approved') {
            $subject = "Donation Approved - MobilityBridge Impact";
            $detail = ($donorData['donation_type'] === 'funds') 
                      ? "KES " . number_format($donorData['amount']) 
                      : $donorData['quantity'] . " wheelchair(s) (" . $donorData['wheelchair_details'] . ")";

            $emailContent = "Excellent news! Your donation of <strong>$detail</strong> has been <strong>Approved</strong>. Thank you for making a difference!";
            sendStatusNotification($donorData['email'], $donorData['name'], $subject, $emailContent);
        }
    }
}

// --- 3. DYNAMIC QUERY BUILDING ---
$conditions = [];
$params = [];
$types = "";

if ($filter_type !== 'all') {
    $conditions[] = "donation_type = ?";
    $params[] = $filter_type;
    $types .= "s";
}
if ($filter_status !== 'all') {
    $conditions[] = "status = ?";
    $params[] = $filter_status;
    $types .= "s";
}
if ($filter_county !== 'all') {
    $conditions[] = "county = ?";
    $params[] = $filter_county;
    $types .= "s";
}
if ($filter_period === 'last_month') {
    $conditions[] = "date >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Fetch main data
$sql = "SELECT d.*, u.name as donor_name FROM donations d LEFT JOIN users u ON d.user_id = u.id $where_clause ORDER BY d.date DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$result = $stmt->get_result();

// Calculate Fund Pool (Approved only)
$fund_res = $conn->query("SELECT SUM(amount) as total FROM donations WHERE donation_type='funds' AND status='approved'");
$fund_pool = $fund_res->fetch_assoc()['total'] ?? 0;

// Fetch unique counties for the dropdown
$counties_list = $conn->query("SELECT DISTINCT county FROM donations WHERE county IS NOT NULL AND county != '' ORDER BY county ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inventory Management - MobilityBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; margin: 0; }
        .admin-nav { background: #1e88e5; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .container { padding: 20px; max-width: 1300px; margin: auto; }
        .summary-card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; border-left: 6px solid #2e7d32; }
        
        /* New Filter Bar Styling */
        .filter-section { background: white; padding: 20px; border-radius: 10px; margin-bottom: 25px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
        .filter-form { display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-size: 0.75rem; font-weight: bold; color: #666; text-transform: uppercase; }
        .filter-group select { padding: 8px; border-radius: 5px; border: 1px solid #ddd; background: #f9f9f9; min-width: 140px; }
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        th, td { padding: 15px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #f8f9fa; color: #888; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 0.75em; font-weight: bold; }
        .bg-funds { background: #e8f5e9; color: #2e7d32; }
        .bg-wheel { background: #e3f2fd; color: #1565c0; }
        .qty-tag { background: #333; color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.7rem; margin-right: 5px; }
        .btn-reset { text-decoration: none; color: #d32f2f; font-size: 0.85rem; padding-bottom: 10px; }
    </style>
</head>
<body>
    <nav class="admin-nav">
        <strong>MobilityBridge Inventory</strong>
        <a href="dashboard.php" style="color:white; text-decoration:none;">← Back to Dashboard</a>
    </nav>

    <div class="container">
        <div class="summary-card">
            <h2 style="margin:0;">💰 KES <?php echo number_format($fund_pool, 2); ?></h2>
            <p style="color:#666; margin:5px 0 0;">Total Approved Fund Pool available for matching.</p>
        </div>

        <?php if ($update_msg): ?>
            <div style="background:#d4edda; color:#155724; padding:15px; margin-bottom:20px; border-radius:8px;"><?= $update_msg ?></div>
        <?php endif; ?>

        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Donation Type</label>
                    <select name="type" onchange="this.form.submit()">
                        <option value="all" <?= $filter_type=='all'?'selected':'' ?>>All Types</option>
                        <option value="funds" <?= $filter_type=='funds'?'selected':'' ?>>Funds Only</option>
                        <option value="wheelchair" <?= $filter_type=='wheelchair'?'selected':'' ?>>Wheelchairs Only</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Status</label>
                    <select name="status" onchange="this.form.submit()">
                        <option value="all" <?= $filter_status=='all'?'selected':'' ?>>Any Status</option>
                        <option value="pending" <?= $filter_status=='pending'?'selected':'' ?>>Pending</option>
                        <option value="approved" <?= $filter_status=='approved'?'selected':'' ?>>Approved</option>
                        <option value="completed" <?= $filter_status=='completed'?'selected':'' ?>>Completed</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>County</label>
                    <select name="county" onchange="this.form.submit()">
                        <option value="all" <?= $filter_county=='all'?'selected':'' ?>>All Counties</option>
                        <?php while($c = $counties_list->fetch_assoc()): ?>
                            <option value="<?= $c['county'] ?>" <?= $filter_county==$c['county']?'selected':'' ?>><?= htmlspecialchars($c['county']) ?></option>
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

                <a href="donations.php" class="btn-reset">Reset Filters</a>
            </form>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Date</th><th>Donor</th><th>Type</th><th>Details / Amount</th><th>Location</th><th>Status</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= $row['id'] ?></td>
                        <td style="font-size: 0.8rem; color: #777;"><?= date('M d, Y', strtotime($row['date'])) ?></td>
                        <td><strong><?= htmlspecialchars($row['donor_name'] ?? 'Guest Donor') ?></strong></td>
                        <td><span class="badge <?= $row['donation_type']=='funds' ? 'bg-funds' : 'bg-wheel' ?>"><?= strtoupper($row['donation_type']) ?></span></td>
                        <td>
                            <?php if($row['donation_type']=='funds'): ?>
                                <strong>KES <?= number_format($row['amount']) ?></strong>
                            <?php else: ?>
                                <span class="qty-tag">QTY: <?= $row['quantity'] ?></span>
                                <strong><?= htmlspecialchars($row['wheelchair_details']) ?></strong>
                                <br><small style="color:#888;">Cond: <?= ucfirst(str_replace('_', ' ', $row['wheelchair_condition'])) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>📍 <?= htmlspecialchars($row['county'] ?: 'N/A') ?></td>
                        <td><span style="font-size:0.85rem; font-weight:bold; color: #555;"><?= ucfirst($row['status']) ?></span></td>
                        <td>
                            <form method="post" style="margin:0;">
                                <input type="hidden" name="donation_id" value="<?= $row['id'] ?>">
                                <select name="status" onchange="this.form.submit()" style="padding:5px; border-radius:4px; border:1px solid #ccc;">
                                    <option value="pending" <?= $row['status']=='pending'?'selected':'' ?>>Pending</option>
                                    <option value="approved" <?= $row['status']=='approved'?'selected':'' ?>>Approved</option>
                                    <option value="completed" <?= $row['status']=='completed'?'selected':'' ?>>Completed</option>
                                    <option value="failed" <?= $row['status']=='failed'?'selected':'' ?>>Rejected</option>
                                </select>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align:center; padding:40px; color:#999;">No donations found matching these criteria.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>