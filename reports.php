<?php
session_start();
include 'config.php';
include 'sidebar.php';
// Ensure only admin can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    echo "Access Denied!";
    exit();
}

// Fetch data for charts
$skills_data = $conn->query("SELECT skill_name, COUNT(*) as count FROM users_skills GROUP BY skill_name");
$training_data = $conn->query("SELECT title, COUNT(*) as count FROM trainings_attendance GROUP BY title");

// Convert data to arrays
$skills = [];
$skills_count = [];
while ($row = $skills_data->fetch_assoc()) {
    $skills[] = $row['skill_name'];
    $skills_count[] = $row['count'];
}

$training = [];
$training_count = [];
while ($row = $training_data->fetch_assoc()) {
    $training[] = $row['title'];
    $training_count[] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports</title>
    <link rel="stylesheet" href="admin-style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<!-- Sidebar -->
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>

<!-- Main Content -->
<div class="main-content">
    <h2>Training & Skills Report</h2>

    <div class="chart-container">
        <canvas id="barChart"></canvas>
    </div>

    <div class="chart-container">
        <canvas id="pieChart"></canvas>
    </div>

    <div class="chart-container">
        <canvas id="lineChart"></canvas>
    </div>
</div>

<script>
    // Bar Chart (Skills)
    const barCtx = document.getElementById('barChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($skills) ?>,
            datasets: [{
                label: 'Skill Distribution',
                data: <?= json_encode($skills_count) ?>,
                backgroundColor: 'rgba(54, 162, 235, 0.7)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            animation: {
                duration: 2000
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Pie Chart (Training)
    const pieCtx = document.getElementById('pieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: <?= json_encode($training) ?>,
            datasets: [{
                data: <?= json_encode($training_count) ?>,
                backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0'],
            }]
        },
        options: {
            responsive: true,
            animation: {
                duration: 2000
            }
        }
    });

    // Line Chart (Training Trends)
    const lineCtx = document.getElementById('lineChart').getContext('2d');
    new Chart(lineCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($training) ?>,
            datasets: [{
                label: 'Training Participation Over Time',
                data: <?= json_encode($training_count) ?>,
                borderColor: '#28a745',
                fill: false
            }]
        },
        options: {
            responsive: true,
            animation: {
                duration: 2000
            }
        }
    });
</script>
<script>
        function toggleSidebar() {
            document.querySelector(".sidebar").classList.toggle("collapsed");
            document.querySelector(".main-content").classList.toggle("expanded");
        }
    </script>
</body>
</html>
