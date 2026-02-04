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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $department = $_POST['department'];
    $position = $_POST['position'];
    $phone = $_POST['phone'];
    $address = $_POST['address'] ?? null;
    $city = $_POST['city'] ?? null;
    $state = $_POST['state'] ?? null;
    $postal_code = $_POST['postal_code'] ?? null;
    $country = $_POST['country'] ?? null;
    $gender = $_POST['gender'] ?? null;
    $date_of_birth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $emergency_contact_name = $_POST['emergency_contact_name'] ?? null;
    $emergency_contact_phone = $_POST['emergency_contact_phone'] ?? null;
    $employment_status = $_POST['employment_status'] ?? null;
    $joining_date = !empty($_POST['joining_date']) ? $_POST['joining_date'] : null;

    // Handle file upload if a new photo is provided
    $photo_filename = $hr['photo_filename']; // Default to current photo
    
    if(isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $file_name = $_FILES['photo']['name'];
        $file_size = $_FILES['photo']['size'];
        $file_tmp = $_FILES['photo']['tmp_name'];
        $file_type = $_FILES['photo']['type'];
        
        // Get file extension
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Check if file extension is allowed
        if(in_array($file_ext, $allowed_ext)) {
            // Create a unique filename to prevent overwriting
            $new_file_name = 'hr_' . $hr_user_id . '_' . time() . '.' . $file_ext;
            $upload_path = 'uploads/hr_photos/' . $new_file_name;
            
            // Ensure the upload directory exists
            if (!file_exists('uploads/hr_photos/')) {
                mkdir('uploads/hr_photos/', 0777, true);
            }
            
            // Move uploaded file
            if(move_uploaded_file($file_tmp, $upload_path)) {
                // Delete old photo if exists
                if(!empty($hr['photo_filename']) && file_exists('uploads/hr_photos/' . $hr['photo_filename'])) {
                    unlink('uploads/hr_photos/' . $hr['photo_filename']);
                }
                
                $photo_filename = $new_file_name;
            } else {
                $upload_error = 'Failed to upload the photo. Please try again.';
            }
        } else {
            $upload_error = 'Invalid file format. Allowed formats: JPG, JPEG, PNG, GIF';
        }
    }

    // If there are no upload errors, update the HR profile
    if(!isset($upload_error)) {
        // Prepare SQL statement using fields that exist in the HR table based on your SQL dump
        $update_query = $conn->prepare("UPDATE hr SET 
            Name = ?, 
            Email = ?, 
            Department = ?, 
            Phone = ?,
            photo_filename = ?
            WHERE User_ID = ?");
        
        $update_query->bind_param("sssssi", 
            $name, 
            $email, 
            $department, 
            $phone,
            $photo_filename,
            $hr_user_id
        );
        
        if($update_query->execute()) {
            // Success message
            echo "<script>alert('Profile updated successfully!'); window.location.href='hr_profile.php';</script>";
            exit();
        } else {
            // Error message
            $error_message = "Error updating profile: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Edit HR Profile</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .form-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            border-bottom: 1px solid #e1e4e8;
            padding-bottom: 10px;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }
        
        .form-group {
            flex: 1;
            min-width: 250px;
            padding: 0 10px;
            margin-bottom: 15px;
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
            overflow: hidden;
            margin-right: 20px;
            background-color: #e1e4e8;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .current-photo img {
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
            font-size: 40px;
        }
        
        .button-group {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        
        .error-message {
            color: #e74c3c;
            font-size: 14px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <!-- Mobile sidebar toggle button -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="main-content">
        <h2 class="profile-title"><i class="fas fa-edit"></i> Edit HR Profile</h2>
        
        <?php if(isset($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <?php if(isset($upload_error)): ?>
            <div class="error-message"><?php echo $upload_error; ?></div>
        <?php endif; ?>
        
        <form action="" method="POST" enctype="multipart/form-data" class="form-card">
            <!-- Profile Photo -->
            <div class="form-section">
                <h3>Profile Photo</h3>
                <div class="photo-upload">
                    <div class="current-photo">
                        <?php if(!empty($hr['photo_filename'])): ?>
                            <img src="uploads/hr_photos/<?php echo htmlspecialchars($hr['photo_filename']); ?>" alt="HR Photo">
                        <?php else: ?>
                            <div class="placeholder-photo">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <input type="file" name="photo" id="photo" class="form-control">
                        <small>Upload a new photo (JPG, JPEG, PNG, GIF only)</small>
                    </div>
                </div>
            </div>
            
            <!-- Personal Information -->
            <div class="form-section">
                <h3>Personal Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Name*</label>
                        <input type="text" name="name" id="name" class="form-control" value="<?php echo htmlspecialchars($hr['Name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email*</label>
                        <input type="email" name="email" id="email" class="form-control" value="<?php echo htmlspecialchars($hr['Email']); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select name="gender" id="gender" class="form-control">
                            <option value="">Select Gender</option>
                            <option value="Male" <?php echo ($hr['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($hr['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($hr['gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                            <option value="Prefer not to say" <?php echo ($hr['gender'] ?? '') === 'Prefer not to say' ? 'selected' : ''; ?>>Prefer not to say</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth</label>
                        <input type="date" name="date_of_birth" id="date_of_birth" class="form-control" 
                            value="<?php echo !empty($hr['date_of_birth']) ? date('Y-m-d', strtotime($hr['date_of_birth'])) : ''; ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="phone">Phone*</label>
                        <input type="tel" name="phone" id="phone" class="form-control" value="<?php echo htmlspecialchars($hr['Phone'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <input type="text" name="address" id="address" class="form-control" value="<?php echo htmlspecialchars($hr['address'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="city">City</label>
                        <input type="text" name="city" id="city" class="form-control" value="<?php echo htmlspecialchars($hr['city'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="state">State</label>
                        <input type="text" name="state" id="state" class="form-control" value="<?php echo htmlspecialchars($hr['state'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="postal_code">Postal Code</label>
                        <input type="text" name="postal_code" id="postal_code" class="form-control" value="<?php echo htmlspecialchars($hr['postal_code'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="country">Country</label>
                        <input type="text" name="country" id="country" class="form-control" value="<?php echo htmlspecialchars($hr['country'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="emergency_contact_name">Emergency Contact Name</label>
                        <input type="text" name="emergency_contact_name" id="emergency_contact_name" class="form-control" value="<?php echo htmlspecialchars($hr['emergency_contact_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="emergency_contact_phone">Emergency Contact Phone</label>
                        <input type="tel" name="emergency_contact_phone" id="emergency_contact_phone" class="form-control" value="<?php echo htmlspecialchars($hr['emergency_contact_phone'] ?? ''); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Employment Information -->
            <div class="form-section">
                <h3>Employment Information</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label for="department">Department*</label>
                        <input type="text" name="department" id="department" class="form-control" value="<?php echo htmlspecialchars($hr['Department'] ?? 'Human Resources'); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="position">Position*</label>
                        <input type="text" name="position" id="position" class="form-control" value="<?php echo htmlspecialchars($hr['position'] ?? 'HR Manager'); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="role">Role</label>
                        <input type="text" name="role" id="role" class="form-control" value="<?php echo htmlspecialchars($hr['Role']); ?>" readonly>
                        <small>Role cannot be changed</small>
                    </div>
                    <div class="form-group">
                        <label for="employment_status">Employment Status</label>
                        <select name="employment_status" id="employment_status" class="form-control">
                            <option value="">Select Status</option>
                            <option value="Full-time" <?php echo ($hr['employment_status'] ?? '') === 'Full-time' ? 'selected' : ''; ?>>Full-time</option>
                            <option value="Part-time" <?php echo ($hr['employment_status'] ?? '') === 'Part-time' ? 'selected' : ''; ?>>Part-time</option>
                            <option value="Contract" <?php echo ($hr['employment_status'] ?? '') === 'Contract' ? 'selected' : ''; ?>>Contract</option>
                            <option value="Intern" <?php echo ($hr['employment_status'] ?? '') === 'Intern' ? 'selected' : ''; ?>>Intern</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="joining_date">Joining Date</label>
                        <input type="date" name="joining_date" id="joining_date" class="form-control" 
                            value="<?php echo !empty($hr['joining_date']) ? date('Y-m-d', strtotime($hr['joining_date'])) : ''; ?>">
                    </div>
                </div>
            </div>
            
            <div class="button-group">
                <a href="hr_profile.php" class="btn btn-danger">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Profile</button>
            </div>
        </form>
    </div>

    <script>
        // JavaScript for toggling the sidebar
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('expanded');
            document.querySelector('.main-content').classList.toggle('expanded');
        }
        
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(event) {
                const name = document.getElementById('name').value.trim();
                const email = document.getElementById('email').value.trim();
                const phone = document.getElementById('phone').value.trim();
                const department = document.getElementById('department').value.trim();
                const position = document.getElementById('position').value.trim();
                
                if (!name || !email || !phone || !department || !position) {
                    event.preventDefault();
                    alert('Please fill in all required fields marked with *');
                }
                
                // Email validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email)) {
                    event.preventDefault();
                    alert('Please enter a valid email address');
                }
            });
        });
    </script>
</body>
</html>