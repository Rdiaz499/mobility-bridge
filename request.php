<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'recipient') {
    header("Location: login.php");
    exit;
}

include("includes/db.php");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $full_name = $_POST['full_name'];
    $gender = $_POST['gender'];
    $age = $_POST['age'];
    $region = $_POST['region'];
    $medical_need = $_POST['medical_need'];

    $stmt = $conn->prepare("INSERT INTO requests (user_id, full_name, gender, age, region, medical_need) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississ", $user_id, $full_name, $gender, $age, $region, $medical_need);

    if ($stmt->execute()) {
        $success = "Request submitted successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Wheelchair Request - MobilityBridge</title>
</head>
<body>
    <h2>Submit Wheelchair Request</h2>

    <?php if (!empty($success)) echo "<p style='color:green;'>$success</p>"; ?>
    <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>

    <form method="post" action="">
        <label>Full Name:</label><br>
        <input type="text" name="full_name" required><br><br>

        <label>Gender:</label><br>
        <select name="gender" required>
            <option value="">--Select--</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
        </select><br><br>

        <label>Age:</label><br>
        <input type="number" name="age" required><br><br>

        <label>Region:</label><br>
        <input type="text" name="region" required><br><br>

        <label>Medical Need (describe condition):</label><br>
        <textarea name="medical_need" rows="4" cols="40"></textarea><br><br>

        <button type="submit">Submit Request</button>
    </form>
</body>
</html>
