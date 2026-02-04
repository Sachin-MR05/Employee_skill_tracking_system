<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    echo "Access Denied!";
    exit();
}
?>

<?php

include 'config.php';

// Ensure the user is logged in and an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

include 'a_sidebar.php';

// Fetch statistics
$stats = [
    'total_employees' => $conn->query("SELECT COUNT(*) as count FROM employees")->fetch_assoc()['count'],
    'total_departments' => $conn->query("SELECT COUNT(DISTINCT Department) as count FROM employees")->fetch_assoc()['count'],
    'active_trainings' => $conn->query("SELECT COUNT(*) as count FROM training_programs WHERE End_Date >= CURDATE()")->fetch_assoc()['count'],
    'total_reports' => $conn->query("SELECT COUNT(*) as count FROM reports")->fetch_assoc()['count']
];

// Fetch recent activities
$recent_activities = $conn->query("
    SELECT 'Training' as type, tp.Program_Name as title, tp.Start_Date as date
    FROM training_programs tp
    WHERE tp.Start_Date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    UNION ALL
    SELECT 'Report' as type, r.Report_Type as title, r.Created_At as date
    FROM reports r
    WHERE r.Created_At >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ORDER BY date DESC
    LIMIT 5
");

// Fetch department statistics
$dept_stats = $conn->query("
    SELECT Department, COUNT(*) as employee_count
    FROM employees
    GROUP BY Department
    ORDER BY employee_count DESC
    LIMIT 5
");

// Fetch training statistics
$training_stats = $conn->query("
    SELECT 
        COUNT(CASE WHEN completion_status = 'Completed' THEN 1 END) as completed,
        COUNT(CASE WHEN completion_status = 'In Progress' THEN 1 END) as in_progress,
        COUNT(CASE WHEN completion_status = 'Not Started' THEN 1 END) as not_started
    FROM course_completion
");
$training_data = $training_stats->fetch_assoc();

$conn->close(); // Close DB connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .main-content {
            margin-left: 250px;
            padding: 20px;
            transition: margin-left 0.3s ease-in-out;
        }

        .sidebar-toggle {
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: #2c3e50;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 8px 12px;
            cursor: pointer;
            display: none;
        }

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .dashboard-title {
            color: #2c3e50;
            font-size: 24px;
            font-weight: 600;
        }

        .quick-actions {
            display: flex;
            gap: 10px;
        }

        .action-btn {
            padding: 8px 15px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .action-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-title {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 500;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-change {
            font-size: 12px;
            color: #27ae60;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }

        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-title {
            color: #2c3e50;
            font-size: 18px;
            font-weight: 600;
        }

        .view-all {
            color: #3498db;
            text-decoration: none;
            font-size: 14px;
        }

        .activity-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #ecf0f1;
        }

        .activity-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-size: 16px;
        }

        .activity-content {
            flex-grow: 1;
        }

        .activity-title {
            font-weight: 500;
            color: #2c3e50;
            margin-bottom: 4px;
        }

        .activity-date {
            font-size: 12px;
            color: #7f8c8d;
        }

        .chart-container {
            height: 300px;
            margin-top: 20px;
        }

        .department-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .department-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #ecf0f1;
        }

        .department-name {
            font-weight: 500;
            color: #2c3e50;
        }

        .department-count {
            background: #f8f9fa;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            color: #2c3e50;
        }

        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar-toggle {
                display: block;
            }

            .main-content {
                margin-left: 0;
            }

            .main-content.sidebar-active {
                margin-left: 250px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <div class="main-content">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Admin Dashboard</h1>
            <div class="quick-actions">
                <button class="action-btn" onclick="location.href='add_employee.php'">
                    <i class="fas fa-user-plus"></i> Add Employee
                </button>
                <button class="action-btn" onclick="location.href='add_training.php'">
                    <i class="fas fa-chalkboard-teacher"></i> Add Training
                </button>
                <button class="action-btn" onclick="location.href='generate_report.php'">
                    <i class="fas fa-file-alt"></i> Generate Report
                </button>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Total Employees</span>
                    <div class="stat-icon" style="background: rgba(52, 152, 219, 0.1); color: #3498db;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['total_employees'] ?></div>
                <div class="stat-change">+2 this month</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Departments</span>
                    <div class="stat-icon" style="background: rgba(46, 204, 113, 0.1); color: #2ecc71;">
                        <i class="fas fa-building"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['total_departments'] ?></div>
                <div class="stat-change">Active departments</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Active Trainings</span>
                    <div class="stat-icon" style="background: rgba(241, 196, 15, 0.1); color: #f1c40f;">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['active_trainings'] ?></div>
                <div class="stat-change">Ongoing programs</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <span class="stat-title">Total Reports</span>
                    <div class="stat-icon" style="background: rgba(231, 76, 60, 0.1); color: #e74c3c;">
                        <i class="fas fa-file-alt"></i>
                    </div>
                </div>
                <div class="stat-value"><?= $stats['total_reports'] ?></div>
                <div class="stat-change">Generated reports</div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">Training Overview</h2>
                    <a href="training_management.php" class="view-all">View All</a>
                </div>
                <div class="chart-container">
                    <canvas id="trainingChart"></canvas>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <h2 class="card-title">Department Distribution</h2>
                    <a href="department_management.php" class="view-all">View All</a>
                </div>
                <ul class="department-list">
                    <?php while ($dept = $dept_stats->fetch_assoc()): ?>
                    <li class="department-item">
                        <span class="department-name"><?= htmlspecialchars($dept['Department']) ?></span>
                        <span class="department-count"><?= $dept['employee_count'] ?> employees</span>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>
        </div>

        <div class="dashboard-card" style="margin-top: 20px;">
            <div class="card-header">
                <h2 class="card-title">Recent Activities</h2>
                <a href="activity_log.php" class="view-all">View All</a>
            </div>
            <ul class="activity-list">
                <?php while ($activity = $recent_activities->fetch_assoc()): ?>
                <li class="activity-item">
                    <div class="activity-icon" style="background: <?= $activity['type'] === 'Training' ? 'rgba(52, 152, 219, 0.1)' : 'rgba(46, 204, 113, 0.1)' ?>; color: <?= $activity['type'] === 'Training' ? '#3498db' : '#2ecc71' ?>;">
                        <i class="fas <?= $activity['type'] === 'Training' ? 'fa-graduation-cap' : 'fa-file-alt' ?>"></i>
                    </div>
                    <div class="activity-content">
                        <div class="activity-title"><?= htmlspecialchars($activity['title']) ?></div>
                        <div class="activity-date"><?= date('M d, Y', strtotime($activity['date'])) ?></div>
                    </div>
                </li>
                <?php endwhile; ?>
            </ul>
        </div>
    </div>

    <script>
        // Training Overview Chart
        const trainingCtx = document.getElementById('trainingChart').getContext('2d');
        new Chart(trainingCtx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'In Progress', 'Not Started'],
                datasets: [{
                    data: [
                        <?= $training_data['completed'] ?>,
                        <?= $training_data['in_progress'] ?>,
                        <?= $training_data['not_started'] ?>
                    ],
                    backgroundColor: [
                        '#2ecc71',
                        '#f1c40f',
                        '#e74c3c'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            font: {
                                size: 12
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });

        // Sidebar toggle functionality
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            sidebar.classList.toggle('active');
            mainContent.classList.toggle('sidebar-active');
        }
    </script>
</body>
</html>

