<?php
session_start();
include 'config.php';

// Ensure only HR can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'HR') {
    echo "Access Denied!";
    exit();
}

$hr_id = $_SESSION['user_id']; // HR's User ID

// Fetch training programs with average ratings
$query = "SELECT 
    tp.Training_ID,
    tp.Program_Name,
    tp.Description,
    COUNT(tf.feedback_id) as feedback_count,
    ROUND(AVG(tf.rating), 1) as average_rating,
    MIN(tf.feedback_date) as first_feedback,
    MAX(tf.feedback_date) as latest_feedback
FROM training_programs tp
LEFT JOIN training_feedback tf ON tp.Training_ID = tf.training_id
GROUP BY tp.Training_ID, tp.Program_Name, tp.Description
ORDER BY average_rating DESC, feedback_count DESC";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Feedback Analysis</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'hr_sidebar.php'; ?>

    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>

    <div class="main-content">
        <h2><i class="fas fa-chart-bar"></i> Course Feedback Analysis</h2>

        <!-- Feedback Summary Cards -->
        <div class="summary-cards">
            <div class="card">
                <i class="fas fa-star"></i>
                <h3>Average Rating</h3>
                <p class="number"><?php 
                    $avg_query = "SELECT ROUND(AVG(rating), 1) as overall_avg FROM training_feedback";
                    $avg_result = $conn->query($avg_query);
                    echo $avg_result->fetch_assoc()['overall_avg'] ?? '0.0';
                ?></p>
            </div>
            <div class="card">
                <i class="fas fa-comments"></i>
                <h3>Total Feedback</h3>
                <p class="number"><?php 
                    $count_query = "SELECT COUNT(*) as total FROM training_feedback";
                    $count_result = $conn->query($count_query);
                    echo $count_result->fetch_assoc()['total'] ?? '0';
                ?></p>
            </div>
            <div class="card">
                <i class="fas fa-graduation-cap"></i>
                <h3>Active Courses</h3>
                <p class="number"><?php 
                    $courses_query = "SELECT COUNT(DISTINCT training_id) as courses FROM training_feedback";
                    $courses_result = $conn->query($courses_query);
                    echo $courses_result->fetch_assoc()['courses'] ?? '0';
                ?></p>
            </div>
        </div>

        <!-- Course Feedback Table -->
        <div class="table-container">
            <h3>Course Feedback Overview</h3>
            <table>
                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>Description</th>
                        <th>Average Rating</th>
                        <th>Feedback Count</th>
                        <th>Latest Feedback</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['Program_Name']) ?></td>
                            <td><?= htmlspecialchars($row['Description']) ?></td>
                            <td>
                                <div class="rating-display">
                                    <?php
                                    $rating = $row['average_rating'] ?? 0;
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= $rating) {
                                            echo '<i class="fas fa-star"></i>';
                                        } elseif ($i - 0.5 <= $rating) {
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                    ?>
                                    <span class="rating-number"><?= number_format($rating, 1) ?></span>
                                </div>
                            </td>
                            <td><?= $row['feedback_count'] ?></td>
                            <td><?= $row['latest_feedback'] ? date('M d, Y', strtotime($row['latest_feedback'])) : 'No feedback' ?></td>
                            <td>
                                <button class="btn view-btn" onclick="viewFeedback(<?= $row['Training_ID'] ?>)">
                                    <i class="fas fa-eye"></i> View Details
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Feedback Modal -->
    <div id="feedbackModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Course Feedback Details</h3>
            <div id="feedbackDetails"></div>
        </div>
    </div>

    <script>
    function toggleSidebar() {
        document.querySelector(".sidebar").classList.toggle("collapsed");
        document.querySelector(".main-content").classList.toggle("expanded");
    }

    // Modal functionality
    const modal = document.getElementById('feedbackModal');
    const closeBtn = document.querySelector('.close');

    function viewFeedback(trainingId) {
        fetch(`get_course_feedback.php?training_id=${trainingId}`)
            .then(response => response.json())
            .then(data => {
                const feedbackHtml = data.map(feedback => `
                    <div class="feedback-item">
                        <div class="feedback-header">
                            <div class="rating">
                                ${Array(5).fill().map((_, i) => 
                                    `<i class="fas fa-star ${i < feedback.rating ? 'active' : ''}"></i>`
                                ).join('')}
                            </div>
                            <span class="date">${new Date(feedback.feedback_date).toLocaleDateString()}</span>
                        </div>
                        <p class="comment">${feedback.comment}</p>
                    </div>
                `).join('');
                
                document.getElementById('feedbackDetails').innerHTML = feedbackHtml;
                modal.style.display = "block";
            });
    }

    closeBtn.onclick = function() {
        modal.style.display = "none";
    }

    window.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
    </script>

    <style>
    /* Summary Cards */
    .summary-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        text-align: center;
    }

    .card i {
        font-size: 2em;
        color: #3498db;
        margin-bottom: 10px;
    }

    .card h3 {
        margin: 10px 0;
        color: #2c3e50;
    }

    .card .number {
        font-size: 1.5em;
        font-weight: bold;
        color: #2c3e50;
    }

    /* Rating Display */
    .rating-display {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .rating-display i {
        color: #ffc107;
    }

    .rating-number {
        margin-left: 5px;
        font-weight: bold;
        color: #2c3e50;
    }

    /* Feedback Modal */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }

    .modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 20px;
        border-radius: 10px;
        width: 80%;
        max-width: 800px;
        max-height: 80vh;
        overflow-y: auto;
    }

    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .close:hover {
        color: black;
    }

    /* Feedback Items */
    .feedback-item {
        background: #f8f9fa;
        padding: 15px;
        margin-bottom: 15px;
        border-radius: 8px;
        border-left: 4px solid #3498db;
    }

    .feedback-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }

    .rating i {
        color: #ffc107;
    }

    .rating i.active {
        color: #ffc107;
    }

    .date {
        color: #6c757d;
        font-size: 0.9em;
    }

    .comment {
        color: #2c3e50;
        line-height: 1.5;
    }

    /* View Button */
    .view-btn {
        background: #3498db;
        color: white;
        padding: 8px 15px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        transition: background-color 0.3s;
    }

    .view-btn:hover {
        background: #2980b9;
    }

    @media (max-width: 768px) {
        .summary-cards {
            grid-template-columns: 1fr;
        }

        .modal-content {
            width: 95%;
            margin: 10% auto;
        }
    }
    </style>
</body>
</html>
