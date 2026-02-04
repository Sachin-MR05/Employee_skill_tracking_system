<?php
session_start();
include 'config.php';
include 'hr_sidebar.php';

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Please log in first!'); window.location.href='login.php';</script>";
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>alert('Invalid employee ID!'); window.location.href='hr_profile.php';</script>";
    exit();
}

$employee_id = $_GET['id'];
$hr_user_id = $_SESSION['user_id'];

// Verify employee
$verify_query = $conn->prepare("SELECT * FROM employees WHERE Employee_ID = ? AND HR_Manager_ID = ?");
$verify_query->bind_param("ii", $employee_id, $hr_user_id);
$verify_query->execute();
$verify_result = $verify_query->get_result();

if ($verify_result->num_rows == 0) {
    echo "<script>alert('You do not have permission to enroll this employee!'); window.location.href='hr_profile.php';</script>";
    exit();
}

$employee = $verify_result->fetch_assoc();

// Get available training programs
$training_query = $conn->prepare("SELECT Training_ID, Program_Name, Description, Start_Date, End_Date FROM training_programs WHERE Start_Date >= CURDATE() ORDER BY Start_Date");
$training_query->execute();
$training_result = $training_query->get_result();

// Handle form submission
if ($_POST) {
    $training_id = $_POST['training_id'];
    
    if (!empty($training_id)) {
        // Check if already enrolled
        $check_query = $conn->prepare("SELECT * FROM enrollments WHERE user_id = ? AND training_id = ?");
        $check_query->bind_param("ii", $employee['User_ID'], $training_id);
        $check_query->execute();
        $check_result = $check_query->get_result();
        
        if ($check_result->num_rows > 0) {
            $error = "Employee is already enrolled in this training program.";
        } else {
            // Enroll employee
            $enroll_query = $conn->prepare("INSERT INTO enrollments (user_id, training_id, enrollment_date) VALUES (?, ?, CURDATE())");
            $enroll_query->bind_param("ii", $employee['User_ID'], $training_id);
            
            if ($enroll_query->execute()) {
                echo "<script>alert('Employee enrolled successfully!'); window.location.href='view_employee.php?id={$employee_id}';</script>";
                exit();
            } else {
                $error = "Error enrolling employee: " . $conn->error;
            }
        }
    } else {
        $error = "Please select a training program.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Enroll Employee in Training</title>
    <link rel="stylesheet" href="hr_style.css">
    <style>
        .form-container {
            max-width: 700px;
            margin: 20px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        .training-option {
            padding: 5px 0;
        }
        .training-info {
            font-size: 14px;
            color: #666;
            margin-top: 5px;
        }
        .btn {
            padding: 10px 20px;
            margin: 5px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: #007bff; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        .error { color: red; margin-bottom: 15px; }
        .no-programs {
            text-align: center;
            color: #666;
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="form-container">
            <h2>Enroll <?php echo htmlspecialchars($employee['Name']); ?> in Training</h2>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($training_result->num_rows > 0): ?>
            <form method="POST">
                <div class="form-group">
                    <label for="training_id">Select Training Program:</label>
                    <select id="training_id" name="training_id" required>
                        <option value="">-- Select a training program --</option>
                        <?php while ($training = $training_result->fetch_assoc()): ?>
                        <option value="<?php echo $training['Training_ID']; ?>">
                            <?php echo htmlspecialchars($training['Program_Name']); ?> 
                            (<?php echo date('M d, Y', strtotime($training['Start_Date'])); ?> - <?php echo date('M d, Y', strtotime($training['End_Date'])); ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">Enroll Employee</button>
                <a href="view_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-secondary">Cancel</a>
            </form>
            <?php else: ?>
            <div class="no-programs">
                <p>No upcoming training programs available for enrollment.</p>
                <a href="view_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-secondary">Go Back</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>