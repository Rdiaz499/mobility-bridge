<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'recipient') {
    header("Location: ../login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wheelchair Application - MobilityBridge</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f4f7f6; font-family: 'Segoe UI', sans-serif; }
        .form-container { max-width: 700px; margin: 40px auto; padding: 20px; }
        .card { background: white; padding: 35px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
        
        .form-header { text-align: center; margin-bottom: 30px; }
        .form-header h2 { color: #1e88e5; margin: 0; }
        .form-header p { color: #666; font-size: 0.95rem; }

        .section-title { 
            background: #e3f2fd; color: #1565c0; padding: 10px 15px; 
            border-radius: 6px; font-size: 0.9rem; font-weight: bold; 
            margin: 25px 0 15px 0; text-transform: uppercase; letter-spacing: 1px;
        }

        .input-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .input-group { margin-bottom: 15px; }
        .input-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; font-size: 0.9rem; }
        
        input[type="text"], 
        input[type="number"], 
        select, 
        textarea { 
            width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 8px; 
            font-size: 1rem; transition: border-color 0.3s; box-sizing: border-box;
        }
        
        input:focus, select:focus, textarea:focus { border-color: #1e88e5; outline: none; background: #fafafa; }
        
        textarea { resize: vertical; min-height: 100px; }

        .submit-btn { 
            width: 100%; background: #1e88e5; color: white; padding: 15px; 
            border: none; border-radius: 8px; font-size: 1.1rem; font-weight: bold; 
            cursor: pointer; transition: background 0.3s; margin-top: 20px;
        }
        .submit-btn:hover { background: #1565c0; box-shadow: 0 4px 12px rgba(30, 136, 229, 0.3); }
        
        .back-link { display: block; text-align: center; margin-top: 20px; color: #666; text-decoration: none; font-size: 0.9rem; }
        .back-link:hover { color: #1e88e5; }

        @media (max-width: 600px) { .input-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="form-container">
    <div class="card">
        <div class="form-header">
            <h2>Wheelchair Application</h2>
            <p>Please provide accurate details to help us match you with the right equipment.</p>
        </div>

        <form action="request_process.php" method="POST">
            
            <div class="section-title">Personal Details</div>
            
            <div class="input-group">
                <label>Full Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" required placeholder="Enter full name">
            </div>

            <div class="input-grid">
                <div class="input-group">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="">-- Select --</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="input-group">
                    <label>Age</label>
                    <input type="number" name="age" min="1" max="120" required placeholder="Years">
                </div>
            </div>

            <div class="input-grid">
                <div class="input-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" required placeholder="07XXXXXXXX">
                </div>
                <div class="input-group">
                    <label>County / Region</label>
                    <input type="text" name="location" required placeholder="e.g. Nairobi">
                </div>
            </div>

            <div class="section-title">Medical Assessment</div>

            <div class="input-group">
                <label>Medical/Physical Condition</label>
                <textarea name="condition" required placeholder="Briefly describe the physical condition or disability..."></textarea>
            </div>

            <div class="input-group">
                <label>Environment Notes (Optional)</label>
                <textarea name="notes" placeholder="e.g. Terrain is hilly, or need a foldable chair for transport..."></textarea>
            </div>

            <button type="submit" class="submit-btn">Submit Wheelchair Request</button>
        </form>

        <a href="dashboard.php" class="back-link">⬅ Cancel and return to Dashboard</a>
    </div>
</div>

</body>
</html>