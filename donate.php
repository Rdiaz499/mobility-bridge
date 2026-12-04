<?php
session_start();
include 'includes/db.php';
include 'includes/mpesa_functions.php'; 

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'donor') {
    header("Location: login.php"); exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $donation_type = $_POST['donation_type'];
    $user_id = $_SESSION['user_id'];
    $comment = $_POST['comment'] ?? null;

    if ($donation_type === 'funds') {
        $amount = $_POST['amount'];
        $user_phone = $_POST['mpesa_number'];
        $formatted_phone = formatPhoneNumber($user_phone); 
        $accessToken = getAccessToken();
        
        // M-Pesa Logic
        $timestamp = date('YmdHis');
        $password = base64_encode(BUSINESS_SHORTCODE . PASSKEY . $timestamp);

        $stkData = [
            'BusinessShortCode' => BUSINESS_SHORTCODE,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => round($amount),
            'PartyA' => $formatted_phone,
            'PartyB' => BUSINESS_SHORTCODE,
            'PhoneNumber' => $formatted_phone,
            'CallBackURL' => CALLBACK_URL,
            'AccountReference' => 'MobilityBridge',
            'TransactionDesc' => 'Funds Donation'
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, STK_PUSH_URL);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type:application/json', 'Authorization:Bearer ' . $accessToken]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($stkData));
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false); 
        
        $response = curl_exec($curl);
        $resData = json_decode($response);

        if (isset($resData->ResponseCode) && $resData->ResponseCode == "0") {
            $checkoutRequestID = $resData->CheckoutRequestID; 
            $stmt = $conn->prepare("INSERT INTO donations (user_id, donation_type, amount, quantity, comment, status, mpesa_receipt) VALUES (?, 'funds', ?, 1, ?, 'awaiting_payment', ?)");
            $stmt->bind_param("idss", $user_id, $amount, $comment, $checkoutRequestID);
            $stmt->execute();
            echo "<script>alert('STK Push Sent! Check your phone.'); window.location.href = 'my_donations.php';</script>";
            exit;
        } else {
            $message = "M-Pesa Error: " . ($resData->errorMessage ?? 'Connection Failed');
        }
    } else {
        // PHYSICAL WHEELCHAIR FLOW
        $quantity = intval($_POST['quantity'] ?? 1);
        $details = $_POST['wheelchair_details'];
        $condition = $_POST['wheelchair_condition'];
        $county = $_POST['county'];
        $constituency = $_POST['constituency'];

        $stmt = $conn->prepare("INSERT INTO donations 
            (user_id, donation_type, quantity, wheelchair_details, wheelchair_condition, county, constituency, comment, status) 
            VALUES (?, 'wheelchair', ?, ?, ?, ?, ?, ?, 'pending')");

        $stmt->bind_param("iisssss", $user_id, $quantity, $details, $condition, $county, $constituency, $comment);
        
        if ($stmt->execute()) {
            echo "<script>alert('Thank you! Your donation has been recorded.'); window.location='my_donations.php';</script>";
            exit;
        } else {
            $message = "Database Error: " . $stmt->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donate - MobilityBridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .form-box { background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-top: 20px; }
        .input-group { margin-bottom: 15px; }
        label { font-weight: bold; display: block; margin-bottom: 5px; color: #333; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .btn-submit { background: #1e88e5; color: white; border: none; padding: 15px; border-radius: 6px; cursor: pointer; width: 100%; font-size: 1rem; font-weight: bold; }
        .section-header { padding: 10px; border-radius: 5px; margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body style="background:#f4f7f6;">
<div style="max-width: 600px; margin: 40px auto; padding: 0 20px;">
    <h2 style="text-align:center; color:#1e88e5;">Donate to MobilityBridge</h2>
    
    <?php if ($message): ?>
        <p style="background:#ffebee; color:#c62828; padding:15px; border-radius:6px;"><?= $message ?></p>
    <?php endif; ?>

    <div class="form-box">
        <form method="post">
            <div class="input-group">
                <label>I want to donate:</label>
                <select name="donation_type" id="donation_type" onchange="toggleForm(this.value)" required>
                    <option value="funds">Financial Support (M-Pesa)</option>
                    <option value="wheelchair">Physical Wheelchair</option>
                </select>
            </div>

            <div id="funds_area" style="background:#f1f8e9; padding:15px; border-radius:8px;">
                <div class="input-group">
                    <label>Amount (KES)</label>
                    <input type="number" name="amount" placeholder="e.g. 2500">
                </div>
                <div class="input-group">
                    <label>M-Pesa Number</label>
                    <input type="text" name="mpesa_number" placeholder="254712345678">
                </div>
            </div>

            <div id="wheel_area" style="display:none; background:#e3f2fd; padding:15px; border-radius:8px;">
                <div class="input-group">
                    <label>Quantity</label>
                    <input type="number" name="quantity" value="1" min="1">
                </div>
                <div class="input-group">
                    <label>Wheelchair Details (Make/Model/Size)</label>
                    <textarea name="wheelchair_details" rows="2"></textarea>
                </div>
                <div class="input-group">
                    <label>Condition</label>
                    <select name="wheelchair_condition">
                        <option value="new">Brand New</option>
                        <option value="used_good">Used - Good Condition</option>
                        <option value="used_needs_repair">Used - Needs Minor Repair</option>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                    <div class="input-group">
                        <label>County</label>
                        <input type="text" name="county" placeholder="Nairobi">
                    </div>
                    <div class="input-group">
                        <label>Constituency</label>
                        <input type="text" name="constituency" placeholder="Westlands">
                    </div>
                </div>
            </div>

            <div class="input-group" style="margin-top:15px;">
                <label>Additional Comments</label>
                <textarea name="comment" rows="2"></textarea>
            </div>

            <button type="submit" class="btn-submit">Submit Donation</button>
        </form>
    </div>
</div>

<script>
function toggleForm(val) {
    document.getElementById('funds_area').style.display = val === 'funds' ? 'block' : 'none';
    document.getElementById('wheel_area').style.display = val === 'wheelchair' ? 'block' : 'none';
}
// Initialize
toggleForm(document.getElementById('donation_type').value);
</script>
</body>
</html>