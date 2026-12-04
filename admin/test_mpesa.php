<?php
// THIS IS FOR DEMO PURPOSES ONLY
$checkoutID = $_GET['id'] ?? 'ws_CO_000000000000'; // Get the ID from the URL

$simulatedResponse = '{
    "Body": {
        "stkCallback": {
            "MerchantRequestID": "12345",
            "CheckoutRequestID": "' . $checkoutID . '",
            "ResultCode": 0,
            "ResultDesc": "The service request is processed successfully."
        }
    }
}';

// Use CURL to send this "fake" data to your own callback.php
$ch = curl_init('http://localhost/mobilitybridge/callback.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $simulatedResponse);
curl_exec($ch);
curl_close($ch);

header("Location: donations.php?msg=simulated_success");
?>