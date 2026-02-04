<?php
session_start();
include 'config.php';
include 'hr_sidebar.php'; // HR Sidebar

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first!'); window.location.href='login.php';</script>";
    exit();
}

// Ensure employee ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>alert('Invalid employee ID!'); window.location.href='hr_profile.php';</script>";
    exit();
}

$employee_id = $_GET['id'];
$hr_user_id = $_SESSION['user_id'];

// Verify this employee is under the HR manager's management
$verify_query = $conn->prepare("SELECT * FROM employees WHERE Employee_ID = ? AND HR_Manager_ID = ?");
$verify_query->bind_param("ii", $employee_id, $hr_user_id);
$verify_query->execute();
$verify_result = $verify_query->get_result();

if ($verify_result->num_rows == 0) {
    echo "<script>alert('You do not have permission to view this employee!'); window.location.href='hr_profile.php';</script>";
    exit();
}

// Fetch employee details
$query = $conn->prepare("SELECT e.*, u.Username, u.Role 
                        FROM employees e 
                        LEFT JOIN users u ON e.User_ID = u.User_ID 
                        WHERE e.Employee_ID = ?");
$query->bind_param("i", $employee_id);
$query->execute();
$result = $query->get_result();
$employee = $result->fetch_assoc();

// Fetch employee skills
$skills_query = $conn->prepare("
    SELECT DISTINCT ts.skill_name 
    FROM training_skills ts
    LEFT JOIN training_programs tp ON ts.training_id = tp.Training_ID
    LEFT JOIN course_completion cc ON tp.Training_ID = cc.training_id AND cc.user_id = ts.user_id
    WHERE ts.user_id = ?
    ORDER BY ts.skill_name ASC
");

if ($employee['User_ID']) {
    $skills_query->bind_param("i", $employee['User_ID']);
    $skills_query->execute();
    $skills_result = $skills_query->get_result();
    $skills = [];
    while ($skill = $skills_result->fetch_assoc()) {
        $skills[] = $skill['skill_name'];
    }
}

// Fetch employee trainings
$trainings_query = $conn->prepare("SELECT t.Program_Name, t.Start_Date, t.End_Date, cc.completion_status, cc.certification_status
                                FROM course_completion cc
                                JOIN training_programs t ON cc.training_id = t.Training_ID
                                WHERE cc.user_id = ?");
if ($employee['User_ID']) {
    $trainings_query->bind_param("i", $employee['User_ID']);
    $trainings_query->execute();
    $trainings_result = $trainings_query->get_result();
}

// Fetch performance reviews if they exist
$reviews_query = $conn->prepare("SELECT review_date, performance_rating, comments 
                                FROM performance_reviews 
                                WHERE employee_id = ? 
                                ORDER BY review_date DESC");
$reviews_query->bind_param("i", $employee_id);
$reviews_query->execute();
$reviews_result = $reviews_query->get_result();

// Fetch leave requests if they exist
$leave_query = $conn->prepare("SELECT start_date, end_date, reason, status 
                              FROM leave_requests 
                              WHERE employee_id = ? 
                              ORDER BY start_date DESC");
$leave_query->bind_param("i", $employee_id);
$leave_query->execute();
$leave_result = $leave_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>View Employee</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Additional styles for employee view */
        .profile-title {
            color: #2c3e50;
            margin-top: 30px;
            margin-bottom: 15px;
            border-bottom: 1px solid #e1e4e8;
            padding-bottom: 10px;
        }
        
        .profile-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }
        
        .profile-card:hover {
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        
        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .profile-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            overflow: hidden;
            background-color: #e1e4e8;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
        }
        
        .profile-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .placeholder-photo {
            width: 100%;
            height: 100%;
            background-color: #3498db;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .placeholder-photo i {
            font-size: 60px;
        }
        
        .profile-basic-info {
            flex: 1;
        }
        
        .profile-basic-info h3 {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .job-title {
            color: #3498db;
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .department {
            color: #7f8c8d;
            font-size: 16px;
        }
        
        .profile-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .profile-table tr td {
            padding: 10px 0;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .profile-table tr:last-child td {
            border-bottom: none;
        }
        
        .profile-table td:first-child {
            width: 200px;
            color: #34495e;
            font-weight: 500;
        }
        
        .btn {
            padding: 10px 20px;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-block;
            text-decoration: none;
        }
        
        .btn-primary {
            background-color: #3498db;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .btn-success {
            background-color: #2ecc71;
        }
        
        .btn-success:hover {
            background-color: #27ae60;
        }
        
        .btn-warning {
            background-color: #f39c12;
        }
        
        .btn-warning:hover {
            background-color: #e67e22;
        }

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-right: 5px;
            margin-bottom: 5px;
        }
        
        .badge-primary {
            background-color: #3498db;
            color: white;
        }
        
        .badge-success {
            background-color: #2ecc71;
            color: white;
        }
        
        .badge-warning {
            background-color: #f39c12;
            color: white;
        }
        
        .badge-danger {
            background-color: #e74c3c;
            color: white;
        }
        
        .badge-info {
            background-color: #9b59b6;
            color: white;
        }

        .skills-container {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 10px;
        }
        
        .animate-profile {
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .rating-stars {
            color: gold;
            font-size: 18px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            background: #f1f1f1;
            color: #333;
            padding: 8px 16px;
            border-radius: 4px;
            text-decoration: none;
            transition: all 0.3s;
            margin-bottom: 20px;
        }
        
        .back-btn:hover {
            background: #e0e0e0;
        }
        
        .back-btn i {
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <!-- Mobile sidebar toggle button -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="main-content">
        <a href="hr_profile.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Profile</a>
        
        <h2 class="profile-title"><i class="fas fa-user"></i> Employee Profile</h2>
        
        <!-- Employee photo and basic info -->
        <div class="profile-card animate-profile">
            <div class="profile-header">
                <div class="profile-photo">
                    <div class="placeholder-photo">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <div class="profile-basic-info">
                    <h3><?php echo htmlspecialchars($employee['Name']); ?></h3>
                    <p class="department"><?php echo htmlspecialchars($employee['Department']); ?></p>
                    <p>Employee ID: <?php echo htmlspecialchars($employee['Employee_ID']); ?></p>
                    
                    <?php if (!empty($skills) && count($skills) > 0): ?>
                    <div class="skills-container">
                        <?php foreach($skills as $skill): ?>
                            <span class="badge badge-primary"><?php echo htmlspecialchars($skill); ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="action-buttons" style="text-align: right;">
                <a href="edit_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-primary">Edit Employee</a>
                <a href="add_performance_review.php?id=<?php echo $employee_id; ?>" class="btn btn-success">Add Review</a>
            </div>
        </div>
        
        <!-- Personal Information -->
        <h2 class="profile-title"><i class="fas fa-info-circle"></i> Personal Information</h2>
        <div class="profile-card animate-profile">
            <table class="profile-table">
                <tr><td><b>Name:</b></td><td><?php echo htmlspecialchars($employee['Name']); ?></td></tr>
                <tr><td><b>Email:</b></td><td><?php echo htmlspecialchars($employee['Email']); ?></td></tr>
                <tr><td><b>Phone:</b></td><td><?php echo htmlspecialchars($employee['Phone'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Department:</b></td><td><?php echo htmlspecialchars($employee['Department']); ?></td></tr>
                <tr><td><b>Joining Date:</b></td><td><?php echo !empty($employee['Joining_Date']) ? date('F j, Y', strtotime($employee['Joining_Date'])) : 'Not specified'; ?></td></tr>
                <tr><td><b>User Account:</b></td><td><?php echo !empty($employee['Username']) ? htmlspecialchars($employee['Username']) : 'No user account linked'; ?></td></tr>
                <tr><td><b>Role:</b></td><td><?php echo !empty($employee['Role']) ? htmlspecialchars($employee['Role']) : 'N/A'; ?></td></tr>
            </table>
        </div>
        
        <!-- Skills Section -->
        <h2 class="profile-title"><i class="fas fa-award"></i> Skills</h2>
        <div class="profile-card animate-profile">
            <?php if (!empty($skills) && count($skills) > 0): ?>
                <div class="skills-container" style="margin-top: 0;">
                    <?php foreach($skills as $skill): ?>
                        <span class="badge badge-primary"><?php echo htmlspecialchars($skill); ?></span>
                    <?php endforeach; ?>
                </div>
                <div style="margin-top: 15px;">
                    <a href="add_employee_skill.php?id=<?php echo $employee_id; ?>" class="btn btn-primary">Add Skill</a>
                </div>
            <?php else: ?>
                <p>No skills recorded for this employee.</p>
                <a href="add_employee_skill.php?id=<?php echo $employee_id; ?>" class="btn btn-primary">Add Skill</a>
            <?php endif; ?>
        </div>
        
        <!-- Training Section -->
        <h2 class="profile-title"><i class="fas fa-graduation-cap"></i> Training Programs</h2>
        <div class="profile-card animate-profile">
            <?php if (!empty($employee['User_ID']) && $trainings_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Program Name</th>
                            <th>Period</th>
                            <th>Completion Status</th>
                            <th>Certification</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($training = $trainings_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($training['Program_Name']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($training['Start_Date'])) . ' - ' . date('M d, Y', strtotime($training['End_Date'])); ?></td>
                            <td>
                                <?php if ($training['completion_status'] == 'Completed'): ?>
                                    <span class="badge badge-success"><?php echo htmlspecialchars($training['completion_status']); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-warning"><?php echo htmlspecialchars($training['completion_status']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($training['certification_status'] == 'Eligible'): ?>
                                    <span class="badge badge-success"><?php echo htmlspecialchars($training['certification_status']); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-danger"><?php echo htmlspecialchars($training['certification_status']); ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No training programs recorded for this employee.</p>
            <?php endif; ?>
            <div style="margin-top: 15px;">
                <a href="enroll_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-primary">Enroll in Training</a>
            </div>
        </div>
        
        <!-- Performance Reviews Section -->
        <h2 class="profile-title"><i class="fas fa-chart-line"></i> Performance Reviews</h2>
        <div class="profile-card animate-profile">
            <?php if ($reviews_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Review Date</th>
                            <th>Rating</th>
                            <th>Comments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($review = $reviews_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($review['review_date'])); ?></td>
                            <td>
                                <div class="rating-stars">
                                    <?php 
                                    $rating = intval($review['performance_rating']);
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= $rating) {
                                            echo '<i class="fas fa-star"></i>';
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                    ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($review['comments']); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No performance reviews recorded for this employee.</p>
            <?php endif; ?>
            <div style="margin-top: 15px;">
                <a href="add_performance_review.php?id=<?php echo $employee_id; ?>" class="btn btn-primary">Add Performance Review</a>
            </div>
        </div>
        
        <!-- Leave Requests Section -->
        <h2 class="profile-title"><i class="fas fa-calendar-alt"></i> Leave Requests</h2>
        <div class="profile-card animate-profile">
            <?php if ($leave_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Period</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($leave = $leave_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($leave['start_date'])) . ' - ' . date('M d, Y', strtotime($leave['end_date'])); ?></td>
                            <td><?php echo htmlspecialchars($leave['reason']); ?></td>
                            <td>
                                <?php if ($leave['status'] == 'Approved'): ?>
                                    <span class="badge badge-success"><?php echo htmlspecialchars($leave['status']); ?></span>
                                <?php elseif ($leave['status'] == 'Rejected'): ?>
                                    <span class="badge badge-danger"><?php echo htmlspecialchars($leave['status']); ?></span>
                                <?php else: ?>
                                    <span class="badge badge-warning"><?php echo htmlspecialchars($leave['status']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($leave['status'] == 'Pending'): ?>
                                <a href="update_leave_status.php?id=<?php echo $employee_id; ?>&status=approve" class="btn btn-success" style="padding:5px 10px; font-size:12px;">Approve</a>
                                <a href="update_leave_status.php?id=<?php echo $employee_id; ?>&status=reject" class="btn btn-warning" style="padding:5px 10px; font-size:12px;">Reject</a>
                                <?php else: ?>
                                <span>No actions available</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No leave requests recorded for this employee.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // JavaScript for toggling the sidebar
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('expanded');
            document.querySelector('.main-content').classList.toggle('expanded');
        }
        
        // Animation on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const profileCards = document.querySelectorAll('.profile-card');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-profile');
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1
            });
            
            profileCards.forEach(card => {
                observer.observe(card);
            });
        });
    </script>
</body>
</html>