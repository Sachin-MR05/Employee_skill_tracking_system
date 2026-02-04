<?php
include 'config.php';

$result = $conn->query("SELECT id, message FROM notifications WHERE status = 'unread' ORDER BY created_at DESC");
$notifications = [];

while ($row = $result->fetch_assoc()) {
    $notifications[] = ['id' => $row['id'], 'message' => $row['message']];
}

echo json_encode($notifications);
?>
