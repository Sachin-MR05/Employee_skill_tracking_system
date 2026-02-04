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
$query = $conn->prepare("SELECT u.Username FROM users u WHERE u.User_ID = ?");
$query->bind_param("i", $hr_user_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
} else {
    echo "<script>alert('User not found!'); window.location.href='hr_dashboard.php';</script>";
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $current_password = $_POST['current_password'];
    $new_username = trim($_POST['new_username']);
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Check if the current password is correct (using password_verify for hashed passwords)
    $password_query = $conn->prepare("SELECT Password FROM users WHERE User_ID = ?");
    $password_query->bind_param("i", $hr_user_id);
    $password_query->execute();
    $password_result = $password_query->get_result();
    $password_data = $password_result->fetch_assoc();
    
    // First check if the password in the database is hashed (starts with $2y$)
    $stored_password = $password_data['Password'];
    $password_is_hashed = (substr($stored_password, 0, 4) === '$2y$');
    
    // Verify password - either using password_verify for hashed passwords or direct comparison for plain text
    $password_correct = $password_is_hashed 
        ? password_verify($current_password, $stored_password)
        : ($current_password === $stored_password);
    
    if (!$password_correct) {
        $error_message = "Current password is incorrect";
    } else {
        $update_fields = [];
        $params = [];
        $types = "";
        
        // Check if username needs to be updated
        if (!empty($new_username) && $new_username !== $user['Username']) {
            // Check if the new username already exists
            $check_username = $conn->prepare("SELECT COUNT(*) as count FROM users WHERE Username = ? AND User_ID != ?");
            $check_username->bind_param("si", $new_username, $hr_user_id);
            $check_username->execute();
            $username_result = $check_username->get_result();
            $username_exists = $username_result->fetch_assoc()['count'] > 0;
            
            if ($username_exists) {
                $error_message = "Username already exists. Please choose another one.";
            } else {
                $update_fields[] = "Username = ?";
                $params[] = $new_username;
                $types .= "s";
            }
        }
        
        // Check if password needs to be updated
        if (!empty($new_password)) {
            if (strlen($new_password) < 8) {
                $error_message = "Password must be at least 8 characters long";
            } elseif ($new_password !== $confirm_password) {
                $error_message = "New password and confirmation do not match";
            } else {
                // Hash the new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_fields[] = "Password = ?";
                $params[] = $hashed_password;
                $types .= "s";
            }
        }
        
        // If there are no errors and fields to update, proceed with the update
        if (empty($error_message) && !empty($update_fields)) {
            $sql = "UPDATE users SET " . implode(", ", $update_fields) . " WHERE User_ID = ?";
            $types .= "i";
            $params[] = $hr_user_id;
            
            $update_query = $conn->prepare($sql);
            $update_query->bind_param($types, ...$params);
            
            if ($update_query->execute()) {
                $success_message = "Credentials updated successfully!";
                // If username was changed, update it in the session as well
                if (!empty($new_username) && $new_username !== $user['Username']) {
                    $_SESSION['username'] = $new_username;
                }
                
                // Redirect after a short delay to show the success message
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'hr_profile.php';
                    }, 2000);
                </script>";
            } else {
                $error_message = "Error updating credentials: " . $conn->error;
            }
        } elseif (empty($update_fields)) {
            $error_message = "No changes were made";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit HR Credentials</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .form-title {
            color: #2c3e50;
            text-align: center;
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
        }
        
        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #e1e4e8;
            border-radius: 4px;
            font-size: 14px;
            transition: border 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #3498db;
            outline: none;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }
        
        .password-toggle {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #7f8c8d;
        }
        
        .button-group {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .password-requirements {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <!-- Mobile sidebar toggle button -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="main-content">
        <h2 class="profile-title"><i class="fas fa-lock"></i> Edit Account Credentials</h2>
        
        <?php if(!empty($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if(!empty($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="form-card">
            <h3 class="form-title">Update Your Login Credentials</h3>
            
            <form action="" method="POST" id="credentials-form">
                <div class="form-group">
                    <label for="current_password">Current Password*</label>
                    <div class="password-toggle">
                        <input type="password" name="current_password" id="current_password" class="form-control" required>
                        <i class="toggle-password fas fa-eye" data-target="current_password"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="new_username">New Username</label>
                    <input type="text" name="new_username" id="new_username" class="form-control" value="<?php echo htmlspecialchars($user['Username']); ?>">
                    <div class="password-requirements">Leave blank if you don't want to change your username</div>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <div class="password-toggle">
                        <input type="password" name="new_password" id="new_password" class="form-control">
                        <i class="toggle-password fas fa-eye" data-target="new_password"></i>
                    </div>
                    <div class="password-requirements">Must be at least 8 characters. Leave blank if you don't want to change your password</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="password-toggle">
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control">
                        <i class="toggle-password fas fa-eye" data-target="confirm_password"></i>
                    </div>
                </div>
                
                <div class="button-group">
                    <a href="hr_profile.php" class="btn btn-danger">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Credentials</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // JavaScript for toggling the sidebar
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('expanded');
            document.querySelector('.main-content').classList.toggle('expanded');
        }
        
        // JavaScript for toggling password visibility
        document.addEventListener('DOMContentLoaded', function() {
            const toggleButtons = document.querySelectorAll('.toggle-password');
            
            toggleButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const inputField = document.getElementById(targetId);
                    
                    if (inputField.type === 'password') {
                        inputField.type = 'text';
                        this.classList.remove('fa-eye');
                        this.classList.add('fa-eye-slash');
                    } else {
                        inputField.type = 'password';
                        this.classList.remove('fa-eye-slash');
                        this.classList.add('fa-eye');
                    }
                });
            });
            
        });
</script>   