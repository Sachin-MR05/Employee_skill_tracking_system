<?php
include 'config.php';
session_start();

$employee_id = $_SESSION['user_id'];
$result = $conn->query("SELECT Message FROM notifications WHERE user_id = '$employee_id' ORDER BY created_at DESC LIMIT 5");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<li>" . htmlspecialchars($row['Message']) . "</li>";
    }
} else {
    echo "<li>No new notifications</li>";
}
?>
