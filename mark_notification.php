<?php
include 'config.php';

if (isset($_POST['id'])) {
    $notifId = $_POST['id'];
    $conn->query("UPDATE notifications SET status = 'read' WHERE id = $notifId");
}
?>
