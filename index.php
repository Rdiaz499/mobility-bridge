<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MobilityBridge | Restoring Dignity Through Mobility</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Specific Fix for visibility over the hero image */
        .hero-content h1 {
            color: #FFD700; /* Gold color for high visibility */
            text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.9); /* Strong shadow to pop against background */
            font-size: 4rem;
            margin-bottom: 20px;
        }
        
        .hero-content p {
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.8);
            font-weight: 500;
        }

        .mission-vision {
            display: flex;
            justify-content: space-around;
            padding: 50px 20px;
            background: #fff;
            text-align: center;
        }

        .mv-box {
            max-width: 400px;
            padding: 20px;
        }

        .mv-box h3 {
            color: #1e88e5;
            border-bottom: 2px solid #1e88e5;
            display: inline-block;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="hero">
    <div class="hero-overlay">
        <nav style="position: absolute; top: 20px; right: 30px;">
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="login.php" style="color:#fff; margin-right:20px; font-weight: bold;">Login</a>
                <a href="register.php" style="color:#fff; border: 2px solid #fff; padding: 8px 20px; border-radius: 5px; font-weight: bold;">Join Us</a>
            <?php else: ?>
                <a href="<?php echo $_SESSION['user_role']; ?>/dashboard.php" style="color:#fff; margin-right:20px; font-weight: bold;">My Dashboard</a>
                <a href="logout.php" style="color:#fff; font-weight: bold;">Logout</a>
            <?php endif; ?>
        </nav>

        <div class="hero-content">
            <h1>MobilityBridge</h1>
            <p style="font-size: 1.5rem; max-width: 700px; margin: 0 auto 40px auto;">
                Empowering lives and restoring independence by bridging the gap between donors and those in need of mobility.
            </p>

            <div class="cta-buttons">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="register.php" style="background: #1e88e5; color: white; padding: 18px 35px; text-decoration: none; border-radius: 5px; font-weight: bold; margin-right: 15px; display: inline-block;">I Want to Donate</a>
                    <a href="register.php" style="background: #fff; color: #1e88e5; padding: 18px 35px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;">I Need a Wheelchair</a>
                <?php else: ?>
                    <a href="<?php echo ($_SESSION['user_role'] == 'donor') ? 'donate.php' : 'recipient/dashboard.php'; ?>" 
                       style="background: #43a047; color: white; padding: 18px 35px; text-decoration: none; border-radius: 5px; font-weight: bold; display: inline-block;">
                       Continue to Your Portal
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="mission-vision">
    <div class="mv-box">
        <h3>Our Mission</h3>
        <p>To facilitate the distribution of wheelchairs and mobility aids to underserved communities through a transparent, efficient, and compassionate digital platform.</p>
    </div>
    <div class="mv-box">
        <h3>Our Vision</h3>
        <p>A world where physical mobility is never a barrier to dignity, education, or economic opportunity for any individual.</p>
    </div>
</div>

</body>
</html>