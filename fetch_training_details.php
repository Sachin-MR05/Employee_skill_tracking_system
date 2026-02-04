<?php
require_once "config.php";

if (isset($_POST['training_id'])) {
    $training_id = $_POST['training_id'];

    $query = "SELECT * FROM training WHERE Training_ID = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $training_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode($result->fetch_assoc());
    } else {
        echo json_encode(["error" => "Training details not found"]);
    }
}
?>
