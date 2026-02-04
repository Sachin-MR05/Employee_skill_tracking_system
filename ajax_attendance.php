<?php
include 'config.php';
session_start();

$employee_id = $_SESSION['user_id'];
$result = $conn->query("SELECT Status FROM attendance WHERE Employee_ID = '$employee_id' ORDER BY Date DESC LIMIT 1");

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<strong>" . htmlspecialchars($row['Status']) . "</strong>";
} else {
    echo "No attendance record found.";
}
?>
