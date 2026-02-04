<?php
session_start();
include 'config.php'; 
include 'hr_sidebar.php'; 

$result = $conn->query("SELECT tasks.*, users.Username FROM tasks JOIN users ON tasks.assigned_to = users.User_ID");

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Task List</title>
    <link rel="stylesheet" href="task.css">
</head>
<body>
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>

    <div class="main-content">
        <h2>Assigned Tasks</h2>
        <table>
            <tr>
                <th>Task Title</th>
                <th>Assigned To</th>
                <th>Due Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['title']) ?></td>
                <td><?= htmlspecialchars($row['Username']) ?></td>
                <td><?= htmlspecialchars($row['due_date']) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>
                <td>
                    <a href="update_task.php?id=<?= $row['id'] ?>">Update</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>
