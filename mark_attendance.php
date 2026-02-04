<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$training_id = isset($_POST['training_id']) ? intval($_POST['training_id']) : 0;

if (!$training_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid training ID.']);
    exit();
}

$today = date('Y-m-d');

// Check if attendance already marked today
$check_query = "SELECT COUNT(*) AS attendance_count FROM attendance WHERE user_id = ? AND training_id = ? AND DATE(attendance_date) = ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param("iis", $user_id, $training_id, $today);
$check_stmt->execute();
$check_result = $check_stmt->get_result();
$attendance_count = $check_result->fetch_assoc()['attendance_count'];
$check_stmt->close();

if ($attendance_count > 0) {
    echo json_encode(['success' => false, 'message' => 'Attendance already marked for today.']);
    exit();
}

// Insert attendance record
$insert_query = "INSERT INTO attendance (user_id, training_id, attendance_date, status) VALUES (?, ?, ?, 'Present')";
$insert_stmt = $conn->prepare($insert_query);
$insert_stmt->bind_param("iis", $user_id, $training_id, $today);
if ($insert_stmt->execute()) {
    // Calculate attendance percentage
    $total_days_query = "SELECT DATEDIFF(End_Date, Start_Date) + 1 AS total_days FROM training_programs WHERE Training_ID = ?";
    $total_days_stmt = $conn->prepare($total_days_query);
    $total_days_stmt->bind_param("i", $training_id);
    $total_days_stmt->execute();
    $total_days_result = $total_days_stmt->get_result();
    $total_days = $total_days_result->fetch_assoc()['total_days'];
    $total_days_stmt->close();

    $attended_days_query = "SELECT COUNT(*) AS attended_days FROM attendance WHERE user_id = ? AND training_id = ? AND status = 'Present'";
    $attended_days_stmt = $conn->prepare($attended_days_query);
    $attended_days_stmt->bind_param("ii", $user_id, $training_id);
    $attended_days_stmt->execute();
    $attended_days_result = $attended_days_stmt->get_result();
    $attended_days = $attended_days_result->fetch_assoc()['attended_days'];
    $attended_days_stmt->close();

    $attendance_percentage = ($attended_days / $total_days) * 100;

    // Check if attendance is 100%
    if ($attendance_percentage == 100) {
        // Update course completion status
        $update_completion = "INSERT INTO course_completion (user_id, training_id, attendance_percentage, completion_status, certification_status, completion_date) 
                            VALUES (?, ?, ?, 'Completed', 'Eligible', CURDATE())
                            ON DUPLICATE KEY UPDATE 
                            attendance_percentage = VALUES(attendance_percentage),
                            completion_status = VALUES(completion_status),
                            certification_status = VALUES(certification_status),
                            completion_date = VALUES(completion_date)";
        $update_stmt = $conn->prepare($update_completion);
        $update_stmt->bind_param("iid", $user_id, $training_id, $attendance_percentage);
        $update_stmt->execute();
        $update_stmt->close();
    }

    // If attendance percentage meets threshold, insert skills
    if ($attendance_percentage >= 70) {
        $skills_query = "SELECT skills FROM training_programs WHERE Training_ID = ?";
        $skills_stmt = $conn->prepare($skills_query);
        $skills_stmt->bind_param("i", $training_id);
        $skills_stmt->execute();
        $skills_result = $skills_stmt->get_result();
        $skills = $skills_result->fetch_assoc()['skills'];
        $skills_stmt->close();

        if ($skills) {
            $skills_array = explode(',', $skills);
            foreach ($skills_array as $skill) {
                $skill = trim($skill);
                $insert_skill_query = "INSERT INTO training_skills (user_id, skill_name, training_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE skill_name = VALUES(skill_name), training_id = VALUES(training_id)";
                $insert_skill_stmt = $conn->prepare($insert_skill_query);
                $insert_skill_stmt->bind_param("isi", $user_id, $skill, $training_id);
                $insert_skill_stmt->execute();
                $insert_skill_stmt->close();
            }
        }
    }

    $response = ['success' => true, 'message' => 'Attendance marked successfully!'];
    if ($attendance_percentage == 100) {
        $response['certificate_eligible'] = true;
        $response['message'] .= ' Congratulations! You have achieved 100% attendance and are eligible for a certificate.';
    }
    echo json_encode($response);
} else {
    echo json_encode(['success' => false, 'message' => 'Error marking attendance.']);
}
$insert_stmt->close();

$conn->close();
?>
