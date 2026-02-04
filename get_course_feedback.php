<?php
session_start();
require_once 'config.php';

// Ensure only HR can access this
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'HR') {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied']);
    exit();
}

if (!isset($_GET['training_id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Training ID is required']);
    exit();
}

$training_id = $_GET['training_id'];

// Fetch detailed feedback for the course
$query = "SELECT 
    tf.rating,
    tf.comment,
    tf.feedback_date,
    e.Name as employee_name
FROM training_feedback tf
JOIN employees e ON tf.user_id = e.User_ID
WHERE tf.training_id = ?
ORDER BY tf.feedback_date DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $training_id);
$stmt->execute();
$result = $stmt->get_result();

$feedback = [];
while ($row = $result->fetch_assoc()) {
    $feedback[] = [
        'rating' => (int)$row['rating'],
        'comment' => htmlspecialchars($row['comment']),
        'feedback_date' => $row['feedback_date'],
        'employee_name' => htmlspecialchars($row['employee_name'])
    ];
}

header('Content-Type: application/json');
echo json_encode($feedback);
?> 