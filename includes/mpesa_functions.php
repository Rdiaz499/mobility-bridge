<?php
include 'mpesa_config.php';

function getAccessToken() {
    $credentials = base64_encode(CONSUMER_KEY . ':' . CONSUMER_SECRET);
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, TOKEN_URL);
    curl_setopt($curl, CURLOPT_HTTPHEADER, array('Authorization: Basic ' . $credentials));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_HEADER, false);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
    
    $result = curl_exec($curl);
    $result = json_decode($result);
    
    // Return the token and close the function properly
    return $result->access_token;
} // <--- This brace was missing or in the wrong place!

function formatPhoneNumber($phone) {
    $phone = str_replace(['+', ' ', '-'], '', $phone); // Clean up
    
    if (strlen($phone) == 10 && substr($phone, 0, 1) == "0") {
        return "254" . substr($phone, 1);
    } elseif (strlen($phone) == 9 && substr($phone, 0, 1) == "7") {
        return "254" . $phone;
    } elseif (strlen($phone) == 12 && substr($phone, 0, 3) == "254") {
        return $phone;
    }
    
    return $phone; // Fallback
}
?>