<?php
session_start();
// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

include '../includes/db.php';
include '../includes/email_functions.php'; // ADDED for matching notifications

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

// 1. Get Settings & Available Fund Pool
$price_res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'chair_price'");
$chair_price = ($price_res && $price_res->num_rows > 0) ? intval($price_res->fetch_assoc()['setting_value']) : 15000;

$funds_res = $conn->query("SELECT SUM(amount) as total FROM donations WHERE donation_type = 'funds' AND status = 'approved'");
$available_funds = $funds_res->fetch_assoc()['total'] ?? 0;

// --- ACTIONS ---
if (isset($_POST['match_now'])) {
    $req_id = intval($_POST['request_id']);
    $don_id = intval($_POST['donation_id']);
    
    // 1. Fetch Request & Recipient details
    $check = $conn->query("SELECT r.id, u.email, u.name FROM requests r JOIN users u ON r.user_id = u.id WHERE r.id = $req_id AND r.status = 'approved'");
    
    // 2. Fetch Donation current quantity
    $don_check = $conn->query("SELECT quantity FROM donations WHERE id = $don_id");
    
    if($check->num_rows > 0 && $don_check->num_rows > 0) {
        $recipient = $check->fetch_assoc();
        $donation = $don_check->fetch_assoc();
        $current_qty = intval($donation['quantity']);

        // START TRANSACTION (Best practice for multi-query logic)
        $conn->begin_transaction();

        try {
            // A. Update the Request to fulfilled
            $conn->query("UPDATE requests SET status = 'fulfilled', assigned_donation_id = $don_id WHERE id = $req_id");

            // B. Inventory Logic: Subtract or Complete
            if ($current_qty > 1) {
                // Just reduce the count by 1
                $conn->query("UPDATE donations SET quantity = quantity - 1 WHERE id = $don_id");
            } else {
                // Last item used, mark as completed
                $conn->query("UPDATE donations SET quantity = 0, status = 'completed' WHERE id = $don_id");
            }

            // C. Notify Recipient
            $subject = "Great News: A Wheelchair has been matched!";
            $message = "Hello {$recipient['name']}, we have successfully matched a donor to your **Request #$req_id**. Our logistics team is now preparing the wheelchair for delivery.";
            sendStatusNotification($recipient['email'], $recipient['name'], $subject, $message);

            $conn->commit();
            header("Location: match_requests.php?success=1"); exit;

        } catch (Exception $e) {
            $conn->rollback();
            echo "Error during matching: " . $e->getMessage();
        }
    }
}

if (isset($_POST['fund_request'])) {
    $req_id = intval($_POST['request_id']);
    
    $check = $conn->query("SELECT r.id, u.email, u.name FROM requests r JOIN users u ON r.user_id = u.id WHERE r.id = $req_id AND r.status = 'approved'");
    if($check->num_rows > 0) {
        $recipient = $check->fetch_assoc();
        
        $conn->query("UPDATE requests SET status = 'fulfilled', notes = 'Purchased via Fund Pool' WHERE id = $req_id");
        
        // NOTIFY RECIPIENT
        $subject = "Update: Your Request #$req_id is being fulfilled";
        $message = "Hello {$recipient['name']}, we have allocated funds from our donor pool to purchase a new wheelchair for you. Delivery arrangements are underway.";
        sendStatusNotification($recipient['email'], $recipient['name'], $subject, $message);
        
        header("Location: match_requests.php?success=1"); exit;
    }
}

// FETCH REQUESTS: Only show 'approved' requests that are ready for matching
$requests = $conn->query("SELECT r.*, u.name as recipient_name FROM requests r JOIN users u ON r.user_id = u.id WHERE r.status = 'approved'");
?>
<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <title>Smart Fulfillment Center - MobilityBridge</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; }

        .admin-nav { background: #1e88e5; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }

        .admin-nav a { color: white; text-decoration: none; font-weight: bold; font-size: 0.9rem; }

       

        .match-container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }

        .header-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 30px; border-left: 5px solid #2e7d32; display: flex; justify-content: space-between; align-items: center; }

       

        .request-card { background: white; border-radius: 12px; margin-bottom: 25px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); border: 1px solid #e0e0e0; }

        .card-body { display: grid; grid-template-columns: 1.2fr 1fr 1fr; }

       

        .col { padding: 25px; border-right: 1px solid #f0f0f0; }

        .col:last-child { border-right: none; }

        .col-header { font-size: 0.7rem; text-transform: uppercase; color: #888; font-weight: 800; letter-spacing: 1px; margin-bottom: 15px; display: block; }

       

        .region-badge { background: #e3f2fd; color: #0d47a1; padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; }

        .item-row { background: #fff; border: 1px solid #eee; padding: 12px; margin-bottom: 10px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; transition: 0.2s; }

        .item-row:hover { border-color: #1e88e5; }

       

        .btn-assign { background: #2e7d32; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.75rem; font-weight: bold; }

        .btn-ship { background: #1565c0; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 0.75rem; font-weight: bold; }

        .btn-fund { background: #ef6c00; color: white; border: none; padding: 15px; width: 100%; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 0.9rem; }

        .btn-fund:disabled { background: #ccc; cursor: not-allowed; }

       

        .no-stock { color: #999; font-size: 0.85rem; font-style: italic; background: #fafafa; padding: 15px; border-radius: 8px; text-align: center; }

        .cond-badge { font-size: 0.65rem; padding: 2px 6px; border-radius: 4px; background: #f0f0f0; color: #555; }

    </style>

</head>

<body>



    <nav class="admin-nav">

        <div style="font-size: 1.2rem; font-weight: bold;">MobilityBridge Fulfillment</div>

        <div><a href="requests.php">View All Requests</a> | <a href="dashboard.php">Dashboard</a></div>

    </nav>



    <div class="match-container">

        <div class="header-card">

            <div>

                <h2 style="margin:0; color: #333;">Matchmaker Workbench</h2>

                <p style="color:#666; margin: 5px 0 0;">Matching pending requests to <strong>Approved</strong> inventory.</p>

            </div>

            <div style="text-align: right;">

                <span style="font-size: 0.8rem; color: #888;">FUND POOL BALANCE</span>

                <div style="font-size: 1.5rem; font-weight: bold; color: #2e7d32;">KES <?= number_format($available_funds, 2) ?></div>

            </div>

        </div>



        <?php if ($requests->num_rows > 0): ?>

            <?php while($req = $requests->fetch_assoc()):

                $current_region = $req['region'];

                $req_id = $req['id'];

            ?>

                <div class="request-card">

                    <div class="card-body">

                        <div class="col">

                            <span class="col-header">Recipient Detail</span>

                            <h3 style="margin: 5px 0;"><?= htmlspecialchars($req['recipient_name']) ?></h3>

                            <span class="region-badge">📍 <?= htmlspecialchars($current_region) ?></span>

                            <p style="font-size: 0.85rem; color:#555; margin-top:15px; line-height: 1.5;">

                                <strong>Medical Note:</strong><br>

                                <?= htmlspecialchars($req['medical_condition'] ?? 'No specific details provided.') ?>

                            </p>

                        </div>



                        <div class="col" style="background: #fcfcfc;">

                            <span class="col-header">Physical Stock Suggestion</span>

                           

                            <p style="font-size: 0.7rem; font-weight: bold; color: #2e7d32; margin-bottom: 8px;">LOCAL (<?= $current_region ?>)</p>

                            <?php

                            $local_stock = $conn->query("SELECT id, wheelchair_details, wheelchair_condition FROM donations WHERE county = '$current_region' AND donation_type = 'wheelchair' AND status = 'approved'");

                            if ($local_stock->num_rows > 0):

                                while($don = $local_stock->fetch_assoc()): ?>

                                    <div class="item-row">

                                        <span style="font-size:0.8rem;">

                                            <?= htmlspecialchars($don['wheelchair_details']) ?><br>

                                            <span class="cond-badge"><?= ucfirst(str_replace('_', ' ', $don['wheelchair_condition'])) ?></span>

                                        </span>

                                        <form method="POST">

                                            <input type="hidden" name="request_id" value="<?= $req_id ?>">

                                            <input type="hidden" name="donation_id" value="<?= $don['id'] ?>">

                                            <button type="submit" name="match_now" class="btn-assign">Assign</button>

                                        </form>

                                    </div>

                                <?php endwhile;

                            else: echo "<div class='no-stock'>No local chairs in $current_region.</div>"; endif; ?>



                            <p style="font-size: 0.7rem; font-weight: bold; color: #1565c0; margin: 20px 0 8px;">REMOTE (Other Counties)</p>

                            <?php

                            $remote_stock = $conn->query("SELECT id, wheelchair_details, county, wheelchair_condition FROM donations WHERE county != '$current_region' AND donation_type = 'wheelchair' AND status = 'approved' LIMIT 3");

                            if ($remote_stock->num_rows > 0):

                                while($don = $remote_stock->fetch_assoc()): ?>

                                    <div class="item-row">

                                        <span style="font-size:0.8rem;">

                                            <?= htmlspecialchars($don['wheelchair_details']) ?> <br>

                                            <small style="color:#888;">In: <?= htmlspecialchars($don['county']) ?></small>

                                        </span>

                                        <form method="POST">

                                            <input type="hidden" name="request_id" value="<?= $req_id ?>">

                                            <input type="hidden" name="donation_id" value="<?= $don['id'] ?>">

                                            <button type="submit" name="match_now" class="btn-ship">Ship</button>

                                        </form>

                                    </div>

                                <?php endwhile;

                            else: echo "<div class='no-stock'>No global stock found.</div>"; endif; ?>

                        </div>



                        <div class="col">

                            <span class="col-header">Financial Backup</span>

                            <div style="background: #fff3e0; padding: 15px; border-radius: 8px; border: 1px solid #ffe0b2;">

                                <p style="font-size: 0.8rem; margin: 0 0 10px; color: #e65100;">Purchase a new chair from the general fund pool if inventory is empty.</p>

                                <form method="POST">

                                    <input type="hidden" name="request_id" value="<?= $req_id ?>">

                                    <button type="submit" name="fund_request" class="btn-fund" <?= ($available_funds < $chair_price) ? 'disabled' : '' ?>>

                                        <?= ($available_funds < $chair_price) ? 'Insufficient Funds' : 'Confirm Fund Purchase' ?>

                                    </button>

                                </form>

                                <p style="font-size: 0.7rem; color: #888; text-align: center; margin-top: 10px;">Cost: KES <?= number_format($chair_price) ?></p>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div style="text-align:center; padding: 80px 20px; background:white; border-radius:12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">

                <h3 style="color:#999;">Queue Clear! No pending requests.</h3>

                <a href="dashboard.php" class="btn-assign" style="text-decoration:none; padding: 10px 20px;">Return to Dashboard</a>

            </div>

        <?php endif; ?>

    </div>

</body>

</html>

