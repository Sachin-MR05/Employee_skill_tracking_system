<?php
include 'config.php';

$certificate_id = isset($_GET['cert_id']) ? trim($_GET['cert_id']) : '';
$verification_result = null;

if (!empty($certificate_id)) {
    // Verify certificate
    $query = "SELECT c.*, e.Name as employee_name, tp.Program_Name, tp.Start_Date, tp.End_Date, tp.skills
              FROM certificates c
              JOIN users u ON c.user_id = u.User_ID
              JOIN employees e ON e.User_ID = u.User_ID
              JOIN training_programs tp ON c.training_id = tp.Training_ID
              WHERE c.certificate_id = ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $certificate_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $verification_result = $result->fetch_assoc();
        
        // Log verification attempt
        $log_query = "INSERT INTO certificate_verifications (certificate_id, verified_by_ip, status) VALUES (?, ?, 'valid')";
        $log_stmt = $conn->prepare($log_query);
        $ip = $_SERVER['REMOTE_ADDR'];
        $log_stmt->bind_param("ss", $certificate_id, $ip);
        $log_stmt->execute();
    } else {
        // Log invalid verification attempt
        $log_query = "INSERT INTO certificate_verifications (certificate_id, verified_by_ip, status) VALUES (?, ?, 'invalid')";
        $log_stmt = $conn->prepare($log_query);
        $ip = $_SERVER['REMOTE_ADDR'];
        $log_stmt->bind_param("ss", $certificate_id, $ip);
        $log_stmt->execute();
    }