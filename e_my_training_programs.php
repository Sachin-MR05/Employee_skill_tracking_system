<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'config.php';

// Check if user is logged in and redirect if not
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Mark attendance if form submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['training_id'])) {
    $training_id = $_POST['training_id'];

    // Check if attendance already marked today
    $check_query = "SELECT COUNT(*) AS attendance_count FROM attendance 
                    WHERE user_id = ? AND training_id = ? AND DATE(attendance_date) = CURDATE()";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("ii", $user_id, $training_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $attendance_count = $check_result->fetch_assoc()['attendance_count'];
    $check_stmt->close();

    if ($attendance_count > 0) {
        $message = "You have already marked attendance today.";
        $message_type = "warning";
    } else {
        // Insert attendance record
        $insert_query = "INSERT INTO attendance (user_id, training_id, attendance_date, status) 
                         VALUES (?, ?, CURDATE(), 'Present')";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("ii", $user_id, $training_id);

        if ($insert_stmt->execute()) {
            $message = "Attendance marked successfully!";
            $message_type = "success";
        } else {
            $message = "Error marking attendance: " . $conn->error;
            $message_type = "error";
        }
        $insert_stmt->close();
    }
}

// Fetch enrolled training programs with attendance percentage
$query = "SELECT tp.Training_ID as training_id, tp.Program_Name as program_name, 
          tp.Description as description, tp.skills, tp.Start_Date as start_date, tp.End_Date as end_date,
          (SELECT COUNT(*) FROM attendance 
           WHERE user_id = ? AND training_id = tp.Training_ID AND status = 'Present') as days_attended,
          (DATEDIFF(tp.End_Date, tp.Start_Date) + 1) as total_days,
          IFNULL(ROUND((SELECT COUNT(*) FROM attendance 
                        WHERE user_id = ? AND training_id = tp.Training_ID AND status = 'Present') / 
                       (DATEDIFF(tp.End_Date, tp.Start_Date) + 1) * 100, 2), 0) as attendance_percentage,
          CASE WHEN CURDATE() > tp.End_Date THEN 'Completed'
               WHEN CURDATE() < tp.Start_Date THEN 'Upcoming'
               ELSE 'In Progress' END as status
          FROM enrollments e
          JOIN training_programs tp ON e.training_id = tp.Training_ID
          WHERE e.user_id = ?
          ORDER BY tp.Start_Date DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

$trainings = [];
while ($row = $result->fetch_assoc()) {
    $trainings[] = $row;
}

// Get training summary counts
$count_query = "SELECT 
    COUNT(*) as enrolled, 
    SUM(CASE WHEN CURDATE() > tp.End_Date THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN CURDATE() BETWEEN tp.Start_Date AND tp.End_Date THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN CURDATE() < tp.Start_Date THEN 1 ELSE 0 END) as upcoming
    FROM enrollments e
    JOIN training_programs tp ON e.training_id = tp.Training_ID
    WHERE e.user_id = ?";

$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$counts = $count_result->fetch_assoc();

$enrolled = $counts['enrolled'] ?? 0;
$completed = $counts['completed'] ?? 0;
$in_progress = $counts['in_progress'] ?? 0;
$upcoming = $counts['upcoming'] ?? 0;

$stmt->close();
$count_stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Training Programs</title>
    <link rel="stylesheet" href="e_css.php">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
</head>
<body>
    <?php include "e_sidebar.php"; ?>

    <div class="main-content">
        <h1 class="page-title"><i class="fas fa-graduation-cap"></i> My Training Programs</h1>
        
        <?php if (isset($message)): ?>
        <div class="notification <?php echo $message_type; ?>">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <div class="dashboard-container">
            <!-- Summary Cards -->
            <div class="card">
                <h3><i class="fas fa-chart-pie"></i> Training Summary</h3>
                <div class="chart-container" style="position: relative; height: 200px; width: 100%;">
                    <canvas id="trainingChart"></canvas>
                </div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <span class="stat-value"><?php echo $enrolled; ?></span>
                        <span class="stat-label">Enrolled</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-value"><?php echo $in_progress; ?></span>
                        <span class="stat-label">In Progress</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-value"><?php echo $completed; ?></span>
                        <span class="stat-label">Completed</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-value"><?php echo $upcoming; ?></span>
                        <span class="stat-label">Upcoming</span>
                    </div>
                </div>
            </div>

            <!-- Training Programs List -->
            <div class="card full-width">
                <h3><i class="fas fa-list"></i> My Training Programs</h3>
                
                <?php if (empty($trainings)): ?>
                <p class="no-data">You are not enrolled in any training programs yet.</p>
                <?php else: ?>
                <div class="training-list">
                    <?php foreach ($trainings as $training): ?>
                    <div class="training-card <?php echo strtolower($training['status']); ?>">
                        <div class="training-header">
                            <h3><?php echo htmlspecialchars($training['program_name']); ?></h3>
                            <span class="badge <?php echo strtolower($training['status']); ?>"><?php echo $training['status']; ?></span>
                        </div>
                        
                        <div class="training-details">
                            <div class="training-info">
                                <p><i class="fas fa-book"></i> <strong>Description:</strong> <?php echo htmlspecialchars($training['description']); ?></p>
                                <p><i class="fas fa-certificate"></i> <strong>Skills:</strong> <?php echo htmlspecialchars($training['skills']); ?></p>
                                <p><i class="fas fa-calendar-alt"></i> <strong>Duration:</strong> <?php echo date('M d, Y', strtotime($training['start_date'])); ?> - <?php echo date('M d, Y', strtotime($training['end_date'])); ?></p>
                                <p><i class="fas fa-check-circle"></i> <strong>Attendance:</strong> <?php echo $training['days_attended']; ?> / <?php echo $training['total_days']; ?> days (<?php echo $training['attendance_percentage']; ?>%)</p>
                                
                                <?php if ($training['attendance_percentage'] == 100): ?>
                                <p class="certification-eligible"><i class="fas fa-award"></i> <strong>Certification:</strong> Eligible (100% Attendance Achieved!)</p>
                                <?php elseif ($training['attendance_percentage'] >= 70 && $training['status'] == 'Completed'): ?>
                                <p class="certification-eligible"><i class="fas fa-award"></i> <strong>Certification:</strong> Eligible</p>
                                <?php elseif ($training['status'] == 'Completed'): ?>
                                <p class="certification-not-eligible"><i class="fas fa-exclamation-triangle"></i> <strong>Certification:</strong> Not eligible (minimum 70% attendance required)</p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="training-chart">
                                <canvas class="attendance-chart" id="chart-<?php echo $training['training_id']; ?>" 
                                        data-percentage="<?php echo $training['attendance_percentage']; ?>"
                                        data-id="<?php echo $training['training_id']; ?>"></canvas>
                            </div>
                        </div>
                        
                        <div class="training-actions">
                            <?php if ($training['status'] == 'In Progress'): ?>
                            <a href="start_program.php?training_id=<?php echo $training['training_id']; ?>" class="btn primary">
                                <i class="fas fa-play"></i> Start Class
                            </a>
                            <?php endif; ?>
                            
                            <?php if ($training['attendance_percentage'] == 100 || ($training['attendance_percentage'] >= 70 && $training['status'] == 'Completed')): ?>
                            <a href="download_certificate.php?training_id=<?php echo $training['training_id']; ?>" class="btn success">
                                <i class="fas fa-download"></i> Download Certificate
                            </a>
                            <?php endif; ?>
                            
                            <button class="btn info toggle-feedback" data-id="<?php echo $training['training_id']; ?>">
                                <i class="fas fa-star"></i> Give Feedback
                            </button>
                        </div>
                        
                        <div class="feedback-section" id="feedback-section-<?php echo $training['training_id']; ?>" style="display:none;">
                            <form class="feedback-form" action="submit_feedback.php" method="POST">
                                <input type="hidden" name="training_id" value="<?php echo $training['training_id']; ?>">
                                
                                <div class="rating-container">
                                    <label>Rating:</label>
                                    <div class="star-rating">
                                        <?php for($i = 5; $i >= 1; $i--): ?>
                                        <input type="radio" id="star<?php echo $i; ?>-<?php echo $training['training_id']; ?>" name="rating" value="<?php echo $i; ?>" required>
                                        <label for="star<?php echo $i; ?>-<?php echo $training['training_id']; ?>"><i class="fas fa-star"></i></label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                
                                <div class="comment-container">
                                    <label for="comment-<?php echo $training['training_id']; ?>">Your Feedback:</label>
                                    <textarea id="comment-<?php echo $training['training_id']; ?>" name="comment" class="feedback-input" placeholder="Share your experience with this training program..." required></textarea>
                                </div>
                                
                                <button type="submit" class="btn primary submit-feedback">
                                    <i class="fas fa-paper-plane"></i> Submit Feedback
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        // Initialize donut chart for training summary
        const ctx = document.getElementById('trainingChart').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Completed', 'In Progress', 'Upcoming'],
                datasets: [{
                    data: [<?php echo $completed; ?>, <?php echo $in_progress; ?>, <?php echo $upcoming; ?>],
                    backgroundColor: ['#28a745', '#ffc107', '#17a2b8']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
        
        // Initialize attendance charts for each training
        document.querySelectorAll('.attendance-chart').forEach(function(canvas) {
            const percentage = parseFloat(canvas.getAttribute('data-percentage'));
            const ctx = canvas.getContext('2d');
            
            let color = '#dc3545'; // Red for low attendance
            if (percentage >= 70) color = '#28a745'; // Green for good attendance
            else if (percentage >= 50) color = '#ffc107'; // Yellow for medium attendance
            
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Attended', 'Missed'],
                    datasets: [{
                        data: [percentage, 100 - percentage],
                        backgroundColor: [color, '#f1f1f1']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + context.raw + '%';
                                }
                            }
                        }
                    }
                }
            });
            
            // Add percentage text in center
            ctx.font = 'bold 16px Arial';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = color;
            ctx.fillText(percentage + '%', canvas.width / 2, canvas.height / 2);
        });
        
        // Toggle feedback section
        document.querySelectorAll('.toggle-feedback').forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const section = document.getElementById('feedback-section-' + id);
                if (section.style.display === 'none') {
                    section.style.display = 'block';
                } else {
                    section.style.display = 'none';
                }
            });
        });
        
        // Star rating hover effect
        document.querySelectorAll('.star-rating').forEach(container => {
            const stars = container.querySelectorAll('input[type="radio"]');
            const labels = container.querySelectorAll('label');
            
            labels.forEach((label, index) => {
                label.addEventListener('mouseover', () => {
                    for(let i = 0; i <= index; i++) {
                        labels[i].style.color = '#ffc107';
                    }
                });
                
                label.addEventListener('mouseout', () => {
                    const checkedStar = container.querySelector('input[type="radio"]:checked');
                    if(checkedStar) {
                        const checkedIndex = Array.from(stars).indexOf(checkedStar);
                        labels.forEach((l, i) => {
                            l.style.color = i <= checkedIndex ? '#ffc107' : '#ccc';
                        });
                    } else {
                        labels.forEach(l => l.style.color = '#ccc');
                    }
                });
            });
            
            stars.forEach((star, index) => {
                star.addEventListener('change', () => {
                    labels.forEach((l, i) => {
                        l.style.color = i <= index ? '#ffc107' : '#ccc';
                    });
                });
            });
        });
    });
    
    function showNotification(message, type) {
        // Create notification container if it doesn't exist
        let container = document.getElementById('notification-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'notification-container';
            document.body.appendChild(container);
        }
        
        // Create notification element
        const notification = document.createElement('div');
        notification.className = 'notification ' + type;
        notification.textContent = message;
        
        container.appendChild(notification);
        
        // Remove after delay
        setTimeout(() => {
            container.removeChild(notification);
        }, 5000);
    }
    </script>

    <style>
    /* Additional styles specific to this page */
    .page-title {
        margin-bottom: 20px;
        color: #2c3e50;
        font-size: 24px;
    }
    
    .page-title i {
        margin-right: 10px;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        margin-top: 15px;
    }
    
    .stat-card {
        background: #f8f9fa;
        border-radius: 5px;
        padding: 10px;
        text-align: center;
    }
    
    .stat-value {
        font-size: 24px;
        font-weight: bold;
        color: #2c3e50;
        display: block;
    }
    
    .stat-label {
        font-size: 14px;
        color: #7f8c8d;
    }
    
    .training-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    
    .training-card {
        background: white;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    
    .training-card.completed {
        border-left: 4px solid #28a745;
    }
    
    .training-card.in.progress {
        border-left: 4px solid #ffc107;
    }
    
    .training-card.upcoming {
        border-left: 4px solid #17a2b8;
    }
    
    .training-header {
        padding: 15px;
        background: #f8f9fa;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .training-header h3 {
        margin: 0;
        color: #2c3e50;
    }
    
    .badge {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        color: white;
    }
    
    .badge.completed {
        background: #28a745;
    }
    
    .badge.in.progress {
        background: #ffc107;
        color: #333;
    }
    
    .badge.upcoming {
        background: #17a2b8;
    }
    
    .training-details {
        padding: 15px;
        display: flex;
        flex-wrap: wrap;
    }
    
    .training-info {
        flex: 3;
        min-width: 300px;
    }
    
    .training-info p {
        margin: 10px 0;
        line-height: 1.5;
    }
    
    .training-info p i {
        width: 20px;
        text-align: center;
        margin-right: 5px;
        color: #3498db;
    }
    
    .training-chart {
        flex: 1;
        min-width: 150px;
        display: flex;
        justify-content: center;
        align-items: center;
    }
    
    .attendance-chart {
        width: 150px !important;
        height: 150px !important;
    }
    
    .training-actions {
        display: flex;
        gap: 12px;
        padding: 15px;
        border-top: 1px solid #f1f1f1;
        flex-wrap: wrap;
        justify-content: flex-start;
        align-items: center;
    }
    
    .feedback-section {
        padding: 20px;
        background: #f8f9fa;
        border-top: 1px solid #dee2e6;
    }
    
    .feedback-form {
        max-width: 600px;
        margin: 0 auto;
    }
    
    .rating-container {
        margin-bottom: 20px;
    }
    
    .star-rating {
        display: inline-flex;
        flex-direction: row-reverse;
        gap: 5px;
    }
    
    .star-rating input {
        display: none;
    }
    
    .star-rating label {
        cursor: pointer;
        font-size: 24px;
        color: #ccc;
        transition: color 0.2s ease;
    }
    
    .star-rating label:hover,
    .star-rating label:hover ~ label,
    .star-rating input:checked ~ label {
        color: #ffc107;
    }
    
    .comment-container {
        margin-bottom: 20px;
    }
    
    .feedback-input {
        width: 100%;
        min-height: 100px;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 4px;
        resize: vertical;
        font-family: inherit;
    }
    
    .submit-feedback {
        width: 100%;
        padding: 12px;
        font-size: 16px;
    }
    
    .certification-eligible {
        color: #28a745;
        font-weight: bold;
    }
    
    .certification-not-eligible {
        color: #dc3545;
    }
    
    .no-data {
        padding: 20px;
        text-align: center;
        color: #7f8c8d;
    }
    
    .full-width {
        grid-column: 1 / -1;
    }
    
    #notification-container {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 1000;
    }
    
    .notification {
        padding: 15px 20px;
        margin-bottom: 10px;
        border-radius: 4px;
        color: white;
        width: 300px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        animation: fadeIn 0.3s ease;
    }
    
    .notification.success {
        background: #28a745;
    }
    
    .notification.error {
        background: #dc3545;
    }
    
    .notification.warning {
        background: #ffc107;
        color: #333;
    }
    
    .notification.info {
        background: #17a2b8;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .training-details {
            flex-direction: column;
        }
        
        .training-chart {
            margin-top: 20px;
        }
        
        .training-actions {
            flex-direction: column;
            align-items: stretch;
        }
        
        .btn {
            width: 100%;
            justify-content: center;
        }
    }
    
    /* Button Styles */
    .btn {
        padding: 10px 20px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        font-size: 14px;
    }
    
    .btn i {
        font-size: 16px;
    }
    
    /* Download Certificate Button */
    .btn.success {
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
        box-shadow: 0 2px 5px rgba(40, 167, 69, 0.2);
    }
    
    .btn.success:hover {
        background: linear-gradient(135deg, #218838, #1ba87e);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
    }
    
    .btn.success:active {
        transform: translateY(0);
        box-shadow: 0 2px 3px rgba(40, 167, 69, 0.2);
    }
    
    /* Feedback Button */
    .btn.info {
        background: linear-gradient(135deg, #17a2b8, #138496);
        color: white;
        box-shadow: 0 2px 5px rgba(23, 162, 184, 0.2);
    }
    
    .btn.info:hover {
        background: linear-gradient(135deg, #138496, #0f6674);
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(23, 162, 184, 0.3);
    }
    
    .btn.info:active {
        transform: translateY(0);
        box-shadow: 0 2px 3px rgba(23, 162, 184, 0.2);
    }
    </style>
</body>
</html>