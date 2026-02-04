<?php
session_start();
include 'config.php';
include 'hr_sidebar.php';

// Ensure user is logged in and is HR
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'HR') {
    echo "<script>alert('Access denied!'); window.location.href='login.php';</script>";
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
$verify_query = $conn->prepare("SELECT e.*, u.User_ID FROM employees e LEFT JOIN users u ON e.User_ID = u.User_ID WHERE e.Employee_ID = ? AND e.HR_Manager_ID = ?");
$verify_query->bind_param("ii", $employee_id, $hr_user_id);
$verify_query->execute();
$verify_result = $verify_query->get_result();

if ($verify_result->num_rows == 0) {
    echo "<script>alert('You do not have permission to view this employee!'); window.location.href='hr_profile.php';</script>";
    exit();
}

$employee = $verify_result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $training_id = $_POST['training_id'];
    $skill_name = trim($_POST['skill_name']);
    
    if (empty($skill_name)) {
        $error = "Skill name is required";
    } else {
        // Insert the skill
        $insert_query = $conn->prepare("INSERT INTO training_skills (user_id, training_id, skill_name) VALUES (?, ?, ?)");
        $insert_query->bind_param("iis", $employee['User_ID'], $training_id, $skill_name);
        
        if ($insert_query->execute()) {
            echo "<script>alert('Skill added successfully!'); window.location.href='view_employee.php?id=" . $employee_id . "';</script>";
            exit();
        } else {
            $error = "Error adding skill: " . $conn->error;
        }
    }
}

// Fetch completed training programs
$trainings_query = $conn->prepare("
    SELECT DISTINCT tp.Training_ID, tp.Program_Name 
    FROM training_programs tp
    JOIN course_completion cc ON tp.Training_ID = cc.training_id
    WHERE cc.user_id = ? AND cc.completion_status = 'Completed'
    ORDER BY tp.Program_Name ASC
");

if ($employee['User_ID']) {
    $trainings_query->bind_param("i", $employee['User_ID']);
    $trainings_query->execute();
    $trainings_result = $trainings_query->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Add Employee Skill</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 20px auto;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #2c3e50;
            font-weight: 500;
        }
        
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .error-message {
            color: #e74c3c;
            margin-bottom: 15px;
        }
        
        .btn-container {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="main-content">
        <h2><i class="fas fa-plus-circle"></i> Add Employee Skill</h2>
        
        <div class="form-container">
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="training_id">Select Training Program:</label>
                    <select name="training_id" id="training_id" required>
                        <option value="">Select a training program</option>
                        <?php 
                        if ($employee['User_ID'] && $trainings_result->num_rows > 0):
                            while ($training = $trainings_result->fetch_assoc()):
                        ?>
                            <option value="<?php echo $training['Training_ID']; ?>">
                                <?php echo htmlspecialchars($training['Program_Name']); ?>
                            </option>
                        <?php 
                            endwhile;
                        endif;
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="skill_name">Skill Name:</label>
                    <input type="text" name="skill_name" id="skill_name" required 
                           placeholder="Enter the skill acquired from this training">
                </div>
                
                <div class="btn-container">
                    <button type="submit" class="btn btn-primary">Add Skill</button>
                    <a href="view_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
    function toggleSidebar() {
        document.querySelector('.sidebar').classList.toggle('expanded');
        document.querySelector('.main-content').classList.toggle('expanded');
    }
    </script>
</body>
</html>