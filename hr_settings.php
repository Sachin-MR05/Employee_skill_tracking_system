<?php
session_start();
include 'config.php';
include 'hr_sidebar.php'; // Include the HR sidebar

// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    die("Access denied. Please log in.");
}

$hr_id = $_SESSION['user_id'];

// Fetch HR details
$result = $conn->query("SELECT * FROM users WHERE User_ID = $hr_id");

// ✅ Fix: Check if HR data exists
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    $user = ['Email' => '', 'Password' => '']; // Default values to prevent errors
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email']; // FIXED: Correct input name
    $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_BCRYPT) : $user['Password'];
    
    $conn->query("UPDATE users SET Email='$email', Password='$password' WHERE User_ID=$hr_id");
    echo "<script>alert('Settings updated successfully!'); window.location.href='hr_settings.php';</script>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>HR Settings</title>
    <link rel="stylesheet" href="hr_style.css">
</head>
<body>
    <div class="main-content">
        <h2>HR Settings</h2>

        <!-- ✅ Fix: Check if $user['Email'] exists before displaying -->
        <form method="post">
            <label>Email:</label>
            <input type="email" name="email" value="<?= isset($user['Email']) ? htmlspecialchars($user['Email']) : '' ?>" required>
            
            <label>New Password (optional):</label>
            <input type="password" name="password" placeholder="Enter new password">
            
            <button type="submit">Save Changes</button>
        </form>
    </div>
    <script>
        function toggleSidebar() {
            document.querySelector(".sidebar").classList.toggle("collapsed");
            document.querySelector(".main-content").classList.toggle("expanded");
        }
    </script>
</body>
</html>
