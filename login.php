<?php
session_start();
include 'config.php';

// Initialize error message
$error_message = "";

// Handle login attempts
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if login form was submitted
    if (isset($_POST['login_submit'])) {
        if (!isset($_POST['username']) || !isset($_POST['password'])) {
            $error_message = "Username or Password missing!";
        } else {
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            
            // Prevent SQL injection with prepared statements
            $stmt = $conn->prepare("SELECT User_ID, Password, Role, Status FROM users WHERE Username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                // Check if password is hashed or plain text
                $password_valid = false;
                if (password_get_info($user['Password'])['algo'] !== null) {
                    // Password is hashed, use password_verify
                    $password_valid = password_verify($password, $user['Password']);
                } else {
                    // Password is plain text, compare directly
                    $password_valid = ($password === $user['Password']);
                }
                
                if ($password_valid) {
                    if ($user['Status'] === 'approved') {
                        // Set session variables
                        $_SESSION['user_id'] = $user['User_ID'];
                        $_SESSION['username'] = $username;
                        $_SESSION['role'] = $user['Role'];
                        $_SESSION['last_activity'] = time();
                        
                        // Set a remember me cookie if requested
                        if (isset($_POST['remember_me']) && $_POST['remember_me'] == 'on') {
                            $token = bin2hex(random_bytes(32));
                            $expires = time() + (30 * 24 * 60 * 60); // 30 days
                            
                            // Store token in database (assuming remember_tokens table exists)
                            $stmt = $conn->prepare("INSERT INTO remember_tokens (user_id, token, expires) VALUES (?, ?, ?)");
                            if ($stmt) {
                                $stmt->bind_param("iss", $user['User_ID'], $token, date('Y-m-d H:i:s', $expires));
                                $stmt->execute();
                                
                                // Set cookie
                                setcookie('remember_token', $token, $expires, '/', '', true, true);
                            }
                        }
                        
                        // Redirect based on role
                        $role = strtolower($user['Role']);
                        switch ($role) {
                            case 'admin':
                                header("Location: admin_dashboard.php");
                                break;
                            case 'hr':
                                header("Location: hr_dashboard.php");
                                break;
                            case 'employee':
                                header("Location: employee_dashboard.php");
                                break;
                            default:
                                $error_message = "Unknown role detected. Please contact support.";
                        }
                        exit();
                    } else {
                        $error_message = "Your account is not approved yet. Please wait for admin approval.";
                    }
                } else {
                    $error_message = "Invalid username or password.";
                    // Log failed login attempt
                    logFailedLogin($username, $_SERVER['REMOTE_ADDR']);
                }
            } else {
                $error_message = "Invalid username or password.";
                // Log failed login attempt with non-existent username
                logFailedLogin($username, $_SERVER['REMOTE_ADDR']);
            }
            
            $stmt->close();
        }
    }
}

// Function to log failed login attempts
function logFailedLogin($username, $ip) {
    global $conn;
    // Check if login_attempts table exists before logging
    $check_table = $conn->query("SHOW TABLES LIKE 'login_attempts'");
    if ($check_table->num_rows > 0) {
        $stmt = $conn->prepare("INSERT INTO login_attempts (username, ip_address, timestamp) VALUES (?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param("ss", $username, $ip);
            $stmt->execute();
        }
    }
}

// Check for remember me cookie
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];
    
    // Check if remember_tokens table exists
    $check_table = $conn->query("SHOW TABLES LIKE 'remember_tokens'");
    if ($check_table->num_rows > 0) {
        $stmt = $conn->prepare("SELECT u.User_ID, u.Username, u.Role FROM users u 
                               JOIN remember_tokens t ON u.User_ID = t.user_id 
                               WHERE t.token = ? AND t.expires > NOW()");
        if ($stmt) {
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();
                
                // Set session variables
                $_SESSION['user_id'] = $user['User_ID'];
                $_SESSION['username'] = $user['Username'];
                $_SESSION['role'] = $user['Role'];
                $_SESSION['last_activity'] = time();
                
                // Redirect based on role
                $role = strtolower($user['Role']);
                switch ($role) {
                    case 'admin':
                        header("Location: admin_dashboard.php");
                        break;
                    case 'hr':
                        header("Location: hr_dashboard.php");
                        break;
                    case 'employee':
                        header("Location: employee_dashboard.php");
                        break;
                }
                exit();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Employee Tracking System</title>
    <!-- Add Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Add Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #10b981;
            --dark-color: #1f2937;
            --light-color: #f3f4f6;
            --danger-color: #ef4444;
            --success-color: #10b981;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body, html {
            height: 100%;
            font-family: 'Poppins', sans-serif;
            color: #333;
            overflow-x: hidden;
        }
        
        .video-container {
            position: fixed;
            top: 0; left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }
        
        #background-video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: brightness(0.7);
        }
        
        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            z-index: -1;
        }
        
        .container {
            display: flex;
            height: 100%;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 1;
        }
        
        .card {
            width: 100%;
            max-width: 450px;
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
            animation: fadeIn 1.2s ease-out;
        }
        
        .card-header {
            background: var(--primary-color);
            color: white;
            padding: 25px 20px;
            text-align: center;
            position: relative;
        }
        
        .logo {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .card-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px 12px 40px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
            outline: none;
        }
        
        .form-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }
        
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: var(--primary-color);
            color: white;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .form-footer {
            margin-top: 25px;
            text-align: center;
            font-size: 14px;
            color: #6b7280;
        }
        
        .form-footer a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
        }
        
        .form-footer a:hover {
            text-decoration: underline;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .remember-me input {
            margin-right: 8px;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 576px) {
            .card {
                width: 90%;
                margin: 0 15px;
            }
            
            .card-header {
                padding: 20px 15px;
            }
            
            .card-body {
                padding: 20px;
            }
        }
    </style>
</head>

<body>
    <div class="video-container">
        <video id="background-video" autoplay loop muted playsinline>
            <source src="./vedio/123.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
        <div class="overlay"></div>
    </div>

    <div class="container">
        <div class="card">
            <div class="card-header">
                <div class="logo">
                    <i class="fas fa-users"></i> Employee Tracking
                </div>
                <p>Sign in to access your dashboard</p>
            </div>
            
            <div class="card-body">
                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <form action="login.php" method="POST" id="login-form">
                    <div class="form-group">
                        <i class="fas fa-user form-icon"></i>
                        <input type="text" name="username" class="form-control" placeholder="Username" required>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-lock form-icon"></i>
                        <input type="password" name="password" class="form-control" placeholder="Password" required>
                    </div>
                    
                    <div class="remember-me">
                        <input type="checkbox" name="remember_me" id="remember_me">
                        <label for="remember_me">Remember me</label>
                    </div>
                    
                    <button type="submit" name="login_submit" class="btn">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                    
                    <div class="form-footer">
                        <p>Don't have an account? <a href="register.php">Register</a></p>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Simple form validation
        document.getElementById('login-form').addEventListener('submit', function(e) {
            const username = this.querySelector('input[name="username"]').value.trim();
            const password = this.querySelector('input[name="password"]').value;
            
            if (username === '' || password === '') {
                e.preventDefault();
                alert('Please enter both username and password');
            }
        });
    </script>
</body>
</html>