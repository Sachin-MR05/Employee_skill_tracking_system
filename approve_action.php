<?php
session_start();
include 'config.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    echo "Access Denied!";
    exit();
}

// Get the user ID from the URL
if (isset($_GET['id'])) {
    $user_id = $_GET['id'];

    // Update user status to 'approved'
    $stmt = $conn->prepare("UPDATE users SET Status = 'approved' WHERE User_ID = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        echo "<script>alert('User approved successfully!'); window.location='approve_users.php';</script>";
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
} else {
    echo "Invalid Request!";
}
?>
