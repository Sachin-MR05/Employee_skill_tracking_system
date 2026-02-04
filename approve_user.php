<?php
session_start();
include 'config.php';
include 'a_sidebar.php';

// Ensure only admin can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Handle user approval
if (isset($_POST['approve_user'])) {
    $user_id = $_POST['user_id'];
    $assigned_hr = $_POST['assigned_hr'];
    $firstname = $_POST['firstname'];
    $lastname = $_POST['lastname'];
    $department = $_POST['department'];
    $position = $_POST['position'];
    
    // Validate HR assignment
    if (empty($assigned_hr)) {
        $error = "Please select an HR for the employee.";
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update user status to approved
            $update_user_query = "UPDATE users SET status = 'approved' WHERE id = ?";
            $stmt = $conn->prepare($update_user_query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            
            // Insert employee details with HR_id
            $insert_employee_query = "INSERT INTO employee (user_id, firstname, lastname, department, position, HR_id) 
                                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($insert_employee_query);
            $stmt->bind_param("issssi", $user_id, $firstname, $lastname, $department, $position, $assigned_hr);
            $stmt->execute();
            
            // Commit transaction
            $conn->commit();
            $success = "User has been approved and employee details added successfully with HR assigned.";
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $error = "Error approving user: " . $e->getMessage();
        }
    }
}

// Handle user rejection
if (isset($_POST['reject_user'])) {
    $user_id = $_POST['user_id'];
    
    // Update user status to rejected
    $update_query = "UPDATE users SET status = 'rejected' WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $success = "User has been rejected successfully.";
    } else {
        $error = "Error rejecting user: " . $conn->error;
    }
}

// Fetch pending users
$query = "SELECT * FROM users WHERE status = 'pending' ORDER BY registration_date DESC";
$result = $conn->query($query);

// Fetch HR users for assignment
$hr_query = "SELECT u.id, u.username 
             FROM users u 
             WHERE u.role = 'HR' AND u.status = 'approved'
             ORDER BY u.username";
$hr_result = $conn->query($hr_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Users - Admin Panel</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-title {
            color: #2c3e50;
            font-size: 24px;
            font-weight: 600;
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .user-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #dee2e6;
        }

        .user-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
            color: #2c3e50;
        }

        .user-table tr:last-child td {
            border-bottom: none;
        }

        .user-table tr:hover {
            background: #f8f9fa;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .approve-btn, .reject-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .approve-btn {
            background: #2ecc71;
            color: white;
        }

        .reject-btn {
            background: #e74c3c;
            color: white;
        }

        .approve-btn:hover, .reject-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .modal-content {
            position: relative;
            background: white;
            width: 90%;
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .close-btn {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 24px;
            cursor: pointer;
            color: #7f8c8d;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
        }

        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            margin-bottom: 10px;
        }

        .form-group select:focus {
            border-color: #3498db;
            outline: none;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .submit-btn {
            background: #2ecc71;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 500;
        }

        .alert {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .required-field::after {
            content: " *";
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Approve Users</h1>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <table class="user-table">
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Registration Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($row['registration_date'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <button class="approve-btn" onclick="openApproveModal(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" name="reject_user" class="reject-btn">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Approve User Modal -->
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal()">&times;</span>
            <h2>Approve User</h2>
            <form method="POST" id="approveForm">
                <input type="hidden" name="user_id" id="approve_user_id">
                
                <div class="form-group">
                    <label for="firstname" class="required-field">First Name:</label>
                    <input type="text" id="firstname" name="firstname" required>
                </div>

                <div class="form-group">
                    <label for="lastname" class="required-field">Last Name:</label>
                    <input type="text" id="lastname" name="lastname" required>
                </div>

                <div class="form-group">
                    <label for="department" class="required-field">Department:</label>
                    <input type="text" id="department" name="department" required>
                </div>

                <div class="form-group">
                    <label for="position" class="required-field">Position:</label>
                    <input type="text" id="position" name="position" required>
                </div>

                <div class="form-group">
                    <label for="assigned_hr" class="required-field">Assign HR:</label>
                    <select name="assigned_hr" id="assigned_hr" required>
                        <option value="">Select HR</option>
                        <?php 
                        // Reset the HR result pointer
                        $hr_result->data_seek(0);
                        while ($hr = $hr_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $hr['id']; ?>">
                                <?php echo htmlspecialchars($hr['username']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <button type="submit" name="approve_user" class="submit-btn">
                    <i class="fas fa-check"></i> Approve User
                </button>
            </form>
        </div>
    </div>

    <script>
        function openApproveModal(userId) {
            document.getElementById('approve_user_id').value = userId;
            document.getElementById('approveModal').style.display = 'block';
            // Reset form when opening modal
            document.getElementById('approveForm').reset();
        }

        function closeModal() {
            document.getElementById('approveModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('approveModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Form validation
        document.getElementById('approveForm').addEventListener('submit', function(e) {
            const hrSelect = document.getElementById('assigned_hr');
            if (hrSelect.value === '') {
                e.preventDefault();
                alert('Please select an HR for the employee.');
            }
        });
    </script>
</body>
</html> 