<?php
session_start();
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $task_id = $_POST['task_id'];
    $status = $_POST['status'];

    $conn->query("UPDATE tasks SET status='$status' WHERE id=$task_id");
    echo "<script>alert('Task updated successfully!'); window.location.href='task_list.php';</script>";
}

$task_id = $_GET['id'];
$result = $conn->query("SELECT * FROM tasks WHERE id = $task_id");
$task = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Update Task</title>
    <link rel="stylesheet" href="task.css">
</head>
<body>
    <div class="main-content">
        <h2>Update Task</h2>
        <form method="post">
            <input type="hidden" name="task_id" value="<?= $task['id'] ?>">

            <label>Status:</label>
            <select name="status">
                <option value="Pending" <?= $task['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="In Progress" <?= $task['status'] == 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="Completed" <?= $task['status'] == 'Completed' ? 'selected' : '' ?>>Completed</option>
            </select>

            <button type="submit">Update Task</button>
        </form>
    </div>
</body>
</html>
