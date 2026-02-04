<?php
require_once "config.php";

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get skills obtained by the employee
$skills_sql = "
    SELECT DISTINCT ts.skill_name, ts.training_id, tp.Program_Name as training_name
    FROM training_skills ts
    JOIN training_programs tp ON ts.training_id = tp.Training_ID
    WHERE ts.user_id = ?
    ORDER BY ts.skill_name ASC
";

$stmt = $conn->prepare($skills_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$skills = [];
while ($row = $result->fetch_assoc()) {
    $skills[] = $row;
}

// Get leaderboard (employees with skills)
$leaderboard_sql = "
    SELECT 
        u.User_ID,
        e.Name,
        COUNT(DISTINCT ts.skill_name) as skill_count
    FROM users u
    JOIN employees e ON u.User_ID = e.User_ID
    JOIN training_skills ts ON u.User_ID = ts.user_id
    GROUP BY u.User_ID, e.Name
    ORDER BY skill_count DESC
    LIMIT 10
";

$leaderboard_result = $conn->query($leaderboard_sql);

// Handle if query fails
if (!$leaderboard_result) {
    // Fall back to a simpler query
    $leaderboard_sql = "
        SELECT 
            u.User_ID,
            u.Username as Name,
            COUNT(DISTINCT ts.skill_name) as skill_count
        FROM users u
        JOIN training_skills ts ON u.User_ID = ts.user_id
        GROUP BY u.User_ID, u.Username
        ORDER BY skill_count DESC
        LIMIT 10
    ";
    $leaderboard_result = $conn->query($leaderboard_sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skills Obtained</title>
    <link rel="stylesheet" href="e_css.php">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <style>
        .skills-list {
            list-style: none;
            padding: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .skill-item {
            background: linear-gradient(to right, #1abc9c, #16a085);
            color: white;
            padding: 12px 15px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            box-shadow: 0 3px 6px rgba(0,0,0,0.1);
        }
        
        .skill-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .skill-item i {
            margin-right: 8px;
            font-size: 16px;
        }
        
        .skill-name {
            font-weight: 600;
            margin-right: 10px;
        }
        
        .skill-percentage {
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin-left: auto;
        }
        
        .skill-source {
            font-size: 11px;
            opacity: 0.8;
            margin-top: 3px;
            display: block;
        }
        
        .leaderboard-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .leaderboard-table thead th {
            background: linear-gradient(to right, #3498db, #2980b9);
            color: white;
            padding: 12px 15px;
            text-align: left;
            font-weight: 600;
        }
        
        .leaderboard-table tbody tr {
            border-bottom: 1px solid #ecf0f1;
            transition: background 0.3s ease;
        }
        
        .leaderboard-table tbody tr:hover {
            background-color: #f9f9f9;
        }
        
        .leaderboard-table tbody td {
            padding: 12px 15px;
            color: #2c3e50;
        }
        
        .rank-column {
            width: 60px;
            text-align: center;
        }
        
        .rank-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #34495e;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }
        
        .rank-1 { background: gold; color: #333; }
        .rank-2 { background: silver; color: #333; }
        .rank-3 { background: #cd7f32; color: white; }
        
        .employee-name {
            font-weight: 600;
            color: #3498db;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        
        .employee-name:hover {
            color: #2980b9;
            text-decoration: underline;
        }
        
        .courses-count {
            font-weight: 600;
            text-align: center;
        }
        
        #employee-details {
            margin-top: 30px;
            padding: 0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
            background: white;
            transition: all 0.3s ease;
        }
        
        .employee-detail-header {
            padding: 15px 20px;
            background: linear-gradient(to right, #2c3e50, #34495e);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .employee-detail-header h3 {
            margin: 0;
            font-size: 18px;
        }
        
        .employee-detail-header .close-btn {
            background: none;
            border: none;
            color: white;
            font-size: 18px;
            cursor: pointer;
            opacity: 0.8;
            transition: opacity 0.3s ease;
        }
        
        .employee-detail-header .close-btn:hover {
            opacity: 1;
        }
        
        .employee-courses {
            padding: 20px;
        }
        
        .course-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .course-item {
            padding: 15px;
            border-bottom: 1px solid #ecf0f1;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .course-item:last-child {
            border-bottom: none;
        }
        
        .course-name {
            font-weight: 600;
            color: #2c3e50;
            flex: 1;
        }
        
        .course-details {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .course-date {
            color: #7f8c8d;
            font-size: 14px;
        }
        
        .course-status {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-completed {
            background: #d4edda;
            color: #155724;
        }
        
        .status-in-progress {
            background: #fff3cd;
            color: #856404;
        }
        
        .no-skills-message {
            text-align: center;
            padding: 20px;
            color: #7f8c8d;
            font-style: italic;
        }
        
        /* Mobile responsiveness */
        @media (max-width: 768px) {
            .skills-list {
                flex-direction: column;
            }
            
            .leaderboard-table thead {
                display: none;
            }
            
            .leaderboard-table tbody tr {
                display: block;
                margin-bottom: 15px;
                border: 1px solid #ecf0f1;
                border-radius: 6px;
            }
            
            .leaderboard-table tbody td {
                display: block;
                text-align: right;
                padding: 10px 15px;
                position: relative;
                border-bottom: 1px solid #ecf0f1;
            }
            
            .leaderboard-table tbody td:before {
                content: attr(data-label);
                float: left;
                font-weight: 600;
                color: #34495e;
            }
            
            .leaderboard-table tbody td:last-child {
                border-bottom: none;
            }
            
            .rank-column {
                width: auto;
                text-align: right;
            }
        }
    </style>
</head>
<body>
    <?php include 'e_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="card">
            <h3><i class="fas fa-certificate"></i> My Skills</h3>
            
            <?php if (!empty($skills)): ?>
                <ul class="skills-list">
                    <?php foreach ($skills as $skill): ?>
                        <li class="skill-item">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <span class="skill-name"><?= htmlspecialchars($skill['skill_name']) ?></span>
                                <span class="skill-source">From: <?= htmlspecialchars($skill['training_name']) ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="no-skills-message">
                    <i class="fas fa-info-circle"></i> No skills have been obtained yet. Complete training programs to gain new skills.
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h3><i class="fas fa-trophy"></i> Skills Leaderboard</h3>
            
            <table class="leaderboard-table">
                <thead>
                    <tr>
                        <th class="rank-column">Rank</th>
                        <th>Employee Name</th>
                        <th>Skills</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rank = 1; ?>
                    <?php if ($leaderboard_result && $leaderboard_result->num_rows > 0): ?>
                        <?php while ($row = $leaderboard_result->fetch_assoc()): ?>
                            <tr>
                                <td class="rank-column" data-label="Rank">
                                    <span class="rank-badge <?= ($rank <= 3) ? 'rank-'.$rank : '' ?>"><?= $rank++ ?></span>
                                </td>
                                <td data-label="Employee">
                                    <a href="javascript:void(0);" class="employee-name" 
                                       data-user-id="<?= $row['User_ID'] ?>">
                                        <?= htmlspecialchars($row['Name']) ?>
                                    </a>
                                </td>
                                <td class="courses-count" data-label="Skills">
                                    <?= $row['skill_count'] ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; padding: 20px;">No data available</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div id="employee-details" style="display: none;"></div>
    </div>

    <script>
    $(document).ready(function() {
        // Click handler for employee names in the leaderboard
        $(".employee-name").click(function() {
            const userId = $(this).data("user-id");
            const employeeName = $(this).text().trim();
            
            // Show loading state
            $("#employee-details").html(
                '<div class="employee-detail-header">' +
                '  <h3>Loading details...</h3>' +
                '</div>' +
                '<div class="employee-courses" style="text-align: center; padding: 30px;">' +
                '  <i class="fas fa-spinner fa-spin" style="font-size: 30px; color: #3498db;"></i>' +
                '  <p style="margin-top: 15px; color: #7f8c8d;">Fetching course information...</p>' +
                '</div>'
            ).fadeIn(300);
            
            // Scroll to details section
            $('html, body').animate({
                scrollTop: $("#employee-details").offset().top - 50
            }, 500);
            
            // Fetch employee course details
            $.ajax({
                url: "fetch_employee_skills.php",
                type: "GET",
                data: { user_id: userId },
                success: function(data) {
                    $("#employee-details").html(
                        '<div class="employee-detail-header">' +
                        '  <h3>' + employeeName + '\'s Completed Courses</h3>' +
                        '  <button type="button" class="close-btn" onclick="closeEmployeeDetails()"><i class="fas fa-times"></i></button>' +
                        '</div>' +
                        '<div class="employee-courses">' + data + '</div>'
                    );
                },
                error: function() {
                    $("#employee-details").html(
                        '<div class="employee-detail-header">' +
                        '  <h3>Error</h3>' +
                        '  <button type="button" class="close-btn" onclick="closeEmployeeDetails()"><i class="fas fa-times"></i></button>' +
                        '</div>' +
                        '<div class="employee-courses">' +
                        '  <p style="text-align: center; padding: 20px; color: #e74c3c;"><i class="fas fa-exclamation-circle"></i> Failed to load employee details. Please try again.</p>' +
                        '</div>'
                    );
                }
            });
        });

        // Check if sidebar toggle functionality exists
        if (typeof toggleSidebar !== 'function') {
            window.toggleSidebar = function() {
                document.querySelector(".sidebar").classList.toggle("collapsed");
                document.querySelector(".main-content").classList.toggle("expanded");
            };
        }
    });

    // Function to close employee details panel
    function closeEmployeeDetails() {
        $("#employee-details").fadeOut(300);
    }
    </script>
</body>
</html>