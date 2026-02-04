<?php
require_once 'config.php';

// Function to check if a table exists
function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result->num_rows > 0;
}

// Function to get table structure
function getTableStructure($conn, $tableName) {
    $result = $conn->query("DESCRIBE $tableName");
    $structure = [];
    while ($row = $result->fetch_assoc()) {
        $structure[] = $row;
    }
    return $structure;
}

// Check if training_programs table exists
if (!tableExists($conn, 'training_programs')) {
    echo "Creating training_programs table...\n";
    
    $sql = "CREATE TABLE training_programs (
        Training_ID INT AUTO_INCREMENT PRIMARY KEY,
        Program_Name VARCHAR(255) NOT NULL,
        Description TEXT,
        Start_Date DATE NOT NULL,
        End_Date DATE NOT NULL,
        skills TEXT,
        creator_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "Table training_programs created successfully\n";
    } else {
        echo "Error creating table: " . $conn->error . "\n";
    }
} else {
    echo "Table training_programs exists. Structure:\n";
    $structure = getTableStructure($conn, 'training_programs');
    print_r($structure);
}

// Check if training_skills table exists
if (!tableExists($conn, 'training_skills')) {
    echo "Creating training_skills table...\n";
    
    $sql = "CREATE TABLE training_skills (
        id INT AUTO_INCREMENT PRIMARY KEY,
        training_id INT NOT NULL,
        skill_name VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (training_id) REFERENCES training_programs(Training_ID) ON DELETE CASCADE
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "Table training_skills created successfully\n";
    } else {
        echo "Error creating table: " . $conn->error . "\n";
    }
} else {
    echo "Table training_skills exists. Structure:\n";
    $structure = getTableStructure($conn, 'training_skills');
    print_r($structure);
}

// Check if training_videos table exists
if (!tableExists($conn, 'training_videos')) {
    echo "Creating training_videos table...\n";
    
    $sql = "CREATE TABLE training_videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        training_id INT NOT NULL,
        day_number INT NOT NULL,
        training_date DATE NOT NULL,
        video_filename VARCHAR(255) NOT NULL,
        video_title VARCHAR(255),
        video_description TEXT,
        upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (training_id) REFERENCES training_programs(Training_ID) ON DELETE CASCADE
    )";
    
    if ($conn->query($sql) === TRUE) {
        echo "Table training_videos created successfully\n";
    } else {
        echo "Error creating table: " . $conn->error . "\n";
    }
} else {
    echo "Table training_videos exists. Structure:\n";
    $structure = getTableStructure($conn, 'training_videos');
    print_r($structure);
}

// Test database connection
$test_query = "SELECT 1";
if ($conn->query($test_query) === TRUE) {
    echo "Database connection is working properly\n";
} else {
    echo "Database connection test failed: " . $conn->error . "\n";
}

$conn->close();
?> 