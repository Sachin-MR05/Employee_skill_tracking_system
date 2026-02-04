<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and redirect if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get current page for active menu highlight
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
    <link rel="stylesheet" href="e_css.php">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script src="e_scripts.js"></script>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h2>Employee Panel</h2>
    </div>
    <ul class="sidebar-menu">
        <li class="<?php echo ($current_page == 'employee_dashboard.php') ? 'active' : ''; ?>">
            <a href="employee_dashboard.php">
                <i class="fas fa-home"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="<?php echo ($current_page == 'employee_profile.php') ? 'active' : ''; ?>">
            <a href="employee_profile.php">
                <i class="fas fa-user"></i>
                <span>My Profile</span>
            </a>
        </li>
        <li class="<?php echo ($current_page == 'e_training_programs.php') ? 'active' : ''; ?>">
            <a href="e_training_programs.php">
                <i class="fas fa-chalkboard-teacher"></i>
                <span>Training Programs</span>
            </a>
        </li>
        <li class="<?php echo ($current_page == 'e_my_training_programs.php') ? 'active' : ''; ?>">
            <a href="e_my_training_programs.php">
                <i class="fas fa-tasks"></i>
                <span>My Trainings</span>
            </a>
        </li>
        <li class="<?php echo ($current_page == 'employee_skills.php') ? 'active' : ''; ?>">
            <a href="employee_skills.php">
                <i class="fas fa-certificate"></i>
                <span>Skills Obtained</span>
            </a>
        </li>
        <li>
            <a href="logout.php" class="logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</div>

<!-- Mobile sidebar toggle button -->
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>