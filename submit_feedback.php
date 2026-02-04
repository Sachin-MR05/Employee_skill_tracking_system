<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $training_id = $_POST['training_id'];
    $rating = $_POST['rating'];
    $comment = trim($_POST['comment']);
    
    // Validate input
    if (empty($rating) || empty($comment)) {
        $_SESSION['error'] = "Please provide both rating and feedback comment";
        header('Location: e_my_training_programs.php');
        exit();
    }
    
    if ($rating < 1 || $rating > 5) {
        $_SESSION['error'] = "Invalid rating value";
        header('Location: e_my_training_programs.php');
        exit();
    }
    
    // Check if user has already submitted feedback for this training
    $check_query = "SELECT feedback_id FROM training_feedback WHERE user_id = ? AND training_id = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("ii", $user_id, $training_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update existing feedback
        $feedback = $result->fetch_assoc();
        $update_query = "UPDATE training_feedback SET rating = ?, comment = ?, feedback_date = CURRENT_TIMESTAMP WHERE feedback_id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("isi", $rating, $comment, $feedback['feedback_id']);
        
        if ($update_stmt->execute()) {
            $_SESSION['success'] = "Feedback updated successfully";
        } else {
            $_SESSION['error'] = "Error updating feedback: " . $conn->error;
        }
        $update_stmt->close();
    } else {
        // Insert new feedback
        $insert_query = "INSERT INTO training_feedback (user_id, training_id, rating, comment) VALUES (?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("iiis", $user_id, $training_id, $rating, $comment);
        
        if ($insert_stmt->execute()) {
            $_SESSION['success'] = "Feedback submitted successfully";
        } else {
            $_SESSION['error'] = "Error submitting feedback: " . $conn->error;
        }
        $insert_stmt->close();
    }
    
    $check_stmt->close();
    header('Location: e_my_training_programs.php');
    exit();
} else {
    header('Location: e_my_training_programs.php');
    exit();
}
?> 