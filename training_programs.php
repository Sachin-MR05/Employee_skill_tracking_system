<?php

ob_start(); // Start output buffering
session_start();
include 'config.php';
// Database connection

// Delete Training Program
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    
    // Delete associated skills first to maintain referential integrity
    $conn->query("DELETE FROM training_skills WHERE training_id='$id'");
    
    // Then delete the training program
    $conn->query("DELETE FROM training_programs WHERE Training_ID='$id'");
    
    header("Location: training_programs.php?deleted=1");
    exit;
}

// View details of training program
$program_details = null;
if (isset($_GET['view_id'])) {
    $id = $_GET['view_id'];
    $result = $conn->query("SELECT * FROM training_programs WHERE Training_ID='$id'");
    $program_details = $result->fetch_assoc();
    
    // Get associated skills
    $skills_result = $conn->query("SELECT skill_name FROM training_skills WHERE training_id='$id'");
    $skills_array = [];
    while($skill = $skills_result->fetch_assoc()) {
        $skills_array[] = $skill['skill_name'];
    }
    $program_details['skills_array'] = $skills_array;
}

// View employees list for a training program
$employees_list = null;
$training_info = null;
if (isset($_GET['employees_id'])) {
    $training_id = $_GET['employees_id'];
    
    // Get training program info
    $training_result = $conn->query("SELECT * FROM training_programs WHERE Training_ID='$training_id'");
    $training_info = $training_result->fetch_assoc();
    
    // Get enrolled employees with attendance data
    $employees_query = "
        SELECT 
            e.Name as employee_name,
            e.Email as employee_email,
            e.Department,
            enr.enrollment_date,
            COALESCE(cc.attendance_percentage, 0) as attendance_percentage,
            COALESCE(cc.completion_status, 'Not Started') as completion_status,
            COALESCE(cc.certification_status, 'Not Eligible') as certification_status,
            tp.Start_Date,
            tp.End_Date,
            DATEDIFF(CURDATE(), tp.Start_Date) + 1 as days_since_start,
            DATEDIFF(tp.End_Date, tp.Start_Date) + 1 as total_days
        FROM enrollments enr
        JOIN users u ON enr.user_id = u.User_ID
        JOIN employees e ON u.User_ID = e.User_ID
        JOIN training_programs tp ON enr.training_id = tp.Training_ID
        LEFT JOIN course_completion cc ON enr.user_id = cc.user_id AND enr.training_id = cc.training_id
        WHERE enr.training_id = '$training_id'
        ORDER BY e.Name
    ";
    
    $employees_result = $conn->query($employees_query);
    $employees_list = [];
    while($emp = $employees_result->fetch_assoc()) {
        $employees_list[] = $emp;
    }
}

// Download CSV functionality
if (isset($_GET['download_csv']) && isset($_GET['training_id'])) {
    $training_id = $_GET['training_id'];
    
    // Get training program name for filename
    $training_result = $conn->query("SELECT Program_Name FROM training_programs WHERE Training_ID='$training_id'");
    $training_name = $training_result->fetch_assoc()['Program_Name'];
    
    // Get employees data
    $csv_query = "
        SELECT 
            e.Name as employee_name,
            e.Email as employee_email,
            e.Department,
            enr.enrollment_date,
            COALESCE(cc.attendance_percentage, 0) as attendance_percentage,
            COALESCE(cc.completion_status, 'Not Started') as completion_status,
            COALESCE(cc.certification_status, 'Not Eligible') as certification_status,
            tp.Start_Date,
            tp.End_Date,
            DATEDIFF(CURDATE(), tp.Start_Date) + 1 as days_since_start,
            DATEDIFF(tp.End_Date, tp.Start_Date) + 1 as total_days
        FROM enrollments enr
        JOIN users u ON enr.user_id = u.User_ID
        JOIN employees e ON u.User_ID = e.User_ID
        JOIN training_programs tp ON enr.training_id = tp.Training_ID
        LEFT JOIN course_completion cc ON enr.user_id = cc.user_id AND enr.training_id = cc.training_id
        WHERE enr.training_id = '$training_id'
        ORDER BY e.Name
    ";
    
    $csv_result = $conn->query($csv_query);
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $training_name) . '_employees.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, [
        'Employee Name',
        'Email',
        'Department',
        'Enrollment Date',
        'Attendance Percentage',
        'Completion Status',
        'Certification Status',
        'Training Start Date',
        'Training End Date',
        'Days Since Start',
        'Total Training Days'
    ]);
    
    // CSV data
    while ($row = $csv_result->fetch_assoc()) {
        fputcsv($output, [
            $row['employee_name'],
            $row['employee_email'],
            $row['Department'],
            $row['enrollment_date'],
            $row['attendance_percentage'] . '%',
            $row['completion_status'],
            $row['certification_status'],
            $row['Start_Date'],
            $row['End_Date'],
            $row['days_since_start'],
            $row['total_days']
        ]);
    }
    
    fclose($output);
    exit;
}

// Get all existing skills for dropdown
$all_skills = [];
$skills_result = $conn->query("SELECT DISTINCT skill_name FROM training_skills ORDER BY skill_name");
while($skill = $skills_result->fetch_assoc()) {
    $all_skills[] = $skill['skill_name'];
}

// For training status charts
$completed_count = 0;
$ongoing_count = 0;
$upcoming_count = 0;

$today = date('Y-m-d');
$status_result = $conn->query("SELECT 
    COUNT(CASE WHEN End_Date < '$today' THEN 1 END) as completed,
    COUNT(CASE WHEN Start_Date <= '$today' AND End_Date >= '$today' THEN 1 END) as ongoing,
    COUNT(CASE WHEN Start_Date > '$today' THEN 1 END) as upcoming
    FROM training_programs");

if($status_row = $status_result->fetch_assoc()) {
    $completed_count = $status_row['completed'];
    $ongoing_count = $status_row['ongoing'];
    $upcoming_count = $status_row['upcoming'];
}

// Success message handling
$success_message = '';
if(isset($_GET['success'])) {
    $success_message = "Training program added successfully!";
}
if(isset($_GET['deleted'])) {
    $success_message = "Training program deleted successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Training Module</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<?php include 'hr_sidebar.php'; ?>  
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
<body>

    <div class="main-content">
        <h2><i class="fas fa-graduation-cap"></i> Training Programs Management</h2>
        
        <?php if(!empty($success_message)): ?>
        <div class="success-message">
            <?php echo $success_message; ?>
        </div>
        <?php endif; ?>
        
        <!-- Dashboard Overview Cards -->
        <div class="dashboard-cards">
            <div class="card">
                <div class="card-icon" style="color: #2ecc71;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>Completed</h3>
                <p><?php echo $completed_count; ?></p>
            </div>
            
            <div class="card">
                <div class="card-icon" style="color: #3498db;">
                    <i class="fas fa-spinner"></i>
                </div>
                <h3>Ongoing</h3>
                <p><?php echo $ongoing_count; ?></p>
            </div>
            
            <div class="card">
                <div class="card-icon" style="color: #f39c12;">
                    <i class="fas fa-hourglass"></i>
                </div>
                <h3>Upcoming</h3>
                <p><?php echo $upcoming_count; ?></p>
            </div>
            
            <div class="card">
                <div class="card-icon" style="color: #9b59b6;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>Total</h3>
                <p><?php echo $completed_count + $ongoing_count + $upcoming_count; ?></p>
            </div>
        </div>
        
        <!-- Training Charts -->
        <div class="chart-container">
            <h3><i class="fas fa-chart-pie"></i> Training Status Overview</h3>
            <canvas id="trainingChart"></canvas>
        </div>
        
        <!-- Add Training Program Button -->
        <div style="margin-bottom: 20px;">
            <a href="add_training_programs.php" class="btn">
                <i class="fas fa-plus-circle"></i> Add New Training Program
            </a>
        </div>
        
        <!-- Tabs for different views -->
        <div class="tab-container">
            <div class="tabs">
                <button id="tab-list" class="tab active">All Programs</button>
                <?php if($program_details): ?>
                <button id="tab-details" class="tab">Program Details</button>
                <?php endif; ?>
                <?php if($employees_list !== null): ?>
                <button id="tab-employees" class="tab">Enrolled Employees</button>
                <?php endif; ?>
            </div>
            
            <!-- All Programs Tab -->
            <div id="content-list" class="tab-content active">
                <table>
                    <tr>
                        <th>Program Name</th>
                        <th>Duration</th>
                        <th>Skills</th>
                        <th>Status</th>
                        <th>Enrolled Count</th>
                        <th>Actions</th>
                    </tr>
                    <?php
                    $today = date('Y-m-d');
                    $result = $conn->query("SELECT tp.*, COUNT(e.id) as enrolled_count 
                                           FROM training_programs tp 
                                           LEFT JOIN enrollments e ON tp.Training_ID = e.training_id 
                                           GROUP BY tp.Training_ID 
                                           ORDER BY tp.Start_Date DESC");
                    while ($row = $result->fetch_assoc()) {
                        // Determine status
                        $status = '';
                        $status_class = '';
                        
                        if($row['End_Date'] < $today) {
                            $status = 'Completed';
                            $status_class = 'status-completed';
                        } elseif($row['Start_Date'] <= $today && $row['End_Date'] >= $today) {
                            $status = 'Ongoing';
                            $status_class = 'status-ongoing';
                        } else {
                            $status = 'Upcoming';
                            $status_class = 'status-upcoming';
                        }
                        
                        // Format dates nicely
                        $start_date = date('M d, Y', strtotime($row['Start_Date']));
                        $end_date = date('M d, Y', strtotime($row['End_Date']));
                        
                        // Get skills
                        $skills_str = $row['skills'];
                        
                        echo "<tr>
                                <td>{$row['Program_Name']}</td>
                                <td>$start_date - $end_date</td>
                                <td>$skills_str</td>
                                <td><span class='program-status $status_class'>$status</span></td>
                                <td>{$row['enrolled_count']} employees</td>
                                <td class='action-buttons'>
                                  <a href='?view_id={$row['Training_ID']}' class='action-button view-btn' title='View Details'><i class='fas fa-eye'></i></a>
                                  <a href='?employees_id={$row['Training_ID']}' class='action-button btn-info' title='View Employees'><i class='fas fa-users'></i></a>
                                  <a href='?delete_id={$row['Training_ID']}' class='action-button delete-btn' onclick='return confirm(\"Are you sure you want to delete this program?\")' title='Delete'><i class='fas fa-trash'></i></a>
                                </td>
                              </tr>";
                    }
                    ?>
                </table>
            </div>
            
            <!-- Program Details Tab -->
            <?php if($program_details): ?>
            <div id="content-details" class="tab-content">
                <div class="details-card">
                    <h3><i class="fas fa-info-circle"></i> Program Details: <?php echo $program_details['Program_Name']; ?></h3>
                    
                    <div class="details-row">
                        <span class="details-label">Program Name:</span>
                        <span><?php echo $program_details['Program_Name']; ?></span>
                    </div>
                    
                    <div class="details-row">
                        <span class="details-label">Description:</span>
                        <span><?php echo $program_details['Description']; ?></span>
                    </div>
                    
                    <div class="details-row">
                        <span class="details-label">Start Date:</span>
                        <span><?php echo date('F d, Y', strtotime($program_details['Start_Date'])); ?></span>
                    </div>
                    
                    <div class="details-row">
                        <span class="details-label">End Date:</span>
                        <span><?php echo date('F d, Y', strtotime($program_details['End_Date'])); ?></span>
                    </div>
                    
                    <div class="details-row">
                        <span class="details-label">Duration:</span>
                        <span>
                            <?php 
                                $start = new DateTime($program_details['Start_Date']);
                                $end = new DateTime($program_details['End_Date']);
                                $interval = $start->diff($end);
                                echo $interval->days + 1 . ' days';
                            ?>
                        </span>
                    </div>
                    
                    <div class="details-row">
                        <span class="details-label">Status:</span>
                        <span>
                            <?php
                                $today = date('Y-m-d');
                                if($program_details['End_Date'] < $today) {
                                    echo '<span class="program-status status-completed">Completed</span>';
                                } elseif($program_details['Start_Date'] <= $today && $program_details['End_Date'] >= $today) {
                                    echo '<span class="program-status status-ongoing">Ongoing</span>';
                                } else {
                                    echo '<span class="program-status status-upcoming">Upcoming</span>';
                                }
                            ?>
                        </span>
                    </div>
                    
                    <div class="details-row">
                        <span class="details-label">Skills Provided:</span>
                        <div>
                            <?php
                                if(!empty($program_details['skills_array'])) {
                                    foreach($program_details['skills_array'] as $skill) {
                                        echo "<span class='skill-tag'>$skill</span>";
                                    }
                                } else {
                                    echo "No skills specified";
                                }
                            ?>
                        </div>
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <a href="training_programs.php" class="btn"><i class="fas fa-arrow-left"></i> Back to All Programs</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Enrolled Employees Tab -->
            <?php if($employees_list !== null): ?>
            <div id="content-employees" class="tab-content">
                <div class="details-card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h3><i class="fas fa-users"></i> Enrolled Employees: <?php echo $training_info['Program_Name']; ?></h3>
                        <div>
                            <a href="?download_csv=1&training_id=<?php echo $_GET['employees_id']; ?>" class="btn btn-success">
                                <i class="fas fa-download"></i> Download CSV
                            </a>
                            <a href="training_programs.php" class="btn">
                                <i class="fas fa-arrow-left"></i> Back to Programs
                            </a>
                        </div>
                    </div>
                    
                    <div class="training-info" style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                        <p><strong>Training Period:</strong> <?php echo date('M d, Y', strtotime($training_info['Start_Date'])) . ' - ' . date('M d, Y', strtotime($training_info['End_Date'])); ?></p>
                        <p><strong>Total Enrolled:</strong> <?php echo count($employees_list); ?> employees</p>
                        <p><strong>Days Since Start:</strong> <?php 
                            $days_since_start = max(0, (strtotime(date('Y-m-d')) - strtotime($training_info['Start_Date'])) / (60*60*24) + 1);
                            echo $days_since_start . ' days';
                        ?></p>
                    </div>
                    
                    <?php if(count($employees_list) > 0): ?>
                    <table>
                        <tr>
                            <th>Employee Name</th>
                            <th>Email</th>
                            <th>Department</th>
                            <th>Enrollment Date</th>
                            <th>Attendance %</th>
                            <th>Completion Status</th>
                            <th>Certification Status</th>
                            <th>Days Attended</th>
                        </tr>
                        <?php foreach($employees_list as $employee): ?>
                        <tr>
                            <td><?php echo $employee['employee_name']; ?></td>
                            <td><?php echo $employee['employee_email']; ?></td>
                            <td><?php echo $employee['Department']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($employee['enrollment_date'])); ?></td>
                            <td>
                                <span style="color: <?php echo $employee['attendance_percentage'] >= 70 ? '#2ecc71' : '#e74c3c'; ?>;">
                                    <?php echo $employee['attendance_percentage']; ?>%
                                </span>
                            </td>
                            <td>
                                <span class="program-status <?php 
                                    echo $employee['completion_status'] == 'Completed' ? 'status-completed' : 
                                        ($employee['completion_status'] == 'Incomplete' ? 'status-upcoming' : 'status-ongoing'); 
                                ?>">
                                    <?php echo $employee['completion_status']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="program-status <?php 
                                    echo $employee['certification_status'] == 'Eligible' ? 'status-completed' : 'status-upcoming'; 
                                ?>">
                                    <?php echo $employee['certification_status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                    $attended_days = ($employee['attendance_percentage'] / 100) * $employee['total_days'];
                                    echo round($attended_days) . '/' . $employee['total_days']; 
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                    <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 15px;"></i>
                        <h3>No Employees Enrolled</h3>
                        <p>No employees have been enrolled in this training program yet.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Tab functionality
        document.getElementById('tab-list').addEventListener('click', function() {
            showTab('list');
        });
        <?php if($program_details): ?>
        document.getElementById('tab-details').addEventListener('click', function() {
            showTab('details');
        });
        <?php endif; ?>
        <?php if($employees_list !== null): ?>
        document.getElementById('tab-employees').addEventListener('click', function() {
            showTab('employees');
        });
        <?php endif; ?>
        
        function showTab(tabName) {
            // Hide all tabs
            var tabContents = document.getElementsByClassName('tab-content');
            for (var i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }
            
            // Deactivate all tab buttons
            var tabs = document.getElementsByClassName('tab');
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove('active');
            }
            
            // Show the selected tab
            document.getElementById('content-' + tabName).classList.add('active');
            document.getElementById('tab-' + tabName).classList.add('active');
        }
        
        // Initialize page based on URL params
        window.onload = function() {
            <?php if($employees_list !== null): ?>
            showTab('employees');
            <?php elseif($program_details): ?>
            showTab('details');
            <?php else: ?>
            showTab('list');
            <?php endif; ?>
        };
        
        // Sidebar toggle
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
            document.querySelector('.main-content').classList.toggle('expanded');
        }

        // Charts
        var ctx = document.getElementById('trainingChart').getContext('2d');
        var trainingChart = new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Completed', 'Ongoing', 'Upcoming'],
                datasets: [{
                    data: [<?php echo "$completed_count, $ongoing_count, $upcoming_count"; ?>],
                    backgroundColor: ['#2ecc71', '#3498db', '#f39c12']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                }
            }
        });
    </script>
</body>

    <style>
        /* Dashboard Cards */
        .dashboard-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card {
            background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2ecc71, #f39c12, #9b59b6);
        }
        
        .card:hover { 
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }
        
        .card-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            transition: transform 0.3s ease;
        }
        
        .card:hover .card-icon {
            transform: scale(1.1);
        }
        
        .card h3 {
            margin: 10px 0;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .card p {
            font-size: 2rem;
            font-weight: bold;
            margin: 0;
            color: #34495e;
        }
        
        /* Success Messages */
        .success-message {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 5px solid #28a745;
            animation: slideInDown 0.5s ease, fadeOut 5s 3s forwards;
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2);
        }
        
        @keyframes slideInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @keyframes fadeOut {
            0% { opacity: 1; }
            70% { opacity: 1; }
            100% { opacity: 0; }
        }
        
        /* Chart Container */
        .chart-container {
            height: 400px;
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            position: relative;
        }
        
        .chart-container h3 {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        /* Button Styles */
        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(52, 152, 219, 0.4);
        }
        
        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
        }
        
        .btn-success:hover {
            box-shadow: 0 8px 25px rgba(46, 204, 113, 0.4);
        }
        
        /* Tab Container */
        .tab-container {
            margin-bottom: 30px;
        }
        
        .tabs {
            display: flex;
            background-color: white;
            border-radius: 10px 10px 0 0;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        
        .tab {
            padding: 15px 25px;
            cursor: pointer;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: none;
            outline: none;
            transition: all 0.3s ease;
            flex: 1;
            text-align: center;
            font-weight: 600;
            color: #495057;
            position: relative;
        }
        
        .tab::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 0;
            height: 3px;
            background: linear-gradient(90deg, #3498db, #2ecc71);
            transition: width 0.3s ease;
        }
        
        .tab:hover {
            background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
        }
        
        .tab.active {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }
        
        .tab.active::after {
            width: 80%;
        }
        
        .tab-content {
            display: none;
            padding: 30px;
            background-color: white;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            min-height: 400px;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeInUp 0.4s ease;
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
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background-color: white;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        
        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid #f2f2f2;
        }
        
        th {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            color: #2c3e50;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }
        
        tr {
            transition: all 0.3s ease;
        }
        
        tr:hover {
            background: linear-gradient(135deg, #f8f9fa 0%, #e3f2fd 100%);
            transform: scale(1.01);
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        
        .action-button {
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            color: white;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .action-button:hover {
            transform: translateY(-2px);
        }
        
        .view-btn {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            box-shadow: 0 4px 10px rgba(46, 204, 113, 0.3);
        }
        
        .view-btn:hover {
            box-shadow: 0 6px 15px rgba(46, 204, 113, 0.4);
        }
        
        .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
            box-shadow: 0 4px 10px rgba(23, 162, 184, 0.3);
        }
        
        .btn-info:hover {
            box-shadow: 0 6px 15px rgba(23, 162, 184, 0.4);
        }
        
        .delete-btn {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            box-shadow: 0 4px 10px rgba(231, 76, 60, 0.3);
        }
        
        .delete-btn:hover {
            box-shadow: 0 6px 15px rgba(231, 76, 60, 0.4);
        }
        
        /* Program Status */
        .program-status {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-block;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-completed {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-ongoing {
            background: linear-gradient(135deg, #cce5ff 0%, #b3d9ff 100%);
            color: #004085;
            border: 1px solid #b3d9ff;
        }
        
        .status-upcoming {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        /* Details Card */
        .details-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            position: relative;
        }
        
        .details-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3498db, #2ecc71);
            border-radius: 15px 15px 0 0;
        }
        
        .details-card h3 {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .details-row {
            display: grid;
            grid-template-columns: 180px 1fr;
            margin-bottom: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #f8f9fa;
        }
        
        .details-label {
            font-weight: 700;
            color: #495057;
            text-transform: uppercase;
            font-size: 0.9rem;
            letter-spacing: 0.5px;
        }
        
        .details-row span:last-child {
            color: #6c757d;
        }
        
        .skill-tag {
            display: inline-block;
            background: linear-gradient(135deg, #e1f5fe 0%, #b3e5fc 100%);
            color: #0277bd;
            border-radius: 20px;
            padding: 6px 12px;
            margin-right: 8px;
            margin-bottom: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid #b3e5fc;
            transition: all 0.3s ease;
        }
        
        .skill-tag:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 10px rgba(2, 119, 189, 0.2);
        }
        
        /* Training Info Section */
        .training-info {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border-left: 5px solid #3498db;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }
        
        .training-info p {
            margin: 8px 0;
            color: #495057;
        }
        
        .training-info strong {
            color: #2c3e50;
        }
        
        /* Enhanced Responsive Design */
        @media (max-width: 1200px) {
            .dashboard-cards {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            }
            
            .details-row {
                grid-template-columns: 1fr;
                gap: 5px;
            }
            
            .details-label {
                margin-bottom: 3px;
            }
        }
        
        @media (max-width: 768px) {
            .dashboard-cards {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 15px;
            }
            
            .card {
                padding: 20px;
            }
            
            .card-icon {
                font-size: 2.5rem;
            }
            
            .tabs {
                flex-direction: column;
            }
            
            .tab {
                text-align: left;
                padding: 12px 20px;
            }
            
            .tab-content {
                padding: 20px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            table {
                font-size: 0.9rem;
            }
            
            th, td {
                padding: 10px 12px;
            }
            
            .chart-container {
                height: 300px;
                padding: 20px;
            }
        }
        
        /* Empty State Styling */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #dee2e6;
        }
        
        .empty-state h3 {
            color: #495057;
            margin-bottom: 10px;
        }
        
        /* Enhanced Loading States */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Attendance Percentage Styling */
        .attendance-good {
            color: #27ae60 !important;
            font-weight: bold;
        }
        
        .attendance-warning {
            color: #f39c12 !important;
            font-weight: bold;
        }
        
        .attendance-poor {
            color: #e74c3c !important;
            font-weight: bold;
        }
        
        /* Enhanced Tooltips */
        [title] {
            position: relative;
        }
        
        [title]:hover::after {
            content: attr(title);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: #2c3e50;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            white-space: nowrap;
            z-index: 1000;
            animation: fadeInTooltip 0.3s ease;
        }
        
        @keyframes fadeInTooltip {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(5px);
            }
            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }
    </style>

    <script>
        // Enhanced Tab functionality with smooth transitions
        function initializeTabs() {
            const tabButtons = document.querySelectorAll('.tab');
            const tabContents = document.querySelectorAll('.tab-content');
            
            tabButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const tabName = this.id.replace('tab-', '');
                    showTab(tabName);
                });
            });
        }
        
        function showTab(tabName) {
            // Hide all tabs with fade effect
            const tabContents = document.getElementsByClassName('tab-content');
            for (let i = 0; i < tabContents.length; i++) {
                tabContents[i].classList.remove('active');
            }
            
            // Deactivate all tab buttons
            const tabs = document.getElementsByClassName('tab');
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove('active');
            }
            
            // Show the selected tab with animation
            setTimeout(() => {
                const targetContent = document.getElementById('content-' + tabName);
                const targetTab = document.getElementById('tab-' + tabName);
                
                if (targetContent) targetContent.classList.add('active');
                if (targetTab) targetTab.classList.add('active');
            }, 50);
        }
        
        // Enhanced Sidebar toggle with animation
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');
            const toggleBtn = document.querySelector('.sidebar-toggle');
            
            if (sidebar && mainContent) {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
                
                // Animate toggle button
                if (toggleBtn) {
                    toggleBtn.style.transform = sidebar.classList.contains('collapsed') 
                        ? 'rotate(90deg)' 
                        : 'rotate(0deg)';
                }
            }
        }
        
        // Enhanced Chart initialization
        function initializeChart() {
            const canvas = document.getElementById('trainingChart');
            if (!canvas) return;
            
            const ctx = canvas.getContext('2d');
            
            // Get data from PHP variables (these should be defined in the PHP file)
            const completedCount = window.completedCount || 0;
            const ongoingCount = window.ongoingCount || 0;
            const upcomingCount = window.upcomingCount || 0;
            
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['Completed', 'Ongoing', 'Upcoming'],
                    datasets: [{
                        data: [completedCount, ongoingCount, upcomingCount],
                        backgroundColor: [
                            'linear-gradient(135deg, #2ecc71 0%, #27ae60 100%)',
                            'linear-gradient(135deg, #3498db 0%, #2980b9 100%)',
                            'linear-gradient(135deg, #f39c12 0%, #e67e22 100%)'
                        ],
                        borderWidth: 0,
                        hoverOffset: 10
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                usePointStyle: true,
                                pointStyle: 'circle',
                                padding: 20,
                                font: {
                                    size: 14,
                                    weight: '600'
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0,0,0,0.8)',
                            titleColor: 'white',
                            bodyColor: 'white',
                            borderColor: 'rgba(255,255,255,0.1)',
                            borderWidth: 1,
                            cornerRadius: 8,
                            displayColors: false
                        }
                    },
                    animation: {
                        animateRotate: true,
                        animateScale: true,
                        duration: 1500,
                        easing: 'easeOutQuart'
                    }
                }
            });
        }
        
        // Enhanced form validation
        function validateDates() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            
            if (!startDateInput || !endDateInput) return;
            
            function checkDates() {
                const startDate = new Date(startDateInput.value);
                const endDate = new Date(endDateInput.value);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (startDate && endDate) {
                    if (startDate > endDate) {
                        showNotification('End date cannot be before start date', 'error');
                        endDateInput.value = '';
                        return false;
                    }
                    
                    if (startDate < today) {
                        showNotification('Start date cannot be in the past', 'warning');
                    }
                }
                return true;
            }
            
            endDateInput.addEventListener('change', checkDates);
            startDateInput.addEventListener('change', checkDates);
        }
        
        // Enhanced notification system
        function showNotification(message, type = 'info', duration = 5000) {
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.textContent = message;
            
            const styles = {
                position: 'fixed',
                top: '20px',
                right: '20px',
                padding: '15px 20px',
                borderRadius: '8px',
                color: 'white',
                fontWeight: '600',
                zIndex: '10000',
                transform: 'translateX(400px)',
                transition: 'transform 0.3s ease',
                maxWidth: '300px',
                boxShadow: '0 8px 25px rgba(0,0,0,0.2)'
            };
            
            Object.assign(notification.style, styles);
            
            // Set background based on type
            const backgrounds = {
                success: 'linear-gradient(135deg, #27ae60 0%, #2ecc71 100%)',
                error: 'linear-gradient(135deg, #e74c3c 0%, #c0392b 100%)',
                warning: 'linear-gradient(135deg, #f39c12 0%, #e67e22 100%)',
                info: 'linear-gradient(135deg, #3498db 0%, #2980b9 100%)'
            };
            
            notification.style.background = backgrounds[type] || backgrounds.info;
            
            document.body.appendChild(notification);
            
            // Slide in
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // Slide out and remove
            setTimeout(() => {
                notification.style.transform = 'translateX(400px)';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, duration);
        }
        
        // Enhanced table interactions
        function enhanceTableInteractions() {
            const tables = document.querySelectorAll('table');
            
            tables.forEach(table => {
                const rows = table.querySelectorAll('tbody tr');
                
                rows.forEach(row => {
                    // Add hover effects
                    row.addEventListener('mouseenter', function() {
                        this.style.boxShadow = '0 4px 15px rgba(0,0,0,0.1)';
                        this.style.zIndex = '1';
                    });
                    
                    row.addEventListener('mouseleave', function() {
                        this.style.boxShadow = 'none';
                        this.style.zIndex = 'auto';
                    });
                });
            });
        }
        
        // Attendance percentage color coding
        function colorCodeAttendance() {
            const attendanceCells = document.querySelectorAll('td:nth-child(5)'); // Assuming attendance is 5th column
            
            attendanceCells.forEach(cell => {
                const text = cell.textContent.trim();
                const percentage = parseInt(text);
                
                if (!isNaN(percentage)) {
                    cell.classList.remove('attendance-good', 'attendance-warning', 'attendance-poor');
                    
                    if (percentage >= 80) {
                        cell.classList.add('attendance-good');
                    } else if (percentage >= 60) {
                        cell.classList.add('attendance-warning');
                    } else {
                        cell.classList.add('attendance-poor');
                    }
                }
            });
        }
        
        // CSV download with loading animation
        function enhanceCSVDownload() {
            const csvButtons = document.querySelectorAll('a[href*="download_csv"]');
            
            csvButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing Download...';
                    this.style.pointerEvents = 'none';
                    
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.style.pointerEvents = 'auto';
                        showNotification('CSV download started successfully!', 'success');
                    }, 2000);
                });
            });
        }
        
        // Initialize all enhancements
        function initializeEnhancements() {
            initializeTabs();
            initializeChart();
            validateDates();
            enhanceTableInteractions();
            colorCodeAttendance();
            enhanceCSVDownload();
            
            // Add loading states for AJAX operations
            const deleteButtons = document.querySelectorAll('.delete-btn');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this training program?')) {
                        e.preventDefault();
                        return false;
                    }
                    
                    // Show loading overlay
                    const loadingOverlay = document.createElement('div');
                    loadingOverlay.className = 'loading-overlay';
                    loadingOverlay.innerHTML = '<div class="loading-spinner"></div>';
                    document.body.appendChild(loadingOverlay);
                });
            });
        }
        
        // Page initialization
        document.addEventListener('DOMContentLoaded', function() {
            initializeEnhancements();
            
            // Initialize page based on URL params (this should be customized based on PHP logic)
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('employees_id')) {
                showTab('employees');
            } else if (urlParams.has('view_id')) {
                showTab('details');
            } else {
                showTab('list');
            }
        });
        
        // Auto-refresh functionality for real-time updates
        function autoRefresh() {
            setInterval(() => {
                // Only refresh if no modals or forms are open
                if (!document.querySelector('.modal.show') && !document.activeElement.matches('input, textarea')) {
                    // Refresh chart data silently
                    initializeChart();
                    colorCodeAttendance();
                }
            }, 30000); // Refresh every 30 seconds
        }
        
        // Initialize auto-refresh
        setTimeout(autoRefresh, 5000);
    </script>

</html>