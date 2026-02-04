<?php
require_once "config.php";
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_POST["user_id"];
    $training_id = $_POST["training_id"];

    // Check if the user is already enrolled
    $check_sql = "SELECT * FROM enrollment WHERE user_id = ? AND training_id = ?";
    $stmt = $conn->prepare($check_sql);
    $stmt->bind_param("ii", $user_id, $training_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "You are already enrolled in this course."]);
    } else {
        // Insert into the enrollment table
        $insert_sql = "INSERT INTO enrollment (user_id, training_id, enrollment_date) VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("ii", $user_id, $training_id);

        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Your details are saved. Wait for the course to start."]);
        } else {
            echo json_encode(["status" => "error", "message" => "Failed to save enrollment."]);
        }
    }
}
?>
