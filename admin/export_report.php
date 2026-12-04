<?php
session_start();
include '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    exit("Unauthorized Access");
}

$source = $_GET['source'] ?? 'requests';
$filename = $source . "_report_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');

if ($source === 'donations') {
    // DONATION LOGIC: Includes Fund details and Wheelchair inventory
    fputcsv($output, ['Donation ID', 'Donor Name', 'Type', 'Value/Details', 'Location', 'Status', 'Date Submitted']);
    
    $query = "SELECT d.*, u.name as donor_name 
              FROM donations d 
              LEFT JOIN users u ON d.user_id = u.id 
              ORDER BY d.date DESC";
    $result = $conn->query($query);
    
    while ($row = $result->fetch_assoc()) {
        $detail = ($row['donation_type'] == 'funds') 
                  ? "KES " . number_format($row['amount']) 
                  : $row['wheelchair_details'];
        
        fputcsv($output, [
            "#" . $row['id'],
            $row['donor_name'] ?? 'Guest',
            strtoupper($row['donation_type']),
            $detail,
            $row['county'],
            ucfirst($row['status']),
            $row['date']
        ]);
    }
} else {
    // REQUEST LOGIC: Uses Request ID and Medical Conditions
    fputcsv($output, ['Request ID', 'Full Name', 'Gender', 'Age', 'Phone', 'Region', 'Condition', 'Status', 'Date Submitted']);
    
    $query = "SELECT * FROM requests ORDER BY date DESC";
    $result = $conn->query($query);
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['id'], // Using ID as requested for professionalism
            $row['full_name'],
            ucfirst($row['gender']),
            $row['age'],
            $row['phone'],
            $row['region'],
            $row['medical_condition'],
            ucfirst($row['status']),
            $row['date']
        ]);
    }
}

fclose($output);
exit;