<?php
session_start();
include 'config.php';

$employee_id = $_SESSION['user_id'];
$result = $conn->query("SELECT id, status FROM tasks WHERE assigned_to = $employee_id");

$tasks = [];
while ($row = $result->fetch_assoc()) {
    $tasks[$row['id']] = $row['status'];
}

echo json_encode($tasks);
?>
