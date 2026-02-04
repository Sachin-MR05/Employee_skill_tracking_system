<?php
$host = "localhost"; // Change if needed
$username = "root"; // Default for XAMPP/WAMP
$password = ""; // Default for XAMPP/WAMP (empty password)
$database = "employee_skill_tracking"; // Ensure this is the correct database name

$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: Uncomment to confirm connection

?>
