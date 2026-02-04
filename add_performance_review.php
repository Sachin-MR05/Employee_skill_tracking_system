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
    echo "<script>alert('You do not have permission to review this employee!'); window.location.href='hr_profile.php';</script>";
    exit();
}

$employee = $verify_result->fetch_assoc();

// Handle form submission
if ($_POST) {
    $review_date = $_POST['review_date'];
    $performance_rating = $_POST['performance_rating'];
    $comments = trim($_POST['comments']);
    
    if (!empty($review_date) && !empty($performance_rating) && !empty($comments)) {
        $insert_query = $conn->prepare("INSERT INTO performance_reviews (employee_id, hr_manager_id, review_date, performance_rating, comments) VALUES (?, ?, ?, ?, ?)");
        $insert_query->bind_param("iisis", $employee_id, $hr_user_id, $review_date, $performance_rating, $comments);
        
        if ($insert_query->execute()) {
            echo "<script>alert('Performance review added successfully!'); window.location.href='view_employee.php?id={$employee_id}';</script>";
            exit();
        } else {
            $error = "Error adding performance review: " . $conn->error;
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Add Performance Review</title>
    <link rel="stylesheet" href="hr_style.css">
    <style>
        .form-container {
            max-width: 600px;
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
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        .rating-options {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .rating-options label {
            margin: 0;
            font-weight: normal;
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
    </style>
</head>
<body>
    <div class="main-content">
        <div class="form-container">
            <h2>Add Performance Review for <?php echo htmlspecialchars($employee['Name']); ?></h2>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="review_date">Review Date:</label>
                    <input type="date" id="review_date" name="review_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="performance_rating">Performance Rating (1-5):</label>
                    <select id="performance_rating" name="performance_rating" required>
                        <option value="">Select Rating</option>
                        <option value="1">1 - Poor</option>
                        <option value="2">2 - Below Average</option>
                        <option value="3">3 - Average</option>
                        <option value="4">4 - Good</option>
                        <option value="5">5 - Excellent</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="comments">Comments:</label>
                    <textarea id="comments" name="comments" placeholder="Enter detailed performance review comments..." required></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">Add Review</button>
                <a href="view_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>