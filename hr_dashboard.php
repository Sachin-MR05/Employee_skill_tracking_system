<?php
session_start();
require_once 'config.php';

// Ensure only HR can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'HR') {
    header("Location: login.php?error=unauthorized");
    exit();
}

$hr_id = $_SESSION['user_id']; // HR Manager's User_ID

// Initialize variables with default values
$employeeCount = 0;
$trainingCount = 0;
$reportCount = 0;
$departmentDistribution = [];
$trainingStatus = [];
$monthlyHires = [];

// Use try-catch blocks for database operations to handle errors gracefully
try {
    // Fetch Employee Count (Only Employees Assigned to this HR)
    $employeeCountQuery = $conn->prepare("SELECT COUNT(*) as total FROM employees WHERE HR_Manager_ID = ?");
    $employeeCountQuery->bind_param("i", $hr_id);
    $employeeCountQuery->execute();
    $employeeCountResult = $employeeCountQuery->get_result();
    $employeeCount = $employeeCountResult->fetch_assoc()['total'];

    // Fetch Training Count (Common for All HRs)
    $trainingCountQuery = $conn->query("SELECT COUNT(*) as total FROM training_programs");
    if ($trainingCountQuery) {
        $trainingCount = $trainingCountQuery->fetch_assoc()['total'];
    }

    // Fetch Reports Count (Only those assigned to this HR)
    $reportCountQuery = $conn->prepare("SELECT COUNT(*) as total FROM reports WHERE User_ID IN (SELECT User_ID FROM employees WHERE HR_Manager_ID = ?)");
    $reportCountQuery->bind_param("i", $hr_id);
    $reportCountQuery->execute();
    $reportCountResult = $reportCountQuery->get_result();
    $reportCount = $reportCountResult->fetch_assoc()['total'];

    // Get Department Distribution Data
    $deptQuery = $conn->prepare("
        SELECT Department, COUNT(*) as count 
        FROM employees 
        WHERE HR_Manager_ID = ? 
        GROUP BY Department
    ");
    $deptQuery->bind_param("i", $hr_id);
    $deptQuery->execute();
    $deptResult = $deptQuery->get_result();
    
    $departments = [];
    $deptCounts = [];
    while ($row = $deptResult->fetch_assoc()) {
        $departments[] = $row['Department'];
        $deptCounts[] = $row['count'];
    }

    // Get Training Completion Status Data
    $trainingStatusQuery = $conn->prepare("
        SELECT 
            CASE 
                WHEN completion_status = 'Completed' THEN 'Completed'
                WHEN CURDATE() > (SELECT End_Date FROM training_programs WHERE Training_ID = course_completion.training_id) THEN 'Incomplete'
                ELSE 'In Progress' 
            END as status,
            COUNT(*) as count
        FROM course_completion
        JOIN employees ON course_completion.user_id = employees.User_ID
        WHERE employees.HR_Manager_ID = ?
        GROUP BY status
    ");
    $trainingStatusQuery->bind_param("i", $hr_id);
    $trainingStatusQuery->execute();
    $trainingStatusResult = $trainingStatusQuery->get_result();
    
    $statusLabels = [];
    $statusCounts = [];
    while ($row = $trainingStatusResult->fetch_assoc()) {
        $statusLabels[] = $row['status'];
        $statusCounts[] = $row['count'];
    }

    // Get Monthly Hiring Data (Last 6 months)
    $hiringQuery = $conn->prepare("
        SELECT 
            DATE_FORMAT(Joining_Date, '%b') as month,
            COUNT(*) as count
        FROM employees
        WHERE HR_Manager_ID = ?
        AND Joining_Date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(Joining_Date, '%Y-%m')
        ORDER BY Joining_Date
    ");
    $hiringQuery->bind_param("i", $hr_id);
    $hiringQuery->execute();
    $hiringResult = $hiringQuery->get_result();
    
    $hireMonths = [];
    $hireCounts = [];
    while ($row = $hiringResult->fetch_assoc()) {
        $hireMonths[] = $row['month'];
        $hireCounts[] = $row['count'];
    }

    // If no hiring data, provide default last 6 months
    if (empty($hireMonths)) {
        $currentMonth = date('n');
        $currentYear = date('Y');
        
        for ($i = 5; $i >= 0; $i--) {
            $month = ($currentMonth - $i) > 0 ? ($currentMonth - $i) : (12 + ($currentMonth - $i));
            $year = ($currentMonth - $i) > 0 ? $currentYear : ($currentYear - 1);
            $hireMonths[] = date('M', mktime(0, 0, 0, $month, 1, $year));
            $hireCounts[] = 0;
        }
    }

} catch (Exception $e) {
    // Log error (in a production environment)
    error_log("Database error: " . $e->getMessage());
    
    // Provide default values
    $employeeCount = 0;
    $trainingCount = 0;
    $reportCount = 0;
    $departments = ['IT', 'HR', 'Finance', 'Marketing', 'Sales'];
    $deptCounts = [0, 0, 0, 0, 0];
    $statusLabels = ['Completed', 'In Progress', 'Incomplete'];
    $statusCounts = [0, 0, 0];
    $hireMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
    $hireCounts = [0, 0, 0, 0, 0, 0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Dashboard</title>
    <!-- Include our unified stylesheet -->
    <link rel="stylesheet" href="hr_style.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js for data visualization -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Include Sidebar -->
    <?php include 'hr_sidebar.php'; ?>
    
    <!-- Sidebar Toggle Button for Responsive Design -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <div class="main-content">
        <h2><i class="fas fa-tachometer-alt"></i> HR Dashboard</h2>
        
        <!-- Dashboard Summary Cards -->
        <div class="dashboard-grid">
            <div class="card">
                <div class="card-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="card-content">
                    <h3>Total Employees</h3>
                    <p><?= $employeeCount ?></p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="card-content">
                    <h3>Training Sessions</h3>
                    <p><?= $trainingCount ?></p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-icon">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="card-content">
                    <h3>Pending Reports</h3>
                    <p><?= $reportCount ?></p>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-grid">
            <div class="chart-container">
                <h3><i class="fas fa-chart-bar"></i> Department Distribution</h3>
                <canvas id="departmentChart"></canvas>
            </div>

            <div class="chart-container">
                <h3><i class="fas fa-chart-pie"></i> Training Completion Status</h3>
                <canvas id="trainingStatusChart"></canvas>
            </div>
        </div>
        
        <div class="chart-container">
            <h3><i class="fas fa-chart-line"></i> Employee Growth Over Time</h3>
            <canvas id="growthChart"></canvas>
        </div>

        <!-- Recent Activities Section -->
        <div class="chart-container">
            <h3><i class="fas fa-history"></i> Recent Activities</h3>
            <div class="activity-list">
                <?php
                // Get recent activities
                try {
                    $activitiesQuery = $conn->prepare("
                        (SELECT 'Training Enrollment' as type, Program_Name as description, e.Start_Date as date
                         FROM training_programs e
                         JOIN enrollments en ON e.Training_ID = en.training_id
                         JOIN employees emp ON en.user_id = emp.User_ID
                         WHERE emp.HR_Manager_ID = ?
                         ORDER BY e.Start_Date DESC LIMIT 3)
                        UNION
                        (SELECT 'Report Submission' as type, Description as description, Created_At as date
                         FROM reports r
                         JOIN employees e ON r.User_ID = e.User_ID
                         WHERE e.HR_Manager_ID = ?
                         ORDER BY Created_At DESC LIMIT 3)
                        ORDER BY date DESC
                        LIMIT 5
                    ");
                    $activitiesQuery->bind_param("ii", $hr_id, $hr_id);
                    $activitiesQuery->execute();
                    $activitiesResult = $activitiesQuery->get_result();
                    
                    if ($activitiesResult->num_rows > 0) {
                        while ($activity = $activitiesResult->fetch_assoc()) {
                            echo '<div class="activity-item">';
                            echo '<div class="activity-icon">';
                            if ($activity['type'] == 'Training Enrollment') {
                                echo '<i class="fas fa-graduation-cap"></i>';
                            } else {
                                echo '<i class="fas fa-file-alt"></i>';
                            }
                            echo '</div>';
                            echo '<div class="activity-details">';
                            echo '<span class="activity-type">' . htmlspecialchars($activity['type']) . '</span>';
                            echo '<p>' . htmlspecialchars($activity['description']) . '</p>';
                            echo '<span class="activity-date">' . date('M d, Y', strtotime($activity['date'])) . '</span>';
                            echo '</div>';
                            echo '</div>';
                        }
                    } else {
                        echo '<p>No recent activities found.</p>';
                    }
                } catch (Exception $e) {
                    echo '<p>Unable to load recent activities.</p>';
                }
                ?>
            </div>
        </div>
    </div>

    <!-- Common JS file -->
    <script src="hr_scripts.js"></script>
    
    <!-- Chart Initialization -->
    <script>
        
    document.addEventListener('DOMContentLoaded', function() {
        // Department Distribution Chart
        createChart(
            'departmentChart', 
            'bar', 
            <?= json_encode($departments) ?>, 
            <?= json_encode($deptCounts) ?>, 
            ['#1e40af', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'],
            'Employee Count by Department'
        );
        
        // Training Status Chart
        createChart(
            'trainingStatusChart', 
            'pie', 
            <?= json_encode($statusLabels) ?>, 
            <?= json_encode($statusCounts) ?>, 
            ['#10b981', '#f59e0b', '#ef4444']
        );
        
        // Employee Growth Chart
        createChart(
            'growthChart', 
            'line', 
            <?= json_encode($hireMonths) ?>, 
            <?= json_encode($hireCounts) ?>, 
            '#1e40af',
            'Monthly Hires'
        );
    });
    </script>
    <style>
        #departmentChart, #trainingStatusChart, #growthChart {
            display: block;
            width: 100%;
            height: 200px; /* Set a fixed height */
            max-height: 400px;
        }
    </style>
</body>
</html>