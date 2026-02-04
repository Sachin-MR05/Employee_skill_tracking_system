<?php
include 'config.php';

// Insert or Update Training
if (isset($_POST['save'])) {
    $id = $_POST['id'];
    $title = $_POST['title'];
    $date = $_POST['date'];
    $duration = $_POST['duration'];

    if ($id) {
        // Update Training
        $query = "UPDATE trainings SET title=?, date=?, duration=? WHERE id=?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssii", $title, $date, $duration, $id);
    } else {
        // Insert New Training
        $query = "INSERT INTO trainings (title, date, duration) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssi", $title, $date, $duration);
    }

    $stmt->execute();
    header("Location: manage_training.php");
    exit();
}

// Delete Training
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM trainings WHERE id=$id");
    header("Location: manage_training.php");
    exit();
}
?>
