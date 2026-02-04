<?php
session_start();
include 'config.php'; 
include 'hr_sidebar.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $assigned_to = $_POST['assigned_to'];
    $title = $_POST['title'];
    $description = $_POST['description'];
    $due_date = $_POST['due_date'];
    $assigned_by = $_SESSION['user_id']; // HR or Manager assigning the task

    $stmt = $conn->prepare("INSERT INTO tasks (assigned_by, assigned_to, title, description, due_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iisss", $assigned_by, $assigned_to, $title, $description, $due_date);
    if ($stmt->execute()) {
        echo "<script>alert('Task assigned successfully!'); window.location.href='task_list.php';</script>";
    } else {
        echo "<script>alert('Error assigning task.');</script>";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Assign Task</title>
    <link rel="stylesheet" href="task.css">
</head>
<body>
    <div class="main-content">
        <h2>Assign Task</h2>
        <form method="post">
            <label>Assign To:</label>
            <select name="assigned_to" required>
                <?php
                $result = $conn->query("SELECT User_ID, Username FROM users WHERE Role = 'Employee'");
                while ($row = $result->fetch_assoc()) {
                    echo "<option value='{$row['User_ID']}'>{$row['Username']}</option>";
                }
                ?>
            </select>

            <label>Task Title:</label>
            <input type="text" name="title" required>

            <label>Description:</label>
            <textarea name="description" required></textarea>

            <label>Due Date:</label>
            <input type="date" name="due_date" required>

            <button type="submit">Assign Task</button>
        </form>
    </div>
</body>
</html>
