<?php
include 'includes/db.php';

// 1. Capture the response (Real or Simulated)
$callbackJSONData = file_get_contents('php://input');

// 2. Log it to the file (This is what you'll show the panel)
if (!empty($callbackJSONData)) {
    $logFile = "mpesa_responses.log";
    file_put_contents($logFile, $callbackJSONData . PHP_EOL, FILE_APPEND);
    
    // 3. Process the data
    $data = json_decode($callbackJSONData);
    $resultCode = $data->Body->stkCallback->ResultCode;
    $checkoutRequestID = $data->Body->stkCallback->CheckoutRequestID;

    if ($resultCode == 0) {
        $stmt = $conn->prepare("UPDATE donations SET status = 'approved' WHERE mpesa_receipt = ?");
        $stmt->bind_param("s", $checkoutRequestID);
        $stmt->execute();
    } else {
        $stmt = $conn->prepare("UPDATE donations SET status = 'failed' WHERE mpesa_receipt = ?");
        $stmt->bind_param("s", $checkoutRequestID);
        $stmt->execute();
    }
}
?>