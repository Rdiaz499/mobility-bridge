<?php
session_start();
include("../includes/db.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

// --- ANALYTICS QUERIES ---
// Recipient Data
$genderData = $conn->query("SELECT gender, COUNT(*) AS total FROM requests GROUP BY gender");
$ageData = $conn->query("SELECT CASE 
    WHEN age < 18 THEN 'Under 18' 
    WHEN age BETWEEN 18 AND 35 THEN '18-35' 
    WHEN age BETWEEN 36 AND 60 THEN '36-60' 
    ELSE '60+' END AS age_group, COUNT(*) AS total FROM requests GROUP BY age_group");
$regionData = $conn->query("SELECT region, COUNT(*) AS total FROM requests GROUP BY region");

// Donation Data
$donationTypeData = $conn->query("SELECT donation_type, COUNT(*) AS total FROM donations GROUP BY donation_type");

// Calculation for Fulfillment Rate
$totalReq = $conn->query("SELECT COUNT(*) as t FROM requests")->fetch_assoc()['t'];
$doneReq = $conn->query("SELECT COUNT(*) as t FROM requests WHERE status='fulfilled'")->fetch_assoc()['t'];
$rate = ($totalReq > 0) ? round(($doneReq / $totalReq) * 100, 1) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Analytics & Reports - MobilityBridge</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .report-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .chart-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 25px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border: 1px solid #eee; }
        .chart-container { position: relative; height: 300px; width: 100%; }
        
        .export-group { display: flex; gap: 10px; }
        .btn-export { padding: 10px 20px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 0.85rem; color: white; transition: 0.3s; }
        .btn-blue { background: #1e88e5; }
        .btn-green { background: #2e7d32; }
        .btn-export:hover { opacity: 0.9; transform: translateY(-2px); }
        
        .impact-metric { background: white; padding: 20px; border-radius: 10px; border-left: 5px solid #1e88e5; display: inline-block; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<div class="container">
    <nav style="margin-bottom: 20px;"><a href="dashboard.php" style="text-decoration:none; color:#666;">← Back to Dashboard</a></nav>
    
    <div class="report-header">
        <div>
            <h1 style="margin:0;">📊 Data Analytics</h1>
            <p style="color:#666;">Performance oversight and inventory distribution.</p>
        </div>
        <div class="export-group">
            <a href="export_report.php?source=requests" class="btn-export btn-blue">📥 Export Recipient CSV</a>
            <a href="export_report.php?source=donations" class="btn-export btn-green">📥 Export Donation CSV</a>
        </div>
    </div>

    <div class="impact-metric">
        <strong>Current Fulfillment Success Rate: <?php echo $rate; ?>%</strong>
    </div>

    <div class="chart-grid">
        <div class="card"><h3>Gender Distribution</h3><div class="chart-container"><canvas id="genderChart"></canvas></div></div>
        <div class="card"><h3>Age Groups</h3><div class="chart-container"><canvas id="ageChart"></canvas></div></div>
        <div class="card"><h3>Demand by Region</h3><div class="chart-container"><canvas id="regionChart"></canvas></div></div>
        <div class="card"><h3>Donation Mix</h3><div class="chart-container"><canvas id="donationTypeChart"></canvas></div></div>
    </div>
</div>

<script>
const chartOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } };

// Gender Chart
new Chart(document.getElementById('genderChart'), {
    type: 'pie',
    data: {
        labels: [<?php while($row=$genderData->fetch_assoc()){ echo "'".ucfirst($row['gender'])."',"; } ?>],
        datasets: [{
            data: [<?php mysqli_data_seek($genderData,0); while($row=$genderData->fetch_assoc()){ echo "{$row['total']},"; } ?>],
            backgroundColor: ['#1e88e5', '#d81b60', '#ffb300']
        }]
    },
    options: chartOptions
});

// Age Chart
new Chart(document.getElementById('ageChart'), {
    type: 'bar',
    data: {
        labels: [<?php while($row=$ageData->fetch_assoc()){ echo "'{$row['age_group']}',"; } ?>],
        datasets: [{ label: 'Recipients', data: [<?php mysqli_data_seek($ageData,0); while($row=$ageData->fetch_assoc()){ echo "{$row['total']},"; } ?>], backgroundColor: '#43a047' }]
    },
    options: chartOptions
});

// Region Chart
new Chart(document.getElementById('regionChart'), {
    type: 'bar',
    data: {
        labels: [<?php while($row=$regionData->fetch_assoc()){ echo "'{$row['region']}',"; } ?>],
        datasets: [{ label: 'Requests', data: [<?php mysqli_data_seek($regionData,0); while($row=$regionData->fetch_assoc()){ echo "{$row['total']},"; } ?>], backgroundColor: '#fb8c00' }]
    },
    options: chartOptions
});

// Donation Mix
new Chart(document.getElementById('donationTypeChart'), {
    type: 'doughnut',
    data: {
        labels: [<?php while($row=$donationTypeData->fetch_assoc()){ echo "'".ucfirst($row['donation_type'])."',"; } ?>],
        datasets: [{
            data: [<?php mysqli_data_seek($donationTypeData,0); while($row=$donationTypeData->fetch_assoc()){ echo "{$row['total']},"; } ?>],
            backgroundColor: ['#1e88e5', '#43a047']
        }]
    },
    options: chartOptions
});
</script>
</body>
</html>