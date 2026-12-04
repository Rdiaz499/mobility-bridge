<?php
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

// --- FUNCTION 1: ACCOUNT VERIFICATION ---
function sendValidationEmail($userEmail, $userName, $v_code) {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'reubenmwaura384@gmail.com'; 
        $mail->Password   = 'kamo ikxq higm llys'; 
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->SMTPOptions = array(
            'ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true)
        );

        $mail->setFrom('no-reply@mobilitybridge.org', 'MobilityBridge Validation');
        $mail->addAddress($userEmail, $userName);
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your MobilityBridge Account';
        
        $verify_link = "http://localhost/mobilitybridge/verify.php?code=$v_code";
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; line-height: 1.6;'>
                <h2 style='color: #1e88e5;'>Welcome to MobilityBridge!</h2>
                <p>Hello <strong>$userName</strong>,</p>
                <p>Please click the button below to verify your account:</p>
                <p style='text-align: center;'>
                    <a href='$verify_link' style='background-color: #28a745; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block;'>Verify My Account</a>
                </p>
                <p>Or copy this link: $verify_link</p>
            </div>";

        return $mail->send();
    } catch (Exception $e) { // This will print the error to the screen during testing
    error_log("Mailer Error: " . $mail->ErrorInfo); return false; }
}

// --- FUNCTION 2: GENERAL STATUS NOTIFICATIONS ---
// This is the one needed for Donation and Request updates!
function sendStatusNotification($userEmail, $userName, $subject, $statusMessage) {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'reubenmwaura384@gmail.com'; 
        $mail->Password   = 'kamo ikxq higm llys'; 
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->SMTPOptions = array(
            'ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true)
        );

        $mail->setFrom('no-reply@mobilitybridge.org', 'MobilityBridge Updates');
        $mail->addAddress($userEmail, $userName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        
        $mail->Body = "
            <div style='font-family: Arial, sans-serif; border: 1px solid #ddd; padding: 20px; border-radius: 8px;'>
                <h2 style='color: #1e88e5;'>MobilityBridge Update</h2>
                <p>Hello <strong>$userName</strong>,</p>
                <p>$statusMessage</p>
                <hr style='border:none; border-top:1px solid #eee;'>
                <p>Log in to your dashboard for more details.</p>
                <a href='http://localhost/mobilitybridge/login.php' style='display:inline-block; background:#1e88e5; color:white; padding:10px 20px; text-decoration:none; border-radius:5px;'>View Dashboard</a>
            </div>";

        return $mail->send();
    } catch (Exception $e) { return false; }
}
?>