<?php
ob_start();
session_start();
include 'config.php';

// Check if user is logged in and is HR
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'HR') {
    header("Location: login.php");
    exit;
}

$success_message = '';
$error_message = '';
$training_id = null;

// Handle form submission
if (isset($_POST['add_training'])) {
    $program_name = $_POST['program_name'];
    $description = $_POST['description'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $created_by = $_SESSION['user_id'];
    
    // Validate dates
    if (strtotime($start_date) > strtotime($end_date)) {
        $error_message = "End date cannot be before start date.";
    } else {
        // Prepare skills as comma-separated list
        $skills = isset($_POST['skills']) ? implode(', ', $_POST['skills']) : '';
        
        if(empty($skills) && isset($_POST['new_skills'])) {
            $skills = trim($_POST['new_skills']);
        }
        
        // Insert training program
        $query = $conn->prepare("INSERT INTO training_programs (Program_Name, Description, Start_Date, End_Date, skills, creator_id) VALUES (?, ?, ?, ?, ?, ?)");
        $query->bind_param("sssssi", $program_name, $description, $start_date, $end_date, $skills, $created_by);
        
        if ($query->execute()) {
            $training_id = $conn->insert_id;
            
            // Insert individual skills into training_skills table
            if(!empty($_POST['skills'])) {
                foreach($_POST['skills'] as $skill) {
                    $skillQuery = $conn->prepare("INSERT INTO training_skills (training_id, skill_name) VALUES (?, ?)");
                    $skillQuery->bind_param("is", $training_id, $skill);
                    $skillQuery->execute();
                }
            }
            
            // Process new skills if provided
            if(!empty($_POST['new_skills'])) {
                $new_skills = explode(',', $_POST['new_skills']);
                foreach($new_skills as $skill) {
                    $skill = trim($skill);
                    if(!empty($skill)) {
                        $skillQuery = $conn->prepare("INSERT INTO training_skills (training_id, skill_name) VALUES (?, ?)");
                        $skillQuery->bind_param("is", $training_id, $skill);
                        $skillQuery->execute();
                    }
                }
            }
            
            $success_message = "Training program created successfully! Now you can upload videos for each day.";
        } else {
            $error_message = "Error creating training program: " . $conn->error;
        }
    }
}

// Handle video upload
if (isset($_POST['upload_video']) && isset($_POST['training_id'])) {
    $training_id = $_POST['training_id'];
    $day_number = $_POST['day_number'];
    $training_date = $_POST['training_date'];
    $video_title = $_POST['video_title'];
    $video_description = $_POST['video_description'];
    
    // Handle file upload
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] == 0) {
        $upload_dir = 'uploads/training_videos/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
        $video_filename = $training_id . '_day' . $day_number . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $video_filename;
        
        if (move_uploaded_file($_FILES['video_file']['tmp_name'], $upload_path)) {
            $file_size = $_FILES['video_file']['size'];
            
            // Insert video record
            $video_query = $conn->prepare("INSERT INTO training_videos (training_id, day_number, training_date, video_filename, video_title, video_description, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $video_query->bind_param("iissssi", $training_id, $day_number, $training_date, $video_filename, $video_title, $video_description, $file_size);
            
            if ($video_query->execute()) {
                $success_message = "Video uploaded successfully for Day $day_number!";
            } else {
                $error_message = "Error saving video record: " . $conn->error;
            }
        } else {
            $error_message = "Error uploading video file.";
        }
    } else {
        $error_message = "Please select a valid video file.";
    }
}

// Get all existing skills for dropdown
$all_skills = [];
$skills_result = $conn->query("SELECT DISTINCT skill_name FROM training_skills ORDER BY skill_name");
while($skill = $skills_result->fetch_assoc()) {
    $all_skills[] = $skill['skill_name'];
}

// Get training program details if training_id is set
$training_details = null;
$training_days = [];
if ($training_id || isset($_GET['training_id'])) {
    $current_training_id = $training_id ?: $_GET['training_id'];
    
    $training_query = $conn->prepare("SELECT * FROM training_programs WHERE Training_ID = ?");
    $training_query->bind_param("i", $current_training_id);
    $training_query->execute();
    $result = $training_query->get_result();
    $training_details = $result->fetch_assoc();
    
    if ($training_details) {
        // Calculate training days
        $start_date = new DateTime($training_details['Start_Date']);
        $end_date = new DateTime($training_details['End_Date']);
        $interval = DateInterval::createFromDateString('1 day');
        $period = new DatePeriod($start_date, $interval, $end_date->modify('+1 day'));
        
        $day_counter = 1;
        foreach ($period as $date) {
            $training_days[] = [
                'day_number' => $day_counter,
                'date' => $date->format('Y-m-d'),
                'formatted_date' => $date->format('F d, Y')
            ];
            $day_counter++;
        }
        
        // Check which days already have videos
        $existing_videos = [];
        $video_check_query = $conn->prepare("SELECT day_number, video_title, video_filename FROM training_videos WHERE training_id = ?");
        $video_check_query->bind_param("i", $current_training_id);
        $video_check_query->execute();
        $video_result = $video_check_query->get_result();
        while ($video = $video_result->fetch_assoc()) {
            $existing_videos[$video['day_number']] = $video;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Training Program</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<?php include 'hr_sidebar.php'; ?>
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>

<body>
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-plus-circle"></i> Add New Training Program</h2>
            <a href="training_programs.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Training Programs
            </a>
        </div>

        <?php if(!empty($success_message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
        </div>
        <?php endif; ?>

        <?php if(!empty($error_message)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <!-- Training Program Form -->
        <?php if (!$training_details): ?>
        <div class="form-container">
            <div class="form-card">
                <h3><i class="fas fa-graduation-cap"></i> Training Program Details</h3>
                
                <form method="POST" class="training-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="program_name">Program Name *</label>
                            <input type="text" id="program_name" name="program_name" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" class="form-control" rows="4" required></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="start_date">Start Date *</label>
                            <input type="date" id="start_date" name="start_date" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="end_date">End Date *</label>
                            <input type="date" id="end_date" name="end_date" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Skills Provided (Select existing)</label>
                        <div class="skills-container">
                            <?php foreach($all_skills as $index => $skill): ?>
                            <div class="skill-item">
                                <input type="checkbox" name="skills[]" id="skill<?php echo $index; ?>" value="<?php echo $skill; ?>" class="skill-checkbox">
                                <label for="skill<?php echo $index; ?>" class="skill-label"><?php echo $skill; ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="new_skills">Add New Skills (comma separated)</label>
                        <input type="text" id="new_skills" name="new_skills" class="form-control" placeholder="e.g. Leadership, Communication, Python">
                        <small class="form-help">Separate multiple skills with commas</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="add_training" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Create Training Program
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Video Upload Section -->
        <?php if ($training_details): ?>
        <div class="program-overview">
            <div class="overview-card">
                <h3><i class="fas fa-info-circle"></i> Program Overview</h3>
                <div class="overview-details">
                    <div class="detail-item">
                        <span class="label">Program Name:</span>
                        <span class="value"><?php echo htmlspecialchars($training_details['Program_Name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Duration:</span>
                        <span class="value"><?php echo count($training_days); ?> days</span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Period:</span>
                        <span class="value">
                            <?php echo date('M d, Y', strtotime($training_details['Start_Date'])); ?> - 
                            <?php echo date('M d, Y', strtotime($training_details['End_Date'])); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="video-upload-section">
            <h3><i class="fas fa-video"></i> Upload Training Videos</h3>
            <p class="section-description">Upload videos for each day of the training program. You can upload videos in any order.</p>
            
            <div class="days-grid">
                <?php foreach ($training_days as $day): ?>
                <div class="day-card <?php echo isset($existing_videos[$day['day_number']]) ? 'has-video' : ''; ?>">
                    <div class="day-header">
                        <h4>Day <?php echo $day['day_number']; ?></h4>
                        <span class="day-date"><?php echo $day['formatted_date']; ?></span>
                        <?php if (isset($existing_videos[$day['day_number']])): ?>
                        <div class="video-status">
                            <i class="fas fa-check-circle"></i>
                            <span>Video Uploaded</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (isset($existing_videos[$day['day_number']])): ?>
                    <div class="existing-video">
                        <p><strong>Current Video:</strong> <?php echo htmlspecialchars($existing_videos[$day['day_number']]['video_title']); ?></p>
                        <button type="button" class="btn btn-sm btn-secondary" onclick="showUploadForm(<?php echo $day['day_number']; ?>)">
                            <i class="fas fa-edit"></i> Replace Video
                        </button>
                    </div>
                    <?php else: ?>
                    <button type="button" class="btn btn-primary" onclick="showUploadForm(<?php echo $day['day_number']; ?>)">
                        <i class="fas fa-upload"></i> Upload Video
                    </button>
                    <?php endif; ?>
                    
                    <!-- Upload Form (Hidden by default) -->
                    <div id="upload-form-<?php echo $day['day_number']; ?>" class="upload-form" style="display: none;">
                        <form method="POST" enctype="multipart/form-data" class="video-upload-form">
                            <input type="hidden" name="training_id" value="<?php echo $training_details['Training_ID']; ?>">
                            <input type="hidden" name="day_number" value="<?php echo $day['day_number']; ?>">
                            <input type="hidden" name="training_date" value="<?php echo $day['date']; ?>">
                            
                            <div class="form-group">
                                <label for="video_title_<?php echo $day['day_number']; ?>">Video Title *</label>
                                <input type="text" id="video_title_<?php echo $day['day_number']; ?>" name="video_title" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="video_description_<?php echo $day['day_number']; ?>">Video Description</label>
                                <textarea id="video_description_<?php echo $day['day_number']; ?>" name="video_description" class="form-control" rows="3"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="video_file_<?php echo $day['day_number']; ?>">Video File *</label>
                                <input type="file" id="video_file_<?php echo $day['day_number']; ?>" name="video_file" class="form-control" accept="video/*" required>
                                <small class="form-help">Accepted formats: MP4, AVI, MOV, WMV (Max size: 100MB)</small>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="upload_video" class="btn btn-success">
                                    <i class="fas fa-upload"></i> Upload Video
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="hideUploadForm(<?php echo $day['day_number']; ?>)">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="completion-actions">
            <a href="training_programs.php" class="btn btn-primary">
                <i class="fas fa-check"></i> Complete & View All Programs
            </a>
        </div>
        <?php endif; ?>
    </div>

    <style>
        .main-content {
            padding: 20px;
            background-color: #f8f9fa;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 30px;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .page-header h2 {
            margin: 0;
            color: #333;
        }

        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .form-container {
            margin-bottom: 30px;
        }

        .form-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-card h3 {
            margin-bottom: 25px;
            color: #333;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-help {
            display: block;
            margin-top: 5px;
            color: #6c757d;
            font-size: 12px;
        }

        .skills-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .skill-item {
            display: flex;
            align-items: center;
        }

        .skill-checkbox {
            margin-right: 8px;
        }

        .skill-label {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 20px;
            padding: 8px 15px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            flex: 1;
            text-align: center;
        }

        .skill-checkbox:checked + .skill-label {
            background-color: #3498db;
            color: white;
            border-color: #3498db;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 14px;
        }

        .btn-primary {
            background-color: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .btn-success {
            background-color: #28a745;
            color: white;
        }

        .btn-success:hover {
            background-color: #218838;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        .form-actions {
            margin-top: 30px;
            text-align: right;
        }

        .program-overview {
            margin-bottom: 30px;
        }

        .overview-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .overview-card h3 {
            margin-bottom: 20px;
            color: #333;
            border-bottom: 2px solid #28a745;
            padding-bottom: 10px;
        }

        .overview-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .detail-item .label {
            font-weight: 600;
            color: #666;
        }

        .detail-item .value {
            color: #333;
        }

        .video-upload-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .video-upload-section h3 {
            margin-bottom: 15px;
            color: #333;
            border-bottom: 2px solid #e74c3c;
            padding-bottom: 10px;
        }

        .section-description {
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .days-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        .day-card {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            background: #f8f9fa;
            transition: all 0.3s;
        }

        .day-card.has-video {
            border-color: #28a745;
            background: #f8fff9;
        }

        .day-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .day-header {
            margin-bottom: 15px;
        }

        .day-header h4 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 18px;
        }

        .day-date {
            color: #666;
            font-size: 14px;
        }

        .video-status {
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #28a745;
            font-weight: 600;
            font-size: 14px;
        }

        .existing-video {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .existing-video p {
            margin: 0 0 10px 0;
            color: #333;
        }

        .upload-form {
            margin-top: 20px;
            padding: 20px;
            background: white;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }

        .video-upload-form .form-group {
            margin-bottom: 15px;
        }

        .completion-actions {
            text-align: center;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .skills-container {
                grid-template-columns: 1fr;
            }
            
            .days-grid {
                grid-template-columns: 1fr;
            }
            
            .overview-details {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
            document.querySelector('.main-content').classList.toggle('expanded');
        }

        function showUploadForm(dayNumber) {
            const form = document.getElementById('upload-form-' + dayNumber);
            form.style.display = 'block';
            form.scrollIntoView({ behavior: 'smooth' });
        }

        function hideUploadForm(dayNumber) {
            const form = document.getElementById('upload-form-' + dayNumber);
            form.style.display = 'none';
        }

        // Date validation
        document.addEventListener('DOMContentLoaded', function() {
            const startDate = document.getElementById('start_date');
            const endDate = document.getElementById('end_date');
            
            if (startDate && endDate) {
                startDate.addEventListener('change', function() {
                    endDate.min = this.value;
                    if (endDate.value && endDate.value < this.value) {
                        endDate.value = '';
                        alert('End date has been cleared as it was before the start date.');
                    }
                });
                
                endDate.addEventListener('change', function() {
                    if (startDate.value && this.value < startDate.value) {
                        alert('End date cannot be before start date.');
                        this.value = '';
                    }
                });
            }
        });

        // File size validation
        document.addEventListener('change', function(e) {
            if (e.target.type === 'file' && e.target.accept === 'video/*') {
                const file = e.target.files[0];
                if (file) {
                    const maxSize = 100 * 1024 * 1024; // 100MB
                    if (file.size > maxSize) {
                        alert('File size is too large. Maximum size allowed is 100MB.');
                        e.target.value = '';
                    }
                }
            }
        });

        // Auto-hide success messages
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert-success');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.remove();
                    }, 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>