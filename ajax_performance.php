<?php
include 'config.php';
session_start();

$employee_id = $_SESSION['user_id'];
$result = $conn->query("SELECT Month, Score FROM performance WHERE Employee_ID = '$employee_id' ORDER BY Month ASC");

$data = ['labels' => [], 'scores' => []];

while ($row = $result->fetch_assoc()) {
    $data['labels'][] = $row['Month'];
    $data['scores'][] = $row['Score'];
}

echo json_encode($data);
?>
