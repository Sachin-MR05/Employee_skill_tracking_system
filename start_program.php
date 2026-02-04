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
$training_id = isset($_GET['training_id']) ? intval($_GET['training_id']) : 0;

if (!$training_id) {
    header("Location: e_my_training_programs.php");
    exit();
}

// Get training program details
$query = "SELECT tp.*, 
          (SELECT COUNT(*) FROM attendance 
           WHERE user_id = ? AND training_id = tp.Training_ID AND status = 'Present') as days_attended,
          (DATEDIFF(tp.End_Date, tp.Start_Date) + 1) as total_days
          FROM training_programs tp
          WHERE tp.Training_ID = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $user_id, $training_id);
$stmt->execute();
$result = $stmt->get_result();
$training = $result->fetch_assoc();

if (!$training) {
    header("Location: e_my_training_programs.php");
    exit();
}

// Get today's video content
$today = date('Y-m-d');
$video_query = "SELECT * FROM training_videos 
                WHERE training_id = ? AND training_date = ?
                ORDER BY day_number ASC";
$video_stmt = $conn->prepare($video_query);
$video_stmt->bind_param("is", $training_id, $today);
$video_stmt->execute();
$video_result = $video_stmt->get_result();
$today_video = $video_result->fetch_assoc();

// Get all videos for this training
$all_videos_query = "SELECT * FROM training_videos 
                     WHERE training_id = ? 
                     ORDER BY day_number ASC";
$all_videos_stmt = $conn->prepare($all_videos_query);
$all_videos_stmt->bind_param("i", $training_id);
$all_videos_stmt->execute();
$all_videos_result = $all_videos_stmt->get_result();
$all_videos = [];
while ($video = $all_videos_result->fetch_assoc()) {
    $all_videos[] = $video;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Program - <?php echo htmlspecialchars($training['Program_Name']); ?></title>
    <link rel="stylesheet" href="e_css.php">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include "e_sidebar.php"; ?>

    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-play-circle"></i> <?php echo htmlspecialchars($training['Program_Name']); ?></h2>
            <a href="e_my_training_programs.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to My Programs
            </a>
        </div>

        <div class="training-container">
            <!-- Today's Video Section -->
            <div class="video-section">
                <div class="section-header">
                    <h3><i class="fas fa-video"></i> Today's Training</h3>
                    <div class="header-accent"></div>
                </div>
                <?php if ($today_video): ?>
                    <div class="video-player">
                        <div class="video-wrapper">
                            <video id="training-video" controls width="100%">
                                <source src="uploads/training_videos/<?php echo htmlspecialchars($today_video['video_filename']); ?>" type="video/mp4">
                                Your browser does not support the video tag.
                            </video>
                        </div>
                        <div class="video-info">
                            <h4><?php echo htmlspecialchars($today_video['video_title']); ?></h4>
                            <p><?php echo htmlspecialchars($today_video['video_description']); ?></p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-video">
                        <div class="no-video-icon">
                            <i class="fas fa-calendar-times"></i>
                        </div>
                        <h4>No Video Available</h4>
                        <p>No video content available for today.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Course Progress -->
            <div class="progress-section">
                <div class="section-header">
                    <h3><i class="fas fa-chart-line"></i> Course Progress</h3>
                    <div class="header-accent"></div>
                </div>
                <div class="progress-info">
                    <div class="progress-card">
                        <div class="progress-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="progress-details">
                            <span class="label">Days Attended</span>
                            <span class="value"><?php echo $training['days_attended']; ?> / <?php echo $training['total_days']; ?></span>
                        </div>
                    </div>
                    <div class="progress-card">
                        <div class="progress-icon">
                            <i class="fas fa-percentage"></i>
                        </div>
                        <div class="progress-details">
                            <span class="label">Attendance Rate</span>
                            <span class="value"><?php echo round(($training['days_attended'] / $training['total_days']) * 100); ?>%</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo round(($training['days_attended'] / $training['total_days']) * 100); ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Course Content -->
            <div class="content-section">
                <div class="section-header">
                    <h3><i class="fas fa-list"></i> Course Content</h3>
                    <div class="header-accent"></div>
                </div>
                <div class="video-list">
                    <?php foreach ($all_videos as $video): ?>
                        <div class="video-item <?php echo ($video['training_date'] == $today) ? 'active' : ''; ?>">
                            <div class="video-item-icon">
                                <i class="fas fa-play-circle"></i>
                            </div>
                            <div class="video-item-content">
                                <div class="video-item-header">
                                    <span class="day-number">Day <?php echo $video['day_number']; ?></span>
                                    <span class="video-date"><?php echo date('M d, Y', strtotime($video['training_date'])); ?></span>
                                </div>
                                <h4><?php echo htmlspecialchars($video['video_title']); ?></h4>
                                <p><?php echo htmlspecialchars($video['video_description']); ?></p>
                            </div>
                            <?php if ($video['training_date'] == $today): ?>
                                <div class="current-badge">
                                    <i class="fas fa-star"></i>
                                    <span>Current</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <style>
        body {
            background: linear-gradient(135deg,rgb(253, 253, 253) 0%,rgb(241, 241, 241) 100%);
            min-height: 100vh;
        }

        .training-container {
            padding: 20px;
            display: grid;
            gap: 25px;
        }

        .video-section, .progress-section, .content-section {
            background: linear-gradient(145deg, #1e1e1e, #2d2d2d);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
        }

        .section-header {
            position: relative;
            margin-bottom: 20px;
        }

        .section-header h3 {
            color: #ffffff;
            margin: 0;
            font-size: 1.4rem;
            font-weight: 600;
        }

        .section-header h3 i {
            color: #667eea;
            margin-right: 10px;
        }

        .header-accent {
            height: 3px;
            width: 60px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 2px;
            margin-top: 8px;
        }

        .video-player {
            margin-top: 20px;
        }

        .video-wrapper {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.4);
        }

        .video-wrapper video {
            border-radius: 12px;
        }

        .video-info {
            margin-top: 20px;
            padding: 20px;
            background: linear-gradient(145deg, #2a2a2a, #3a3a3a);
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .video-info h4 {
            margin: 0 0 10px 0;
            color: #ffffff;
            font-size: 1.2rem;
        }

        .video-info p {
            margin: 0;
            color: #b0b0b0;
            line-height: 1.6;
        }

        .no-video {
            text-align: center;
            padding: 50px 20px;
            background: linear-gradient(145deg, #2a2a2a, #3a3a3a);
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.1);
        }

        .no-video-icon {
            margin-bottom: 20px;
        }

        .no-video-icon i {
            font-size: 4rem;
            color: #667eea;
            opacity: 0.7;
        }

        .no-video h4 {
            margin: 0 0 10px 0;
            color: #ffffff;
            font-size: 1.3rem;
        }

        .no-video p {
            margin: 0;
            color: #b0b0b0;
        }

        .progress-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .progress-card {
            background: linear-gradient(145deg, #2a2a2a, #3a3a3a);
            padding: 25px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
            position: relative;
            overflow: hidden;
        }

        .progress-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2);
        }

        .progress-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .progress-icon i {
            color: #ffffff;
            font-size: 1.5rem;
        }

        .progress-details {
            flex: 1;
        }

        .progress-details .label {
            display: block;
            color: #b0b0b0;
            font-size: 0.9rem;
            margin-bottom: 5px;
        }

        .progress-details .value {
            display: block;
            font-weight: bold;
            color: #ffffff;
            font-size: 1.3rem;
        }

        .progress-bar {
            height: 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 3px;
            margin-top: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 3px;
            transition: width 0.5s ease;
        }

        .video-list {
            margin-top: 20px;
            display: grid;
            gap: 15px;
        }

        .video-item {
            background: linear-gradient(145deg, #2a2a2a, #3a3a3a);
            border-radius: 12px;
            padding: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 20px;
            position: relative;
            overflow: hidden;
        }

        .video-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 35px rgba(0,0,0,0.4);
        }

        .video-item.active {
            background: linear-gradient(145deg, #1a3a2e, #16423c);
            border-color: #28a745;
        }

        .video-item.active::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 4px;
            background: linear-gradient(135deg, #28a745, #20c997);
        }

        .video-item-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .video-item.active .video-item-icon {
            background: linear-gradient(135deg, #28a745, #20c997);
        }

        .video-item-icon i {
            color: #ffffff;
            font-size: 1.3rem;
        }

        .video-item-content {
            flex: 1;
        }

        .video-item-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            align-items: center;
        }

        .day-number {
            font-weight: bold;
            color: #ffffff;
            font-size: 1rem;
        }

        .video-date {
            color: #b0b0b0;
            font-size: 0.9rem;
        }

        .video-item-content h4 {
            margin: 0 0 8px 0;
            color: #ffffff;
            font-size: 1.1rem;
            font-weight: 600;
        }

        .video-item-content p {
            margin: 0;
            color: #b0b0b0;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .current-badge {
            display: flex;
            align-items: center;
            gap: 5px;
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #1a1a1a;
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            flex-shrink: 0;
        }

        .current-badge i {
            font-size: 0.8rem;
        }

        /* Notification Styles */
        #notification-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }

        .notification {
            background: linear-gradient(145deg, #2a2a2a, #3a3a3a);
            color: #ffffff;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 10px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
            border-left: 4px solid;
            animation: slideIn 0.3s ease;
        }

        .notification.success {
            border-left-color: #28a745;
        }

        .notification.warning {
            border-left-color: #ffc107;
        }

        .notification.error {
            border-left-color: #dc3545;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .progress-info {
                grid-template-columns: 1fr;
            }
            
            .video-item {
                flex-direction: column;
                text-align: center;
            }
            
            .video-item-header {
                flex-direction: column;
                gap: 5px;
            }
            
            .current-badge {
                align-self: center;
            }
        }
    </style>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var video = document.getElementById('training-video');
        if (video) {
            video.addEventListener('ended', function() {
                // Mark attendance via AJAX
                var xhr = new XMLHttpRequest();
                xhr.open('POST', 'mark_attendance.php', true);
                xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                xhr.onreadystatechange = function() {
                    if (xhr.readyState === 4) {
                        try {
                            var res = JSON.parse(xhr.responseText);
                            showNotification(res.message, res.success ? 'success' : 'warning');
                        } catch (e) {
                            showNotification('Could not mark attendance. Please try again.', 'error');
                        }
                    }
                };
                xhr.send('training_id=<?php echo $training_id; ?>');
            });
        }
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
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 5000);
    }
    </script>
</body>
</html>