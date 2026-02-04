<?php
require_once "config.php";
session_start();

$user_id = $_SESSION['user_id']; 
$training_id = $_POST['training_id'];

// Get current date
$current_date = date('Y-m-d');

// Fetch training start date
$sql = "SELECT Start_Date, End_Date FROM training_programs WHERE Training_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $training_id);
$stmt->execute();
$result = $stmt->get_result();
$training = $result->fetch_assoc();

$start_date = $training['Start_Date'];
$end_date = $training['End_Date'];

// Calculate the difference in days from the start date
$days_since_start = (strtotime($current_date) - strtotime($start_date)) / (60 * 60 * 24);

if ($current_date > $end_date) {
    echo "This training program is already completed.";
} elseif ($days_since_start > 2) {
    echo "Enrollment for this training program has finished.";
} else {
    // Insert enrollment record
    $insert = "INSERT INTO enrollments (user_id, training_id, enrollment_date) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($insert);
    $stmt->bind_param("iis", $user_id, $training_id, $current_date);
    if ($stmt->execute()) {
        echo "Successfully enrolled!";
    } else {
        echo "Enrollment failed. Try again.";
    }
}
?>
