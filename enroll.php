<?php
require_once "config.php";
session_start();
$employee_id = $_SESSION['user_id']; 
$training_id = $_POST['training_id'];

// Get course details
$query = "SELECT Start_Date, End_Date FROM training_programs WHERE Training_ID = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $training_id);
$stmt->execute();
$result = $stmt->get_result();
$training = $result->fetch_assoc();
$start_date = $training['Start_Date'];
$end_date = $training['End_Date'];

$current_date = date('Y-m-d');

// Check if course started within 2 days
$allowed_enrollment_date = date('Y-m-d', strtotime($start_date . ' +2 days'));

if ($current_date > $end_date) {
    echo json_encode(["status" => "error", "message" => "This course has already been completed."]);
} elseif ($current_date > $allowed_enrollment_date) {
    echo json_encode(["status" => "error", "message" => "Enrollment is closed for this course."]);
} else {
    // Save Enrollment
    $insert_query = "INSERT INTO enrollments (employee_id, training_id) VALUES (?, ?)";
    $stmt = $conn->prepare($insert_query);
    $stmt->bind_param("ii", $employee_id, $training_id);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Enrolled successfully!"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Enrollment failed."]);
    }
}
?>
