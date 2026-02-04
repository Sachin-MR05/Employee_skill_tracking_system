<?php
include 'config.php'; // Ensure this file exists and is correct

if ($conn) {
    echo "Database connection successful!";
} else {
    echo "Database connection failed: " . mysqli_connect_error();
}
?>
