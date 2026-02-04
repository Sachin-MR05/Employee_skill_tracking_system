<?php
require_once "config.php";
session_start();
include 'e_sidebar.php'; 
$user_id = $_SESSION['user_id']; // Get logged-in user ID
$filter = isset($_GET['filter']) ? $_GET['filter'] : "all"; // Default filter: all

// Get current date
$current_date = date('Y-m-d');

// SQL Query Based on Filter
$query = "SELECT * FROM training_programs";
if ($filter == "ongoing") {
    $query .= " WHERE Start_Date <= '$current_date' AND End_Date >= '$current_date'";
} elseif ($filter == "completed") {
    $query .= " WHERE End_Date < '$current_date'";
} elseif ($filter == "upcoming") {
    $query .= " WHERE Start_Date > '$current_date'";
}

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Programs</title>
    <link rel="stylesheet" href="e_css.php">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<div class="container">
    <h2>Training Programs</h2>

    <!-- Filter Buttons -->
    <div class="filter-buttons">
        <button onclick="filterPrograms('all')">All</button>
        <button onclick="filterPrograms('ongoing')">Ongoing</button>
        <button onclick="filterPrograms('completed')">Completed</button>
        <button onclick="filterPrograms('upcoming')">Upcoming</button>
    </div>

    <table>
        <thead>
            <tr>
                <th>Program Name</th>
                <th>Description</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Skills</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($result->num_rows > 0): ?>
                <?php while ($training = $result->fetch_assoc()): ?>
                    <?php
                        $start_date = $training['Start_Date'];
                        $end_date = $training['End_Date'];

                        // Calculate the difference in days
                        $days_since_start = (strtotime($current_date) - strtotime($start_date)) / (60 * 60 * 24);
                        
                        // Check if the user is already enrolled in this training
                        $training_id = $training['Training_ID'];
                        $check_enrollment_query = $conn->prepare("
                            SELECT * FROM course_completion 
                            WHERE user_id = ? AND training_id = ?
                        ");
                        $check_enrollment_query->bind_param("ii", $user_id, $training_id);
                        $check_enrollment_query->execute();
                        $enrollment_result = $check_enrollment_query->get_result();
                        $is_enrolled = $enrollment_result->num_rows > 0;
                        
                        // Enrollment conditions
                        $enroll_status = "";
                        if ($current_date > $end_date) {
                            $enroll_status = "completed";
                        } elseif ($days_since_start > 2) {
                            $enroll_status = "closed";
                        } elseif ($days_since_start >= 0 && $days_since_start <= 2) {
                            $enroll_status = "open";
                        } elseif ($days_since_start < 0) {
                            $enroll_status = "upcoming";
                        }
                    ?>
                    <tr class="training-row" onclick="showDetails(<?php echo $training['Training_ID']; ?>)">
                        <td><?php echo $training['Program_Name']; ?></td>
                        <td><?php echo $training['Description']; ?></td>
                        <td><?php echo $training['Start_Date']; ?></td>
                        <td><?php echo $training['End_Date']; ?></td>
                        <td><?php echo $training['skills']; ?></td>
                        <td>
                            <button class="enroll-btn" data-training-id="<?php echo $training['Training_ID']; ?>" data-enroll-status="<?php echo $enroll_status; ?>" data-enrolled="<?php echo $is_enrolled ? 'yes' : 'no'; ?>">
                                Enroll
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="color:red;">No training programs available!</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function filterPrograms(filter) {
    window.location.href = "e_training_programs.php?filter=" + filter;
}

$(document).ready(function() {
    $(".enroll-btn").click(function(event) {
        event.stopPropagation(); // Prevent row click event

        var trainingId = $(this).data("training-id");
        var enrollStatus = $(this).data("enroll-status");
        var isEnrolled = $(this).data("enrolled");

        if (isEnrolled === "yes") {
            alert("You are already enrolled in this program!");
            return;
        }

        if (enrollStatus === "completed") {
            alert("This course has been completed.");
        } else if (enrollStatus === "closed") {
            alert("Enrollment is closed for this course.");
        } else if (enrollStatus === "open") {
            $.ajax({
                url: "enroll_training.php",
                type: "POST",
                data: { training_id: trainingId, user_id: <?php echo $user_id; ?> },
                success: function(response) {
                    if (response.includes("already enrolled")) {
                        alert("You are already enrolled in this program!");
                    } else {
                        alert(response);
                        location.reload(); // Refresh to update enrollment status
                    }
                }
            });
        } else if (enrollStatus === "upcoming") {
            $.ajax({
                url: "save_enrollment.php",
                type: "POST",
                data: { training_id: trainingId, user_id: <?php echo $user_id; ?> },
                success: function(response) {
                    if (response.includes("already enrolled")) {
                        alert("You are already enrolled in this program!");
                    } else {
                        alert("Your details are saved. Wait for the course to start.");
                        location.reload(); // Refresh to update enrollment status
                    }
                }
            });
        }
    });
});
</script>
<style>
    

/* General Styles */
body {
    margin: 0;
    font-family: Arial, sans-serif;
    display: flex;
    background: #f4f4f4;
}

/* Sidebar Styles */
.sidebar {
    width: 250px;
    height: 100vh;
    background: #2C3E50;
    color: white;
    position: fixed;
    left: 0;
    top: 0;
    transition: width 0.3s ease-in-out;
}

.sidebar .logo {
    padding: 15px;
    text-align: center;
    font-size: 20px;
    background: #1A252F;
}

.sidebar ul {
    list-style: none;
    padding: 0;
}

.sidebar ul li {
    padding: 12px 20px;
    transition: background 0.3s ease-in-out;
}

.sidebar ul li:hover, 
.sidebar ul li:active {
    background: #34495E;
}

.sidebar ul li a {
    text-decoration: none;
    color: white;
    display: flex;
    align-items: center;
}

.sidebar ul li i {
    margin-right: 10px;
}

/* Hover & Touch Effects */
.sidebar:hover {
    width: 280px;
}

.sidebar.touch-active {
    width: 280px;
}

/* Toggle Button */
.toggle-sidebar {
    position: absolute;
    top: 10px;
    left: 260px;
    font-size: 20px;
    background: none;
    border: none;
    cursor: pointer;
}

/* Main Content */
.main-content {
    margin-left: 250px;
    padding: 20px;
    transition: margin-left 0.3s ease-in-out;
}

.sidebar.collapsed {
    width: 80px;
}

.sidebar.collapsed .menu li a {
    display: none;
}

.main-content.expanded {
    margin-left: 80px;
}

/* Mobile Responsiveness */
@media screen and (max-width: 768px) {
    .sidebar {
        width: 80px;
    }
    .sidebar:hover, .sidebar.touch-active {
        width: 250px;
    }
    .main-content {
        margin-left: 80px;
    }
}
/* Employee Profile Styling */
.profile-container {
    width: 60%;
    margin: auto;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    animation: fadeIn 0.5s ease-in-out;
}

.profile-header {
    text-align: center;
    margin-bottom: 20px;
    position: relative;
}

.profile-header img {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    border: 4px solid #3498db;
    transition: transform 0.3s ease-in-out;
}

.profile-header img:hover {
    transform: scale(1.1);
}

.profile-header h2 {
    margin-top: 10px;
    color: #2c3e50;
}

.profile-header p {
    color: #7f8c8d;
}

.profile-form label {
    font-weight: bold;
    display: block;
    margin-top: 10px;
    color: #34495e;
    transition: transform 0.3s ease-in-out;
}

.profile-form input {
    width: 100%;
    padding: 10px;
    margin-top: 5px;
    border: 1px solid #ccc;
    border-radius: 5px;
    transition: box-shadow 0.3s ease-in-out;
}

.profile-form input:focus {
    box-shadow: 0 0 10px rgba(52, 152, 219, 0.5);
    outline: none;
}

.update-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 10px;
    width: 100%;
    margin-top: 15px;
    cursor: pointer;
    border-radius: 5px;
    transition: background 0.3s ease-in-out, transform 0.2s;
}

.update-btn:hover {
    background: #2980b9;
    transform: scale(1.05);
}

/* Animations */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
/* Profile Page Styles */
.profile-title {
    text-align: center;
    font-size: 24px;
    color: #444;
    margin-top: 20px;
}

.profile-card {
    max-width: 600px;
    margin: 20px auto;
    padding: 20px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    transition: transform 0.3s ease-in-out, box-shadow 0.3s;
}

.profile-card:hover {
    transform: scale(1.05);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.3);
}

.profile-table {
    width: 100%;
    border-collapse: collapse;
}

.profile-table td {
    padding: 10px;
    border-bottom: 1px solid #ddd;
}

.edit-btn {
    display: block;
    width: 100%;
    padding: 10px;
    margin-top: 15px;
    background: #007BFF;
    color: #fff;
    font-size: 16px;
    text-align: center;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.3s ease-in-out;
}

.edit-btn:hover {
    background: #0056b3;
}

/* Animations */
.animate-profile {
    opacity: 0;
    transform: translateY(20px);
    animation: fadeInUp 0.5s ease-out forwards;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
/* Container Styling */
.container {
    max-width: 900px;
    margin: auto;
    padding: 20px;
    background: white;
    border-radius: 10px;
    box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
    text-align: center;
}

/* Table Styling */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    animation: fadeIn 1s ease-in-out;
}

th, td {
    padding: 10px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

/* Row Hover Effect */
.training-row:hover {
    background-color: #f9f9f9;
    cursor: pointer;
    transform: scale(1.02);
    transition: 0.3s ease-in-out;
}

/* Filter Buttons */
.filter-buttons button {
    padding: 10px;
    margin: 5px;
    border: none;
    cursor: pointer;
    background: #007bff;
    color: white;
    border-radius: 5px;
}

.filter-buttons button:hover {
    background: #0056b3;
}

/* Enroll Button */
.enroll-btn {
    padding: 8px 12px;
    background: green;
    color: white;
    border: none;
    cursor: pointer;
    border-radius: 5px;
}

.enroll-btn:hover {
    background: darkgreen;
}

/* Popup Styling */
.popup {
    display: none;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.2);
}

.popup-content {
    text-align: center;
}

.close-btn {
    position: absolute;
    top: 10px;
    right: 15px;
    font-size: 20px;
    cursor: pointer;
}

/* Fade In Animation */
@keyframes fadeIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}
.dashboard-container {
    display: flex;
    min-height: 100vh;
}

.e_sidebar {
    width: 250px;
    background-color: #2c3e50;
    color: white;
    padding: 20px;
    position: fixed;
    height: 100%;
}

.main-content {
    margin-left: 260px;
    padding: 20px;
    width: calc(100% );
}

.training-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.training-card {
    background: white;
    padding: 15px;
    border-radius: 10px;
    box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.1);
}
.attendanceChart {
    max-width: 150px;
    max-height: 150px;
    display: block;
    margin: 10px auto;
}
body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f4f4f4;
        }
        h2 {
            text-align: center;
            color: #333;
        }
        .container {
            width: 80%;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
        }
        .skills-list {
            list-style: none;
            padding: 0;
        }
        .skills-list li {
            background: #28a745;
            color: white;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
            text-align: center;
            transition: transform 0.3s;
        }
        .skills-list li:hover {
            transform: scale(1.05);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
        }
        table, th, td {
            border: 1px solid #ddd;
        }
        th, td {
            padding: 10px;
            text-align: center;
        }
        th {
            background: #007bff;
            color: white;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .leaderboard-link {
            text-decoration: none;
            color: #007bff;
            font-weight: bold;
            transition: color 0.3s;
        }
        .leaderboard-link:hover {
            color: #0056b3;
        }
        #employee-details {
            margin-top: 20px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 5px;
            body {
    font-family: Arial, sans-serif;
    margin: 0;
    padding: 0;
    background-color: #f4f4f4;
    display: flex;
}

/* Sidebar */
.sidebar {
    width: 250px;
    background: #343a40;
    color: white;
    position: fixed;
    height: 100vh;
    padding-top: 20px;
    transition: width 0.3s;
}

.sidebar a {
    display: block;
    padding: 10px 20px;
    color: white;
    text-decoration: none;
    border-bottom: 1px solid #555;
}

.sidebar a:hover {
    background: #495057;
}

/* Main content */
.main-content {
    flex: 1;
    margin-left: 250px; /* Adjust for sidebar width */
    padding: 20px;
    transition: margin-left 0.3s;
}

/* Collapsed sidebar */
.sidebar.collapsed {
    width: 60px;
}

.main-content.expanded {
    margin-left: 60px;
}

/* Sidebar Toggle Button */
.sidebar-toggle {
    position: fixed;
    top: 10px;
    left: 260px;
    background: #007bff;
    color: white;
    border: none;
    padding: 8px;
    cursor: pointer;
    transition: left 0.3s;
}

.sidebar.collapsed + .sidebar-toggle {
    left: 70px;
}

/* Table adjustments */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    background: white;
}

th, td {
    padding: 10px;
    text-align: center;
    border: 1px solid #ddd;
}

th {
    background: #007bff;
    color: white;
}

        }
</style>