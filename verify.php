<?php
include 'includes/db.php';

if (isset($_GET['code'])) {
    $code = trim($_GET['code']); 

    // 1. First, check if this code exists at all
    $stmt = $conn->prepare("SELECT id, is_verified FROM users WHERE verification_code = ?");
    $stmt->bind_param("s", $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if ($user['is_verified'] == 1) {
            // Case A: User is already verified
            echo "<div style='text-align:center; margin-top:50px; font-family:Arial, sans-serif;'>
                    <h2 style='color: #1e88e5;'>Account Already Active</h2>
                    <p>You have already verified your email. You can proceed to the login page.</p>
                    <a href='login.php' style='display:inline-block; margin-top:15px; padding:10px 20px; background:#1e88e5; color:white; text-decoration:none; border-radius:5px;'>Login to Dashboard</a>
                  </div>";
        } else {
            // Case B: User exists but is NOT verified yet -> Perform Update
            $update = $conn->prepare("UPDATE users SET is_verified = 1 WHERE verification_code = ?");
            $update->bind_param("s", $code);
            
            if ($update->execute()) {
                echo "<div style='text-align:center; margin-top:50px; font-family:Arial, sans-serif;'>
                        <h2 style='color: #28a745;'>✅ Verification Successful!</h2>
                        <p>Thank you! Your account is now active. You can now contribute or request support.</p>
                        <a href='login.php' style='display:inline-block; margin-top:15px; padding:10px 20px; background:#28a745; color:white; text-decoration:none; border-radius:5px;'>Go to Login</a>
                      </div>";
            } else {
                echo "Database Error: " . $conn->error;
            }
            $update->close();
        }
    } else {
        // Case C: No user found with that code
        echo "<div style='text-align:center; margin-top:50px; font-family:Arial, sans-serif;'>
                <h2 style='color: #d32f2f;'>❌ Invalid Verification Link</h2>
                <p>The code provided does not match our records. Please ensure you clicked the latest link sent to your email.</p>
                <a href='register.php' style='color:#1e88e5;'>Back to Registration</a>
              </div>";
    }
    $stmt->close();
} else {
    echo "Access Denied: No verification code provided.";
}
?>