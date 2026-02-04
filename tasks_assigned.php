<?php
session_start();
include 'config.php';
include 'e_sidebar.php'; // Include Employee Sidebar

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first!'); window.location.href='login.php';</script>";
    exit();
}

$employee_id = $_SESSION['user_id'];

// Fetch tasks assigned to the logged-in employee
$query = $conn->prepare("SELECT * FROM tasks WHERE employee_id = ?");
$query->bind_param("i", $employee_id);
$query->execute();
$result = $query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Assigned Tasks</title>
    <link rel="stylesheet" href="e_css.php"> 
</head>
<body>
    <div class="main-content">
        <h2>Assigned Tasks</h2>
        <div class="task-container">
            <?php
            if ($result->num_rows > 0) {
                while ($task = $result->fetch_assoc()) {
                    echo '<div class="task-card animate-task">';
                    echo '<h3>' . htmlspecialchars($task['task_title']) . '</h3>';
                    echo '<p><b>Description:</b> ' . htmlspecialchars($task['task_description']) . '</p>';
                    echo '<p><b>Deadline:</b> ' . htmlspecialchars($task['deadline']) . '</p>';
                    echo '<span class="status ' . strtolower($task['status']) . '">' . htmlspecialchars($task['status']) . '</span>';
                    echo '</div>';
                }
            } else {
                echo "<p>No tasks assigned yet.</p>";
            }
            ?>
        </div>
    </div>
</body>
</html>
