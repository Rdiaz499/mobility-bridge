<?php
$servername = "localhost";
$username = "root";   // default for XAMPP
$password = "";       // leave empty unless you set one
$dbname = "mobilitybridge";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
} else {
    //echo "Database connected successfully!";
}
?>