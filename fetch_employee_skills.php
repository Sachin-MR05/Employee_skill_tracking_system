<?php
require_once "config.php";

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    die("Unauthorized access");
}

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if (!$user_id) {
    die("Invalid user ID");
}

// Fetch employee's skills and training programs
$query = "SELECT 
            ts.skill_name,
            tp.Program_Name as training_name,
            tp.Description as training_description,
            tp.Start_Date,
            tp.End_Date,
            cc.attendance_percentage,
            cc.completion_status,
            cc.certification_status
          FROM training_skills ts
          JOIN training_programs tp ON ts.training_id = tp.Training_ID
          LEFT JOIN course_completion cc ON ts.user_id = cc.user_id AND ts.training_id = cc.training_id
          WHERE ts.user_id = ?
          ORDER BY tp.Start_Date DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo '<ul class="course-list">';
    while ($row = $result->fetch_assoc()) {
        $status_class = '';
        $status_text = '';
        
        if ($row['attendance_percentage'] == 100) {
            $status_class = 'status-completed';
            $status_text = 'Completed (100% Attendance)';
        } elseif ($row['completion_status'] == 'Completed') {
            $status_class = 'status-completed';
            $status_text = 'Completed';
        } else {
            $status_class = 'status-in-progress';
            $status_text = 'In Progress';
        }
        
        echo '<li class="course-item">';
        echo '<div class="course-info">';
        echo '<div class="course-name">' . htmlspecialchars($row['training_name']) . '</div>';
        echo '<div class="course-description">' . htmlspecialchars($row['training_description']) . '</div>';
        echo '<div class="course-skills">';
        echo '<strong>Skills Obtained:</strong> ' . htmlspecialchars($row['skill_name']);
        echo '</div>';
        echo '</div>';
        echo '<div class="course-details">';
        echo '<div class="course-date">' . date('M d, Y', strtotime($row['Start_Date'])) . ' - ' . date('M d, Y', strtotime($row['End_Date'])) . '</div>';
        echo '<div class="course-status ' . $status_class . '">' . $status_text . '</div>';
        if ($row['attendance_percentage'] > 0) {
            echo '<div class="attendance-percentage">' . number_format($row['attendance_percentage'], 1) . '% Attendance</div>';
        }
        echo '</div>';
        echo '</li>';
    }
    echo '</ul>';
} else {
    echo '<div class="no-data">';
    echo '<i class="fas fa-info-circle"></i>';
    echo '<p>No skills or training programs found for this employee.</p>';
    echo '</div>';
}

$stmt->close();
$conn->close();
?>

<style>
.course-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.course-item {
    padding: 15px;
    border-bottom: 1px solid #ecf0f1;
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 15px;
}

.course-item:last-child {
    border-bottom: none;
}

.course-info {
    flex: 1;
    min-width: 250px;
}

.course-name {
    font-weight: 600;
    color: #2c3e50;
    font-size: 16px;
    margin-bottom: 5px;
}

.course-description {
    color: #7f8c8d;
    font-size: 14px;
    margin-bottom: 5px;
}

.course-skills {
    font-size: 13px;
    color: #34495e;
}

.course-details {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 15px;
}

.course-date {
    color: #7f8c8d;
    font-size: 14px;
}

.course-attendance {
    font-size: 14px;
    color: #34495e;
}

.course-status {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.status-completed {
    background: #d4edda;
    color: #155724;
}

.status-in-progress {
    background: #fff3cd;
    color: #856404;
}

.no-courses {
    text-align: center;
    padding: 20px;
    color: #7f8c8d;
    font-style: italic;
}

.error {
    padding: 15px;
    background: #f8d7da;
    color: #721c24;
    border-radius: 4px;
    margin: 15px 0;
    text-align: center;
}

@media (max-width: 768px) {
    .course-item {
        flex-direction: column;
    }
    
    .course-details {
        width: 100%;
        justify-content: space-between;
    }
}
</style>