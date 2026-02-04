<?php
session_start();
include 'config.php';
include 'e_sidebar.php'; // Using the correct sidebar file

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch Employee Details
$employee_query = $conn->prepare("SELECT e.*, u.Username FROM employees e 
                                JOIN users u ON e.User_ID = u.User_ID 
                                WHERE e.User_ID = ?");
$employee_query->bind_param("i", $user_id);
$employee_query->execute();
$employee = $employee_query->get_result()->fetch_assoc();

// Fetch skills for radar chart
$skills_query = $conn->prepare("SELECT skill_name FROM users_skills WHERE suid = ?");
$skills_query->bind_param("i", $user_id);
$skills_query->execute();
$skills_result = $skills_query->get_result();

$skills = [];
while ($skill = $skills_result->fetch_assoc()) {
    $skills[] = $skill['skill_name'];
}

// Fetch enrolled training programs
$training_query = $conn->prepare("SELECT tp.Program_Name, tp.Start_Date, tp.End_Date, 
                                 CASE 
                                    WHEN CURDATE() < tp.Start_Date THEN 'Upcoming'
                                    WHEN CURDATE() > tp.End_Date THEN 'Completed'
                                    ELSE 'In Progress' 
                                 END AS status
                                 FROM enrollments e
                                 JOIN training_programs tp ON e.training_id = tp.Training_ID
                                 WHERE e.user_id = ?
                                 ORDER BY tp.Start_Date DESC
                                 LIMIT 3");
$training_query->bind_param("i", $user_id);
$training_query->execute();
$trainings_result = $training_query->get_result();

// Fetch recent attendance records
$attendance_query = $conn->prepare("SELECT a.attendance_date, a.status, tp.Program_Name 
                                   FROM attendance a
                                   JOIN training_programs tp ON a.training_id = tp.Training_ID
                                   WHERE a.user_id = ?
                                   ORDER BY a.attendance_date DESC
                                   LIMIT 5");
$attendance_query->bind_param("i", $user_id);
$attendance_query->execute();
$attendance_result = $attendance_query->get_result();

// Fetch course completion data
$completion_query = $conn->prepare("SELECT cc.attendance_percentage, cc.completion_status, 
                                   cc.certification_status, tp.Program_Name
                                   FROM course_completion cc
                                   JOIN training_programs tp ON cc.training_id = tp.Training_ID
                                   WHERE cc.user_id = ?");
$completion_query->bind_param("i", $user_id);
$completion_query->execute();
$completion_result = $completion_query->get_result();

// Fetch reports
$reports_query = $conn->prepare("SELECT Report_Type, Description, Status, Created_At 
                               FROM reports WHERE User_ID = ? 
                               ORDER BY Created_At DESC LIMIT 3");
$reports_query->bind_param("i", $user_id);
$reports_query->execute();
$reports_result = $reports_query->get_result();
?>

<div class="main-content">
    <h2>Welcome, <?= htmlspecialchars($employee['Name'] ?? 'Employee') ?>!</h2>
    <p>Dashboard Overview</p>

    <div class="dashboard-container">
        <!-- Employee Info Card -->
        <div class="card">
            <h3><i class="fas fa-user"></i> Employee Profile</h3>
            <table class="profile-table">
                <tr>
                    <td>ID:</td>
                    <td><?= htmlspecialchars($employee['Employee_ID'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <td>Department:</td>
                    <td><?= htmlspecialchars($employee['Department'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <td>Email:</td>
                    <td><?= htmlspecialchars($employee['Email'] ?? 'N/A') ?></td>
                </tr>
                <tr>
                    <td>Joined:</td>
                    <td><?= htmlspecialchars($employee['Joining_Date'] ?? 'N/A') ?></td>
                </tr>
            </table>
        </div>

        <!-- Recent Notifications -->


        <!-- Recent Attendance -->
        <div class="card">
            <h3><i class="fas fa-calendar-check"></i> Recent Attendance</h3>
            <div id="attendance">
                <?php if ($attendance_result->num_rows > 0): ?>
                    <ul>
                    <?php while ($attendance = $attendance_result->fetch_assoc()): ?>
                        <li>
                            <span class="attendance-date"><?= date('M d, Y', strtotime($attendance['attendance_date'])) ?></span>
                            <span class="attendance-program"><?= htmlspecialchars($attendance['Program_Name']) ?></span>
                            <span class="badge <?= strtolower($attendance['status']) ?>">
                                <?= htmlspecialchars($attendance['status']) ?>
                            </span>
                        </li>
                    <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p>No recent attendance records.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Course Completion Status -->
        <div class="card">
            <h3><i class="fas fa-certificate"></i> Course Completion Status</h3>
            <div id="completionStatus">
                <?php if ($completion_result->num_rows > 0): ?>
                    <ul>
                    <?php while ($completion = $completion_result->fetch_assoc()): ?>
                        <li>
                            <div class="completion-header">
                                <strong><?= htmlspecialchars($completion['Program_Name']) ?></strong>
                                <span class="badge <?= strtolower($completion['completion_status']) ?>">
                                    <?= htmlspecialchars($completion['completion_status']) ?>
                                </span>
                            </div>
                            <div class="completion-details">
                                <div class="progress-bar">
                                    <div class="progress" style="width: <?= $completion['attendance_percentage'] ?>%"></div>
                                </div>
                                <span class="attendance-percentage"><?= $completion['attendance_percentage'] ?>% Attendance</span>
                                <span class="certification-status <?= strtolower($completion['certification_status']) ?>">
                                    <?= htmlspecialchars($completion['certification_status']) ?>
                                </span>
                            </div>
                        </li>
                    <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p>No course completion records available.</p>
                <?php endif; ?>
            </div>
        </div>
                    
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Skills Chart
    const skillsCtx = document.getElementById('skillsChart').getContext('2d');
    
    // Skills data from PHP
    const skillsData = {
        skills: <?= json_encode(array_map('htmlspecialchars', $skills)) ?>,
        levels: Array(<?= count($skills) ?>).fill(0).map(() => Math.floor(Math.random() * 30) + 70) // Sample data
    };
    
    new Chart(skillsCtx, {
        type: 'radar',
        data: {
            labels: skillsData.skills,
            datasets: [{
                label: 'Skill Level',
                data: skillsData.levels,
                backgroundColor: 'rgba(26, 188, 156, 0.2)',
                borderColor: '#1abc9c',
                pointBackgroundColor: '#1abc9c',
                pointBorderColor: '#fff',
                pointHoverBackgroundColor: '#fff',
                pointHoverBorderColor: '#1abc9c'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                r: {
                    beginAtZero: true,
                    max: 100,
                    ticks: {
                        stepSize: 20
                    }
                }
            }
        }
    });
});

// Additional CSS for notifications and badges
document.head.insertAdjacentHTML('beforeend', `
    <style>
        .dashboard-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            padding: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .card h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.2em;
        }

        .card h3 i {
            color: #3498db;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            color: white;
            margin-left: 8px;
            display: inline-block;
        }

        .badge.present { background-color: #2ecc71; }
        .badge.absent { background-color: #e74c3c; }
        .badge.upcoming { background-color: #3498db; }
        .badge.completed { background-color: #27ae60; }
        .badge.in-progress { background-color: #f39c12; }
        
        .attendance-date {
            color: #7f8c8d;
            font-size: 14px;
            margin-right: 10px;
            display: inline-block;
            width: 100px;
        }
        
        .attendance-program {
            font-weight: 500;
            color: #2c3e50;
        }

        #attendance ul, #completionStatus ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        #attendance li, #completionStatus li {
            padding: 12px;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        #attendance li:last-child, #completionStatus li:last-child {
            border-bottom: none;
        }

        .completion-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            margin-bottom: 8px;
        }

        .completion-details {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .progress-bar {
            flex-grow: 1;
            height: 8px;
            background: #ecf0f1;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress {
            height: 100%;
            background: #3498db;
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .attendance-percentage {
            font-size: 12px;
            color: #7f8c8d;
            white-space: nowrap;
        }

        .certification-status {
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 12px;
            background: #f8f9fa;
            color: #2c3e50;
        }

        .certification-status.eligible {
            background: #d4edda;
            color: #155724;
        }

        .certification-status.not-eligible {
            background: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                grid-template-columns: 1fr;
                padding: 10px;
            }

            .card {
                padding: 15px;
            }

            .completion-details {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }

            .progress-bar {
                width: 100%;
            }
        }
    </style>
`);
</script>
