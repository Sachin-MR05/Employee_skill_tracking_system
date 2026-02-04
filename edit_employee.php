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

// Verify employee and get current data
$verify_query = $conn->prepare("SELECT * FROM employees WHERE Employee_ID = ? AND HR_Manager_ID = ?");
$verify_query->bind_param("ii", $employee_id, $hr_user_id);
$verify_query->execute();
$result = $verify_query->get_result();

if ($result->num_rows == 0) {
    echo "<script>alert('You do not have permission to edit this employee!'); window.location.href='hr_profile.php';</script>";
    exit();
}

$employee = $result->fetch_assoc();

// Handle form submission
if ($_POST) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department = trim($_POST['department']);
    $position = trim($_POST['position']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $postal_code = trim($_POST['postal_code']);
    $country = trim($_POST['country']);
    
    $update_query = $conn->prepare("UPDATE employees SET Name=?, Email=?, Phone=?, Department=?, position=?, address=?, city=?, state=?, postal_code=?, country=? WHERE Employee_ID=?");
    $update_query->bind_param("ssssssssssi", $name, $email, $phone, $department, $position, $address, $city, $state, $postal_code, $country, $employee_id);
    
    if ($update_query->execute()) {
        echo "<script>alert('Employee updated successfully!'); window.location.href='view_employee.php?id={$employee_id}';</script>";
        exit();
    } else {
        $error = "Error updating employee: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Employee</title>
    <link rel="stylesheet" href="hr_style.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 20px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            flex: 1;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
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
            <h2>Edit Employee: <?php echo htmlspecialchars($employee['Name']); ?></h2>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Name:</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($employee['Name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($employee['Email']); ?>" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone:</label>
                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($employee['Phone']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="department">Department:</label>
                        <input type="text" id="department" name="department" value="<?php echo htmlspecialchars($employee['Department']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="position">Position:</label>
                        <input type="text" id="position" name="position" value="<?php echo htmlspecialchars($employee['position']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">Address:</label>
                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($employee['address']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City:</label>
                        <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($employee['city']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="state">State:</label>
                        <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($employee['state']); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="postal_code">Postal Code:</label>
                        <input type="text" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($employee['postal_code']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="country">Country:</label>
                        <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($employee['country']); ?>">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary">Update Employee</button>
                <a href="view_employee.php?id=<?php echo $employee_id; ?>" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </div>
</body>
</html>