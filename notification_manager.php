<?php
include 'config.php';
session_start();
include 'hr_sidebar.php';
$result = $conn->query("SELECT notifications.id, users.Username, notifications.message, notifications.status, notifications.created_at 
                        FROM notifications 
                        JOIN users ON notifications.user_id = users.User_ID 
                        ORDER BY notifications.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>HR Notification Manager</title>
    <link rel="stylesheet" href="hr_style.css">
    <script src="notification.js" defer></script>
</head>
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
<body>
    <h2>HR Notification Manager</h2>
    <table>
        <thead>
            <tr>
                <th>Employee</th>
                <th>Notification</th>
                <th>Status</th>
                <th>Time</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['Username'] ?></td>
                <td><?= htmlspecialchars($row['message']) ?></td>
                <td><?= $row['status'] == 'unread' ? '🔴 Unread' : '✅ Read' ?></td>
                <td><?= $row['created_at'] ?></td>
                <td>
                    <?php if ($row['status'] == 'unread'): ?>
                        <button class="mark-read" data-id="<?= $row['id'] ?>">Mark as Read</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <script>
        function toggleSidebar() {
            document.querySelector(".sidebar").classList.toggle("collapsed");
            document.querySelector(".main-content").classList.toggle("expanded");
        }
    </script>
</body>
</html>
