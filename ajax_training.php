<?php
include 'config.php';
session_start();

$result = $conn->query("SELECT Description, start_date FROM training_programs ORDER BY start_date ASC LIMIT 3");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<li><strong>" . htmlspecialchars($row['Description']) . "</strong> on " . htmlspecialchars($row['start_date']) .  "</li>";
    }
} else {
    echo "<li>No upcoming training</li>";
}
?>
