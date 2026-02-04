<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and redirect if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if user role is HR
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'HR') {
    header("Location: unauthorized.php");
    exit();
}

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="sidebar-header">
        <h2>HR Panel</h2>
    </div>
    <ul class="sidebar-menu">
        <li class="<?php echo ($current_page == 'hr_dashboard.php') ? 'active' : ''; ?>">
            <a href="hr_dashboard.php">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="<?php echo ($current_page == 'hr_profile.php') ? 'active' : ''; ?>">
            <a href="hr_profile.php">
                <i class="fas fa-user-circle"></i>
                <span>My Profile</span>
            </a>
        </li>
        <li class="<?php echo ($current_page == 'manage_employees.php') ? 'active' : ''; ?>">
            <a href="manage_employees.php">
                <i class="fas fa-users"></i>
                <span>Manage Employees</span>
            </a>
        </li>
        <li class="<?php echo ($current_page == 'training_programs.php') ? 'active' : ''; ?>">
            <a href="training_programs.php">
                <i class="fas fa-graduation-cap"></i>
                <span>Training Programs</span>
            </a>
        </li>


        <li class="<?php echo ($current_page == 'hr_reports.php') ? 'active' : ''; ?>">
            <a href="hr_reports.php">
                <i class="fas fa-file-alt"></i>
                <span>Feed back Reports</span>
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