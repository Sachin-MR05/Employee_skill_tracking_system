<?php
session_start();
include 'config.php';
include 'e_sidebar.php'; // Employee Sidebar

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first!'); window.location.href='login.php';</script>";
    exit();
}

$employee_id = $_SESSION['user_id'];

// Fetch employee details
$query = $conn->prepare("SELECT e.*, u.Username, u.Role FROM employees e JOIN users u ON e.User_ID = u.User_ID WHERE e.User_ID = ?");
$query->bind_param("i", $employee_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows > 0) {
    $employee = $result->fetch_assoc();
} else {
    echo "<script>alert('Employee not found!'); window.location.href='employee_dashboard.php';</script>";
    exit();
}

// Fetch course completion details with training program names
$course_query = $conn->prepare("
    SELECT cc.*, tp.Program_Name, tp.Description, tp.Start_Date, tp.End_Date 
    FROM course_completion cc 
    JOIN training_programs tp ON cc.training_id = tp.Training_ID 
    WHERE cc.user_id = ? 
    ORDER BY cc.completion_date DESC
");
$course_query->bind_param("i", $employee_id);
$course_query->execute();
$course_result = $course_query->get_result();

// Fetch skills obtained from completed trainings
$skills_query = $conn->prepare("
    SELECT DISTINCT ts.skill_name, tp.Program_Name, cc.completion_date
    FROM training_skills ts
    LEFT JOIN training_programs tp ON ts.training_id = tp.Training_ID
    LEFT JOIN course_completion cc ON tp.Training_ID = cc.training_id AND cc.user_id = ts.user_id
    WHERE ts.user_id = ?
    ORDER BY cc.completion_date DESC, ts.skill_name ASC
");
$skills_query->bind_param("i", $employee_id);
$skills_query->execute();
$skills_result = $skills_query->get_result();

// Calculate average performance rating
$avg_rating_query = $conn->prepare("
    SELECT AVG(performance_rating) as avg_rating 
    FROM performance_reviews 
    WHERE employee_id = ?
");
$avg_rating_query->bind_param("i", $employee['Employee_ID']);
$avg_rating_query->execute();
$avg_rating_result = $avg_rating_query->get_result();
$avg_rating = $avg_rating_result->fetch_assoc()['avg_rating'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Employee Profile</title>
    <link rel="stylesheet" href="e_css.php">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Mobile sidebar toggle button -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="main-content">
        <h2 class="profile-title">Employee Profile</h2>
        
        <!-- Employee photo and basic info -->
        <div class="profile-card animate-profile">
            <div class="profile-header">
                <div class="profile-photo">
                    <?php if(!empty($employee['photo_filename'])): ?>
                        <img src="uploads/employee_photos/<?php echo htmlspecialchars($employee['photo_filename']); ?>" alt="Employee Photo">
                    <?php else: ?>
                        <div class="placeholder-photo">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="profile-basic-info">
                    <h3><?php echo htmlspecialchars($employee['Name']); ?></h3>
                    <p class="job-title"><?php echo htmlspecialchars($employee['position'] ?? 'Position not specified'); ?></p>
                    <p class="department"><?php echo htmlspecialchars($employee['Department']); ?></p>
                    <div class="performance-rating">
                        <div class="rating-label">Performance Rating:</div>
                        <div class="rating-stars">
                            <?php 
                            $rating = round($avg_rating);
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= $rating) {
                                    echo '<i class="fas fa-star"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                            <span class="rating-value"><?php echo number_format($avg_rating, 1); ?>/5</span>
                        </div>
                    </div>
                </div>
            </div>
            <button class="edit-btn" onclick="location.href='edit_profile.php'">Edit Profile</button>
        </div>
        
        <!-- Personal Information -->
        <h2 class="profile-title">Personal Information</h2>
        <div class="profile-card animate-profile">
            <table class="profile-table">
                <tr><td><b>Employee ID:</b></td><td><?php echo htmlspecialchars($employee['Employee_ID']); ?></td></tr>
                <tr><td><b>Name:</b></td><td><?php echo htmlspecialchars($employee['Name']); ?></td></tr>
                <tr><td><b>Gender:</b></td><td><?php echo htmlspecialchars($employee['gender'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Date of Birth:</b></td><td><?php echo !empty($employee['date_of_birth']) ? date('F j, Y', strtotime($employee['date_of_birth'])) : 'Not specified'; ?></td></tr>
                <tr><td><b>Email:</b></td><td><?php echo htmlspecialchars($employee['Email']); ?></td></tr>
                <tr><td><b>Phone:</b></td><td><?php echo htmlspecialchars($employee['Phone'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Address:</b></td><td><?php echo htmlspecialchars($employee['address'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>City:</b></td><td><?php echo htmlspecialchars($employee['city'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>State:</b></td><td><?php echo htmlspecialchars($employee['state'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Postal Code:</b></td><td><?php echo htmlspecialchars($employee['postal_code'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Country:</b></td><td><?php echo htmlspecialchars($employee['country'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Emergency Contact:</b></td><td><?php echo htmlspecialchars($employee['emergency_contact_name'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Emergency Phone:</b></td><td><?php echo htmlspecialchars($employee['emergency_contact_phone'] ?? 'Not specified'); ?></td></tr>
            </table>
        </div>
        
        <!-- Employment Information -->
        <h2 class="profile-title">Employment Information</h2>
        <div class="profile-card animate-profile">
            <table class="profile-table">
                <tr><td><b>Department:</b></td><td><?php echo htmlspecialchars($employee['Department'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Position:</b></td><td><?php echo htmlspecialchars($employee['position'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Role:</b></td><td><?php echo htmlspecialchars($employee['Role']); ?></td></tr>
                <tr><td><b>HR Manager:</b></td><td><?php echo htmlspecialchars($employee['HR_Manager_ID']); ?></td></tr>
                <tr><td><b>Employment Status:</b></td><td><?php echo htmlspecialchars($employee['employment_status'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Joined Date:</b></td><td><?php echo !empty($employee['Joining_Date']) ? date('F j, Y', strtotime($employee['Joining_Date'])) : 'Not specified'; ?></td></tr>
                <?php if (isset($employee['salary']) && $employee_id == $_SESSION['user_id']): ?>
                <tr><td><b>Salary:</b></td><td>$<?php echo number_format($employee['salary'], 2); ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
        
        <!-- Course Completion -->
        <h2 class="profile-title">Course Completion & Training History</h2>
        <div class="profile-card animate-profile">
            <?php if ($course_result->num_rows > 0): ?>
                <table class="profile-table">
                    <thead>
                        <tr>
                            <th>Program Name</th>
                            <th>Description</th>
                            <th>Training Period</th>
                            <th>Attendance %</th>
                            <th>Status</th>
                            <th>Certification</th>
                            <th>Completion Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($course = $course_result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($course['Program_Name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($course['Description'] ?? 'N/A'); ?></td>
                            <td>
                                <?php 
                                $start = !empty($course['Start_Date']) ? date('M j, Y', strtotime($course['Start_Date'])) : 'N/A';
                                $end = !empty($course['End_Date']) ? date('M j, Y', strtotime($course['End_Date'])) : 'N/A';
                                echo $start . ' - ' . $end;
                                ?>
                            </td>
                            <td>
                                <span class="attendance-percentage <?php echo $course['attendance_percentage'] >= 70 ? 'high-attendance' : 'low-attendance'; ?>">
                                    <?php echo number_format($course['attendance_percentage'], 1); ?>%
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo strtolower($course['completion_status']); ?>">
                                    <?php echo htmlspecialchars($course['completion_status']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="cert-status <?php echo strtolower(str_replace(' ', '-', $course['certification_status'])); ?>">
                                    <?php echo htmlspecialchars($course['certification_status']); ?>
                                </span>
                            </td>
                            <td><?php echo !empty($course['completion_date']) ? date('M j, Y', strtotime($course['completion_date'])) : 'N/A'; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-graduation-cap"></i>
                    <p>No training courses completed yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Skills Obtained -->
        <h2 class="profile-title">Skills Obtained</h2>
        <div class="profile-card animate-profile">
            <?php if ($skills_result->num_rows > 0): ?>
                <div class="skills-container">
                    <?php while ($skill = $skills_result->fetch_assoc()): ?>
                        <div class="skill-item">
                            <div class="skill-name">
                                <i class="fas fa-star"></i>
                                <strong><?php echo htmlspecialchars($skill['skill_name']); ?></strong>
                            </div>
                            <?php if (!empty($skill['Program_Name'])): ?>
                                <div class="skill-source">
                                    <small>Obtained from: <?php echo htmlspecialchars($skill['Program_Name']); ?></small>
                                    <?php if (!empty($skill['completion_date'])): ?>
                                        <small class="completion-date">
                                            (Completed: <?php echo date('M Y', strtotime($skill['completion_date'])); ?>)
                                        </small>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="skill-source">
                                    <small>Self-reported skill</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-tools"></i>
                    <p>No skills recorded yet.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- User Credentials Section -->
        <h2 class="profile-title">Account Credentials</h2>
        <div class="profile-card animate-profile">
            <table class="profile-table">
                <tr><td><b>Username:</b></td><td><?php echo htmlspecialchars($employee['Username']); ?></td></tr>
                <tr><td><b>Password:</b></td><td>******** (Hidden for security)</td></tr>
            </table>
            <button class="edit-btn" onclick="location.href='edit_employee_credentials.php'">Edit Credentials</button>
        </div>  
    </div>

    <script src="e_scripts.js"></script>
    
    <style>
    /* Add these styles at the beginning of your existing styles */
    .profile-photo img {
        width: 150px;
        height: 150px;
        object-fit: cover;
        border-radius: 50%;
        border: 3px solid #fff;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .placeholder-photo {
        width: 150px;
        height: 150px;
        background-color: #e9ecef;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 48px;
        color: #6c757d;
        border: 3px solid #fff;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    /* Add these new styles for edit credentials */
    .edit-credentials-form {
        max-width: 400px;
        margin: 20px auto;
        padding: 20px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .edit-credentials-form input {
        width: 100%;
        padding: 8px;
        margin: 8px 0;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .edit-credentials-form button {
        width: 100%;
        padding: 10px;
        background: #3498db;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        margin-top: 10px;
    }
    
    .edit-credentials-form button:hover {
        background: #2980b9;
    }
    
    /* Additional styles for the new sections */
    .profile-table th {
        background-color: #f8f9fa;
        padding: 12px 8px;
        font-weight: 600;
        color: #2c3e50;
        border-bottom: 2px solid #dee2e6;
        text-align: left;
    }
    
    .attendance-percentage {
        padding: 4px 8px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 12px;
    }
    
    .high-attendance {
        background-color: #d4edda;
        color: #155724;
    }
    
    .low-attendance {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .status-badge {
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
    }
    
    .status-badge.completed {
        background-color: #d4edda;
        color: #155724;
    }
    
    .status-badge.incomplete {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .cert-status {
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 600;
    }
    
    .cert-status.eligible {
        background-color: #d1ecf1;
        color: #0c5460;
    }
    
    .cert-status.not-eligible {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .skills-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 15px;
        margin-top: 15px;
    }
    
    .skill-item {
        background-color: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        border-left: 4px solid #3498db;
        transition: transform 0.2s ease;
    }
    
    .skill-item:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .skill-name {
        display: flex;
        align-items: center;
        margin-bottom: 5px;
    }
    
    .skill-name i {
        color: #f39c12;
        margin-right: 8px;
    }
    
    .skill-source {
        color: #6c757d;
        font-size: 12px;
    }
    
    .completion-date {
        display: block;
        margin-top: 2px;
        font-style: italic;
    }
    
    .no-data {
        text-align: center;
        padding: 40px;
        color: #6c757d;
    }
    
    .no-data i {
        font-size: 48px;
        margin-bottom: 15px;
        color: #dee2e6;
    }
    
    @media (max-width: 768px) {
        .skills-container {
            grid-template-columns: 1fr;
        }
        
        .profile-table {
            font-size: 14px;
        }
        
        .profile-table th,
        .profile-table td {
            padding: 8px 4px;
        }
    }
    
    /* Add these styles to your existing CSS */
    .performance-rating {
        margin-top: 10px;
        padding: 8px 12px;
        background: #f8f9fa;
        border-radius: 20px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
    }
    
    .rating-label {
        color: #2c3e50;
        font-weight: 500;
    }
    
    .rating-stars {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .rating-stars i {
        color: #f1c40f;
        font-size: 16px;
    }
    
    .rating-value {
        color: #2c3e50;
        font-weight: 600;
        margin-left: 5px;
    }
    
    @media (max-width: 768px) {
        .performance-rating {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }
    }
    </style>
</body>
</html>