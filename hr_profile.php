<?php
session_start();
include 'config.php';
include 'hr_sidebar.php'; // HR Sidebar

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first!'); window.location.href='login.php';</script>";
    exit();
}

$hr_user_id = $_SESSION['user_id'];

// Fetch HR details
$query = $conn->prepare("SELECT h.*, u.Username, u.Role FROM hr h JOIN users u ON h.User_ID = u.User_ID WHERE h.User_ID = ?");
$query->bind_param("i", $hr_user_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows > 0) {
    $hr = $result->fetch_assoc();
} else {
    echo "<script>alert('HR profile not found!'); window.location.href='hr_dashboard.php';</script>";
    exit();
}

// Count employees under this HR manager
$emp_count_query = $conn->prepare("SELECT COUNT(*) as employee_count FROM employees WHERE HR_Manager_ID = ?");
$emp_count_query->bind_param("i", $hr_user_id);
$emp_count_query->execute();
$emp_count_result = $emp_count_query->get_result();
$employee_count = $emp_count_result->fetch_assoc()['employee_count'];

// Count training programs created by this HR
$training_count_query = $conn->prepare("SELECT COUNT(*) as training_count FROM training_programs WHERE creator_id = ?");
$training_count_query->bind_param("i", $hr_user_id);
$training_count_query->execute();
$training_count_result = $training_count_query->get_result();
$training_count = $training_count_result->fetch_assoc()['training_count'];

// Get list of training programs created by this HR
$training_query = $conn->prepare("SELECT * FROM training_programs WHERE creator_id = ? ORDER BY Start_Date DESC");
$training_query->bind_param("i", $hr_user_id);
$training_query->execute();
$training_result = $training_query->get_result();

// Get list of employees under this HR manager
$employees_query = $conn->prepare("SELECT Employee_ID, Name, Department, position, Joining_Date FROM employees WHERE HR_Manager_ID = ? ORDER BY Name ASC");
$employees_query->bind_param("i", $hr_user_id);
$employees_query->execute();
$employees_result = $employees_query->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>HR Profile</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Additional styles for HR profile */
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
        
        .edit-btn {
            padding: 10px 20px;
            background-color: #3498db;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 15px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .edit-btn:hover {
            background-color: #2980b9;
        }
        
        .stats-container {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
        }
        
        .stat-card h4 {
            color: #7f8c8d;
            margin-bottom: 10px;
        }
        
        .stat-card .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #3498db;
        }
        
        .animate-profile {
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <!-- Mobile sidebar toggle button -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="main-content">
        <h2 class="profile-title"><i class="fas fa-id-card"></i> HR Profile</h2>
        
        <!-- HR photo and basic info -->
        <div class="profile-card animate-profile">
            <div class="profile-header">
                <div class="profile-photo">
                    <?php if(!empty($hr['photo_filename'])): ?>
                        <img src="uploads/hr_photos/<?php echo htmlspecialchars($hr['photo_filename']); ?>" alt="HR Photo">
                    <?php else: ?>
                        <div class="placeholder-photo">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="profile-basic-info">
                    <h3><?php echo htmlspecialchars($hr['Name']); ?></h3>
                    <p class="job-title"><?php echo htmlspecialchars($hr['position'] ?? 'HR Professional'); ?></p>
                    <p class="department"><?php echo htmlspecialchars($hr['Department']); ?></p>
                </div>
            </div>
            <div class="stats-container">
                <div class="stat-card">
                    <h4>Employees Under Management</h4>
                    <div class="stat-number"><?php echo $employee_count; ?></div>
                </div>
                <div class="stat-card">
                    <h4>Training Programs Created</h4>
                    <div class="stat-number"><?php echo $training_count; ?></div>
                </div>
            </div>
            <button class="edit-btn" onclick="location.href='edit_hr_profile.php'">Edit Profile</button>
        </div>
        
        <!-- Personal Information -->
        <h2 class="profile-title"><i class="fas fa-user"></i> Personal Information</h2>
        <div class="profile-card animate-profile">
            <table class="profile-table">
                <tr><td><b>HR ID:</b></td><td><?php echo htmlspecialchars($hr['HR_ID']); ?></td></tr>
                <tr><td><b>Name:</b></td><td><?php echo htmlspecialchars($hr['Name']); ?></td></tr>
                <tr><td><b>Gender:</b></td><td><?php echo htmlspecialchars($hr['gender'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Date of Birth:</b></td><td><?php echo !empty($hr['date_of_birth']) ? date('F j, Y', strtotime($hr['date_of_birth'])) : 'Not specified'; ?></td></tr>
                <tr><td><b>Email:</b></td><td><?php echo htmlspecialchars($hr['Email']); ?></td></tr>
                <tr><td><b>Phone:</b></td><td><?php echo htmlspecialchars($hr['Phone'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Address:</b></td><td><?php echo htmlspecialchars($hr['address'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>City:</b></td><td><?php echo htmlspecialchars($hr['city'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>State:</b></td><td><?php echo htmlspecialchars($hr['state'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Postal Code:</b></td><td><?php echo htmlspecialchars($hr['postal_code'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Country:</b></td><td><?php echo htmlspecialchars($hr['country'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Emergency Contact:</b></td><td><?php echo htmlspecialchars($hr['emergency_contact_name'] ?? 'Not specified'); ?></td></tr>
                <tr><td><b>Emergency Phone:</b></td><td><?php echo htmlspecialchars($hr['emergency_contact_phone'] ?? 'Not specified'); ?></td></tr>
            </table>
        </div>
        
        <!-- Employment Information -->
        <h2 class="profile-title"><i class="fas fa-briefcase"></i> Employment Information</h2>
        <div class="profile-card animate-profile">
            <table class="profile-table">
                <tr><td><b>Department:</b></td><td><?php echo htmlspecialchars($hr['Department'] ?? 'Human Resources'); ?></td></tr>
                <tr><td><b>Position:</b></td><td><?php echo htmlspecialchars($hr['position'] ?? 'HR Manager'); ?></td></tr>
                <tr><td><b>Role:</b></td><td><?php echo htmlspecialchars($hr['Role']); ?></td></tr>
                <tr><td><b>Employment Status:</b></td><td><?php echo htmlspecialchars($hr['employment_status'] ?? 'Full-time'); ?></td></tr>
                <tr><td><b>Joined Date:</b></td><td><?php echo !empty($hr['joining_date']) ? date('F j, Y', strtotime($hr['joining_date'])) : 'Not specified'; ?></td></tr>
            </table>
        </div>
        
        <!-- Employees Under Management -->
        <h2 class="profile-title"><i class="fas fa-users"></i> Employees Under Management</h2>
        <div class="profile-card animate-profile">
            <?php if ($employees_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Joining Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($employee = $employees_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($employee['Employee_ID']); ?></td>
                            <td><?php echo htmlspecialchars($employee['Name']); ?></td>
                            <td><?php echo htmlspecialchars($employee['Department']); ?></td>
                            <td><?php echo htmlspecialchars($employee['position'] ?? 'Not specified'); ?></td>
                            <td><?php echo !empty($employee['Joining_Date']) ? date('M d, Y', strtotime($employee['Joining_Date'])) : 'Not specified'; ?></td>
                            <td>
                                <a href="view_employee.php?id=<?php echo $employee['Employee_ID']; ?>" class="btn btn-primary" style="padding:5px 10px; font-size:12px;">View</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No employees are currently under your management.</p>
            <?php endif; ?>
        </div>
        
        <!-- Training Programs Created -->
        <h2 class="profile-title"><i class="fas fa-graduation-cap"></i> Training Programs Created</h2>
        <div class="profile-card animate-profile">
            <?php if ($training_result->num_rows > 0): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Program Name</th>
                            <th>Skills</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($program = $training_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($program['Training_ID']); ?></td>
                            <td><?php echo htmlspecialchars($program['Program_Name']); ?></td>
                            <td><?php echo htmlspecialchars($program['skills']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($program['Start_Date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($program['End_Date'])); ?></td>
                            <td>
                                <a href="view_training.php?id=<?php echo $program['Training_ID']; ?>" class="btn btn-primary" style="padding:5px 10px; font-size:12px;">View</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>You haven't created any training programs yet.</p>
                <button class="edit-btn" onclick="location.href='add_training_program.php'">Add Training Program</button>
            <?php endif; ?>
        </div>
        
        <!-- User Credentials Section -->
        <h2 class="profile-title"><i class="fas fa-lock"></i> Account Credentials</h2>
        <div class="profile-card animate-profile">
            <table class="profile-table">
                <tr><td><b>Username:</b></td><td><?php echo htmlspecialchars($hr['Username']); ?></td></tr>
                <tr><td><b>Password:</b></td><td>******** (Hidden for security)</td></tr>
            </table>
            <button class="edit-btn" onclick="location.href='edit_hr_credentials.php'">Edit Credentials</button>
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