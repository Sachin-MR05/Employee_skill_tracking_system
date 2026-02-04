<?php
session_start();
include 'config.php';
include 'e_sidebar.php'; 

$employee_id = $_SESSION['user_id'];
$result = $conn->query("SELECT * FROM tasks WHERE assigned_to = $employee_id");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>My Tasks</title>
    <link rel="stylesheet" href="task.css">
</head>
<body>
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>

    <div class="main-content">
        <h2>My Assigned Tasks</h2>
        <table id="task-table">
            <tr>
                <th>Task Title</th>
                <th>Description</th>
                <th>Due Date</th>
                <th>Status</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['title']) ?></td>
                <td><?= htmlspecialchars($row['description']) ?></td>
                <td><?= htmlspecialchars($row['due_date']) ?></td>
                <td class="status"><?= htmlspecialchars($row['status']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>

    <script src="task.js"></script>
    <script>
        function toggleSidebar() {
            document.querySelector(".sidebar").classList.toggle("collapsed");
            document.querySelector(".main-content").classList.toggle("expanded");
        }
    </script>
</body>
</html>
