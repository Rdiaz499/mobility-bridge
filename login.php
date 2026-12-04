<?php
session_start();
include 'includes/db.php'; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === "" || $password === "") {
        $message = "Please enter both email and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, role, is_verified FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_assoc();

            if (password_verify($password, $row['password'])) {
                
                /**
                 * BYPASS LOGIC (Feedback Item #1 Fix)
                 * We allow the login if:
                 * 1. The account is verified (is_verified == 1)
                 * OR
                 * 2. The user is an ADMIN (Admins are trusted by default)
                 */
                if ($row['is_verified'] == 0 && $row['role'] !== 'admin') {
                    $message = "Your account is not verified yet. Please check your email for the verification link.";
                } else {
                    // Login successful
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['user_name'] = $row['name'];
                    $_SESSION['user_role'] = $row['role'];

                    // Redirect logic
                    $base_path = "/mobilitybridge/";
                    if ($row['role'] === 'admin') {
                        header("Location: " . $base_path . "admin/dashboard.php");
                    } elseif ($row['role'] === 'donor') {
                        header("Location: " . $base_path . "donor/dashboard.php");
                    } else {
                        header("Location: " . $base_path . "recipient/dashboard.php");
                    }
                    exit;
                }

            } else {
                $message = "Invalid email or password.";
            }
        } else {
            $message = "Invalid email or password.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Login - MobilityBridge</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .error-box {
            background-color: #ffebee;
            color: #c62828;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #ef9a9a;
            margin-bottom: 15px;
            text-align: center;
        }
        .container { max-width: 400px; margin: 50px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        input { width: 100%; padding: 8px; box-sizing: border-box; }
    </style>
</head>
<body>
    <div class="container">
    <h2 style="text-align: center; color: #1e88e5;">Login</h2>

    <?php if ($message): ?>
        <div class="error-box"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="post" action="">
        <label for="email">Email:</label><br>
        <input id="email" type="email" name="email" required><br><br>

        <label for="password">Password:</label><br>
        <input id="password" type="password" name="password" required><br><br>

        <button type="submit" style="width: 100%; padding: 12px; background-color: #1e88e5; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">
            Login
        </button>
    </form>

    <p style="text-align: center; margin-top: 20px;">
        Don't have an account? <a href="register.php">Register here</a>.
    </p>
    </div>
</body>
</html>