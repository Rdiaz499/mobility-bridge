<?php
include 'includes/db.php';
include 'includes/email_functions.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. Collect and Sanitize all data
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']); 
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $role     = $_POST['role'];
    $gender   = $_POST['gender'];
    $age      = intval($_POST['age']);

    // 2. Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($role) || empty($gender) || empty($age)) {
        $message = "<div class='alert error'>All fields are required.</div>";
    } elseif ($password !== $confirm) {
        $message = "<div class='alert error'>Passwords do not match.</div>";
    } else {
        // 3. Prepare Database Values
        $v_code = bin2hex(random_bytes(16)); 
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // 4. The Query
        $sql = "INSERT INTO users (name, email, phone, password, role, gender, age, verification_code, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die("Database Error: " . $conn->error); 
        }

        $stmt->bind_param("ssssssis", $name, $email, $phone, $hashedPassword, $role, $gender, $age, $v_code);

        if ($stmt->execute()) {
            // 5. SEND REAL VALIDATION EMAIL
            // Using the PHPMailer logic we set up in email_functions.php
            $emailSent = sendValidationEmail($email, $name, $v_code);
            
            // 6. SHOW PROFESSIONAL SUCCESS MESSAGE
            if ($emailSent) {
                $message = "
                <div class='alert success'>
                    <strong>Registration Successful!</strong><br>
                    A verification link has been sent to <b>$email</b>. <br>
                    Please check your inbox to activate your account.
                </div>";
            } else {
                // Fallback if SMTP fails (e.g., no internet)
                $message = "
                <div class='alert warning'>
                    Registration successful, but we couldn't send the email. <br>
                    Please contact support or try again later.
                </div>";
            }
        } else {
            $message = "<div class='alert error'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - MobilityBridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .container { max-width: 500px; margin: 50px auto; padding: 30px; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #1e88e5; text-align: center; margin-bottom: 20px; }
        label { font-weight: 600; font-size: 0.9rem; color: #444; }
        input, select { width: 100%; padding: 10px; margin: 8px 0 20px 0; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; }
        .btn-reg { width: 100%; padding: 12px; background: #28a745; color: white; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 1rem; }
        .btn-reg:hover { background: #218838; }
        
        /* Alert Styles */
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-size: 0.95rem; line-height: 1.5; }
        .success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .warning { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Create Account</h2>
        
        <?php echo $message; ?>

        <form method="post" action="">
            <label>Full Name</label>
            <input type="text" name="name" required placeholder="Enter your full name">

            <label>Email Address</label>
            <input type="email" name="email" required placeholder="name@example.com">

            <label>Phone Number (M-Pesa)</label>
            <input type="text" name="phone" placeholder="2547XXXXXXXX" required>

            <div style="display: flex; gap: 15px;">
                <div style="flex: 1;">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <div style="flex: 1;">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
            </div>

            <div style="display: flex; gap: 15px;">
                <div style="flex: 1;">
                    <label>Role</label>
                    <select name="role" required>
                        <option value="">-- Select --</option>
                        <option value="donor">Donor</option>
                        <option value="recipient">Recipient</option>
                    </select>
                </div>
                <div style="flex: 1;">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="">-- Select --</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>

            <label>Age</label>
            <input type="number" name="age" min="1" max="120" required>

            <button type="submit" class="btn-reg">Register Account</button>
        </form>
        
        <p style="text-align:center; margin-top: 20px; font-size: 0.9rem;">
            Already have an account? <a href="login.php" style="color: #1e88e5;">Login here</a>
        </p>
    </div>
</body>
</html>