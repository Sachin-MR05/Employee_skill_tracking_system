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
$success_message = "";
$error_message = "";

// Fetch employee details
$query = $conn->prepare("SELECT e.* FROM employees e WHERE e.User_ID = ?");
$query->bind_param("i", $employee_id);
$query->execute();
$result = $query->get_result();

if ($result->num_rows > 0) {
    $employee = $result->fetch_assoc();
} else {
    echo "<script>alert('Employee not found!'); window.location.href='employee_dashboard.php';</script>";
    exit();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic validation
    $name = trim($_POST['name']);
    $gender = isset($_POST['gender']) ? $_POST['gender'] : null;
    $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $postal_code = trim($_POST['postal_code']);
    $country = trim($_POST['country']);
    $emergency_name = trim($_POST['emergency_name']);
    $emergency_phone = trim($_POST['emergency_phone']);
    
    // Validate required fields
    if (empty($name) || empty($email)) {
        $error_message = "Name and Email are required fields.";
    } else {
        // Handle photo upload if file is selected
        $photo_filename = $employee['photo_filename']; // Default to current photo
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($_FILES['photo']['type'], $allowed_types)) {
                $error_message = "Only JPG, PNG, and GIF files are allowed.";
            } elseif ($_FILES['photo']['size'] > $max_size) {
                $error_message = "Photo size should not exceed 2MB.";
            } else {
                // Create upload directory if it doesn't exist
                $upload_dir = 'uploads/employee_photos/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                // Generate unique filename
                $photo_filename = $employee_id . '_' . time() . '_' . $_FILES['photo']['name'];
                $upload_path = $upload_dir . $photo_filename;
                
                // Move uploaded file
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                    // Delete old photo if exists
                    if (!empty($employee['photo_filename']) && file_exists($upload_dir . $employee['photo_filename'])) {
                        unlink($upload_dir . $employee['photo_filename']);
                    }
                } else {
                    $error_message = "Failed to upload photo. Please try again.";
                    $photo_filename = $employee['photo_filename']; // Keep old filename
                }
            }
        }
        
        if (empty($error_message)) {
            // Update employee details
            $update_query = $conn->prepare("UPDATE employees SET 
                Name = ?, 
                gender = ?, 
                date_of_birth = ?, 
                Email = ?, 
                Phone = ?, 
                address = ?, 
                city = ?, 
                state = ?, 
                postal_code = ?, 
                country = ?, 
                emergency_contact_name = ?, 
                emergency_contact_phone = ?, 
                photo_filename = ? 
                WHERE User_ID = ?");
                
            $update_query->bind_param(
                "sssssssssssssi",
                $name,
                $gender,
                $dob,
                $email,
                $phone,
                $address,
                $city,
                $state,
                $postal_code,
                $country,
                $emergency_name,
                $emergency_phone,
                $photo_filename,
                $employee_id
            );
            
            if ($update_query->execute()) {
                $success_message = "Profile updated successfully!";
                
                // Refresh employee data
                $query->execute();
                $result = $query->get_result();
                $employee = $result->fetch_assoc();
            } else {
                $error_message = "Error updating profile: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit Profile</title>
    <link rel="stylesheet" href="e_css.php">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        .form-col {
            flex: 1;
        }
        .btn-save {
            background: #1abc9c;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s ease;
        }
        .btn-save:hover {
            background: #16a085;
        }
        .btn-cancel {
            background: #95a5a6;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s ease;
            margin-right: 10px;
        }
        .btn-cancel:hover {
            background: #7f8c8d;
        }
        .photo-upload {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        .current-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 20px;
            border: 3px solid #f1f1f1;
        }
        .placeholder-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #ecf0f1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: #95a5a6;
            margin-right: 20px;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
    </style>
</head>
<body>
    <!-- Mobile sidebar toggle button -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="main-content">
        <h2 class="profile-title">Edit Profile</h2>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <div class="profile-card animate-profile">
            <form action="" method="post" enctype="multipart/form-data">
                <!-- Photo Upload -->
                <div class="photo-upload">
                    <?php if(!empty($employee['photo_filename'])): ?>
                        <img class="current-photo" src="uploads/employee_photos/<?php echo htmlspecialchars($employee['photo_filename']); ?>" alt="Employee Photo">
                    <?php else: ?>
                        <div class="placeholder-photo">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <input type="file" name="photo" id="photo" accept="image/jpeg, image/png, image/gif">
                        <p class="help-text">Max size: 2MB. Formats: JPG, PNG, GIF</p>
                    </div>
                </div>
                
                <!-- Personal Information -->
                <h3>Personal Information</h3>
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="name">Full Name*</label>
                            <input type="text" id="name" name="name" class="form-control" value="<?php echo htmlspecialchars($employee['Name']); ?>" required>
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="gender">Gender</label>
                            <select id="gender" name="gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo ($employee['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo ($employee['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo ($employee['gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="dob">Date of Birth</label>
                            <input type="date" id="dob" name="dob" class="form-control" value="<?php echo htmlspecialchars($employee['date_of_birth'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="email">Email*</label>
                            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($employee['Email']); ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($employee['Phone'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="address">Address</label>
                            <input type="text" id="address" name="address" class="form-control" value="<?php echo htmlspecialchars($employee['address'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" id="city" name="city" class="form-control" value="<?php echo htmlspecialchars($employee['city'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="state">State/Province</label>
                            <input type="text" id="state" name="state" class="form-control" value="<?php echo htmlspecialchars($employee['state'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="postal_code">Postal/Zip Code</label>
                            <input type="text" id="postal_code" name="postal_code" class="form-control" value="<?php echo htmlspecialchars($employee['postal_code'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="country">Country</label>
                            <input type="text" id="country" name="country" class="form-control" value="<?php echo htmlspecialchars($employee['country'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Emergency Contact -->
                <h3>Emergency Contact</h3>
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="emergency_name">Emergency Contact Name</label>
                            <input type="text" id="emergency_name" name="emergency_name" class="form-control" value="<?php echo htmlspecialchars($employee['emergency_contact_name'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="form-col">
                        <div class="form-group">
                            <label for="emergency_phone">Emergency Contact Phone</label>
                            <input type="tel" id="emergency_phone" name="emergency_phone" class="form-control" value="<?php echo htmlspecialchars($employee['emergency_contact_phone'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
                
                <div class="form-group" style="text-align: right; margin-top: 20px;">
                    <a href="employee_profile.php" class="btn-cancel">Cancel</a>
                    <button type="submit" class="btn-save">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script src="e_scripts.js"></script>
</body>
</html>