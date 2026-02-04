<?php
session_start();
include 'config.php';

// Ensure HR is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'HR') {
    header("Location: login.php");
    exit();
}

$hr_id = $_SESSION['user_id']; // HR's User ID
$search = isset($_GET['search']) ? $_GET['search'] : '';
$message = '';
$error = '';

// Handle Employee Deletion
if (isset($_GET['delete'])) {
    $emp_id = $_GET['delete'];
    
    // First check if the employee has a user account
    $check_user = $conn->prepare("SELECT User_ID FROM employees WHERE Employee_ID = ?");
    $check_user->bind_param("i", $emp_id);
    $check_user->execute();
    $user_result = $check_user->get_result();
    
    if ($row = $user_result->fetch_assoc()) {
        $user_id = $row['User_ID'];
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Delete employee record
            $del_employee = $conn->prepare("DELETE FROM employees WHERE Employee_ID = ?");
            $del_employee->bind_param("i", $emp_id);
            $del_employee->execute();
            
            // If there's a user account linked, delete related records and user account
            if ($user_id) {
                // Delete from attendance
                $del_attendance = $conn->prepare("DELETE FROM attendance WHERE user_id = ?");
                $del_attendance->bind_param("i", $user_id);
                $del_attendance->execute();
                
                // Delete from course_completion
                $del_completion = $conn->prepare("DELETE FROM course_completion WHERE user_id = ?");
                $del_completion->bind_param("i", $user_id);
                $del_completion->execute();
                
                // Delete from enrollments
                $del_enrollment = $conn->prepare("DELETE FROM enrollments WHERE user_id = ?");
                $del_enrollment->bind_param("i", $user_id);
                $del_enrollment->execute();
                
                // Delete from reports
                $del_reports = $conn->prepare("DELETE FROM reports WHERE User_ID = ?");
                $del_reports->bind_param("i", $user_id);
                $del_reports->execute();
                
                // Delete from trainings_attendance
                $del_training = $conn->prepare("DELETE FROM trainings_attendance WHERE user_id = ?");
                $del_training->bind_param("i", $user_id);
                $del_training->execute();
                
                // Delete from users_skills
                $del_skills = $conn->prepare("DELETE FROM users_skills WHERE user_id = ?");
                $del_skills->bind_param("i", $user_id);
                $del_skills->execute();
                
                // Finally delete user
                $del_user = $conn->prepare("DELETE FROM users WHERE User_ID = ?");
                $del_user->bind_param("i", $user_id);
                $del_user->execute();
            }
            
            // Commit transaction
            $conn->commit();
            $message = "Employee successfully deleted";
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $error = "Error deleting employee: " . $e->getMessage();
        }
    } else {
        $error = "Employee not found";
    }
}

// Handle Employee Addition
if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['add_employee'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $department = $_POST['department'];
    $phone = $_POST['phone'] ?? null;
    $joining_date = $_POST['joining_date'] ?? null;
    $create_account = isset($_POST['create_account']) ? true : false;
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        $user_id = null;
        
        // If creating user account
        if ($create_account) {
            $username = $_POST['username'];
            $password = $_POST['password'];
            
            // Check if username already exists
            $check_username = $conn->prepare("SELECT User_ID FROM users WHERE Username = ?");
            $check_username->bind_param("s", $username);
            $check_username->execute();
            $username_result = $check_username->get_result();
            
            if ($username_result->num_rows > 0) {
                throw new Exception("Username already exists");
            }
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Create user account
            $insert_user = $conn->prepare("INSERT INTO users (Username, Password, Role, status) VALUES (?, ?, 'Employee', 'approved')");
            $insert_user->bind_param("ss", $username, $hashed_password);
            $insert_user->execute();
            
            $user_id = $conn->insert_id;
        }
        
        // Insert new employee
        $insert_query = $conn->prepare("INSERT INTO employees (User_ID, Name, Email, Department, HR_Manager_ID, Phone, Joining_Date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $insert_query->bind_param("isssiss", $user_id, $name, $email, $department, $hr_id, $phone, $joining_date);
        $insert_query->execute();
        
        // Commit transaction
        $conn->commit();
        $message = "Employee added successfully";
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $error = "Error adding employee: " . $e->getMessage();
    }
}

// Build query based on search parameter
if (!empty($search)) {
    $search_term = "%$search%";
    $query = $conn->prepare("SELECT e.*, u.Username FROM employees e 
                            LEFT JOIN users u ON e.User_ID = u.User_ID 
                            WHERE e.HR_Manager_ID = ? AND 
                            (e.Name LIKE ? OR e.Email LIKE ? OR e.Department LIKE ?)
                            ORDER BY e.Name ASC");
    $query->bind_param("isss", $hr_id, $search_term, $search_term, $search_term);
} else {
    $query = $conn->prepare("SELECT e.*, u.Username FROM employees e 
                            LEFT JOIN users u ON e.User_ID = u.User_ID 
                            WHERE e.HR_Manager_ID = ? 
                            ORDER BY e.Name ASC");
    $query->bind_param("i", $hr_id);
}

$query->execute();
$result = $query->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Employees</title>
    <link rel="stylesheet" href="hr_style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .search-container {
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .search-box {
            flex-grow: 1;
            max-width: 400px;
            display: flex;
        }
        
        .search-box input {
            flex-grow: 1;
            padding: 10px;
            border: 1px solid #e1e4e8;
            border-right: none;
            border-radius: 4px 0 0 4px;
        }
        
        .search-box button {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 15px;
            cursor: pointer;
            border-radius: 0 4px 4px 0;
        }
        
        .add-employee-btn {
            background: #2ecc71;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1050;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.4);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 80%;
            max-width: 600px;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: black;
        }
        
        .form-title {
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }
        
        .form-group {
            padding: 0 10px;
            margin-bottom: 15px;
            flex: 1 0 50%;
        }
        
        @media (max-width: 768px) {
            .form-group {
                flex: 1 0 100%;
            }
        }
        
        .account-section {
            border-top: 1px solid #eee;
            padding-top: 15px;
            margin-top: 15px;
        }
        
        .checkbox-group {
            margin-bottom: 15px;
        }
        
        .message {
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 7px;
            font-size: 12px;
            font-weight: 500;
            border-radius: 12px;
        }
        
        .employee-action-btns a, .employee-action-btns button {
            margin-right: 5px;
            display: inline-block;
        }
        
        .view-modal .modal-content {
            max-width: 800px;
        }
        
        .employee-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .detail-item {
            margin-bottom: 10px;
        }
        
        .detail-item strong {
            display: block;
            color: #555;
            font-size: 14px;
        }
        
        .detail-item span {
            font-size: 16px;
        }
        
        .no-account {
            padding: 10px;
            background-color: #f8f9fa;
            border-left: 4px solid #6c757d;
            margin: 15px 0;
        }
        
        .has-account {
            padding: 10px;
            background-color: #e3f2fd;
            border-left: 4px solid #2196f3;
            margin: 15px 0;
        }
    </style>
</head>
<body>

<?php include 'hr_sidebar.php'; ?>
<button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>

<div class="main-content">
    <h2><i class="fas fa-users"></i> Manage Employees</h2>
    
    <?php if (!empty($message)): ?>
        <div class="message success">
            <?= $message ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="message error">
            <?= $error ?>
        </div>
    <?php endif; ?>
    
    <div class="search-container">
        <form class="search-box" action="" method="GET">
            <input type="text" name="search" placeholder="Search employees..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
        <button class="add-employee-btn" onclick="openAddModal()"><i class="fas fa-plus"></i> Add Employee</button>
    </div>

    <!-- Employee Table -->
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Username</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['Employee_ID'] ?></td>
                            <td><?= htmlspecialchars($row['Name']) ?></td>
                            <td><?= htmlspecialchars($row['Email']) ?></td>
                            <td><?= htmlspecialchars($row['Department']) ?></td>
                            <td>
                                <?php if ($row['Username']): ?>
                                    <span class="badge badge-success"><?= htmlspecialchars($row['Username']) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-warning">No Account</span>
                                <?php endif; ?>
                            </td>
                            <td class="employee-action-btns">
                                <button onclick="viewEmployee(<?= $row['Employee_ID'] ?>, '<?= htmlspecialchars(addslashes($row['Name'])) ?>', '<?= htmlspecialchars(addslashes($row['Email'])) ?>', '<?= htmlspecialchars(addslashes($row['Department'])) ?>', '<?= htmlspecialchars(addslashes($row['Phone'] ?? '')) ?>', '<?= $row['Joining_Date'] ?? '' ?>', '<?= htmlspecialchars(addslashes($row['Username'] ?? '')) ?>', <?= $row['User_ID'] ? 'true' : 'false' ?>)" class="btn btn-primary"><i class="fas fa-eye"></i></button>
                                <a href="edit_employee.php?id=<?= $row['Employee_ID'] ?>" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                                <a href="?delete=<?= $row['Employee_ID'] ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this employee? This action cannot be undone.')"><i class="fas fa-trash-alt"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">No employees found</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Add Employee Modal -->
    <div id="addEmployeeModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h3 class="form-title">Add New Employee</h3>
            
            <form method="POST" id="addEmployeeForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Full Name *</label>
                        <input type="text" id="name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="department">Department *</label>
                        <input type="text" id="department" name="department" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" class="form-control">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="joining_date">Joining Date</label>
                        <input type="date" id="joining_date" name="joining_date" class="form-control">
                    </div>
                </div>
                
                <div class="checkbox-group">
                    <input type="checkbox" id="create_account" name="create_account" onchange="toggleAccountFields()">
                    <label for="create_account">Create user account for this employee</label>
                </div>
                
                <div id="account-section" class="account-section" style="display: none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="username">Username *</label>
                            <input type="text" id="username" name="username" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="password">Password *</label>
                            <input type="password" id="password" name="password" class="form-control">
                        </div>
                    </div>
                </div>
                
                <div class="form-group" style="text-align: right;">
                    <button type="button" class="btn" onclick="closeAddModal()">Cancel</button>
                    <button type="submit" name="add_employee" class="btn btn-primary">Add Employee</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Employee Modal -->
    <div id="viewEmployeeModal" class="modal view-modal">
        <div class="modal-content">
            <span class="close" onclick="closeViewModal()">&times;</span>
            <h3 class="form-title">Employee Details</h3>
            
            <div class="employee-details">
                <div class="detail-item">
                    <strong>Employee ID</strong>
                    <span id="view-id"></span>
                </div>
                <div class="detail-item">
                    <strong>Full Name</strong>
                    <span id="view-name"></span>
                </div>
                <div class="detail-item">
                    <strong>Email</strong>
                    <span id="view-email"></span>
                </div>
                <div class="detail-item">
                    <strong>Department</strong>
                    <span id="view-department"></span>
                </div>
                <div class="detail-item">
                    <strong>Phone</strong>
                    <span id="view-phone"></span>
                </div>
                <div class="detail-item">
                    <strong>Joining Date</strong>
                    <span id="view-joining-date"></span>
                </div>
            </div>
            
            <div id="account-info-section">
                <!-- Will be populated by JavaScript -->
            </div>
            
            <div class="form-group" style="text-align: right; margin-top: 20px;">
                <button type="button" class="btn" onclick="closeViewModal()">Close</button>
                <a id="edit-employee-link" href="#" class="btn btn-primary">Edit Details</a>
            </div>
        </div>
    </div>

</div>

<script>
    function toggleSidebar() {
        document.querySelector(".sidebar").classList.toggle("collapsed");
        document.querySelector(".main-content").classList.toggle("expanded");
    }
    
    // Modal functions
    function openAddModal() {
        document.getElementById("addEmployeeModal").style.display = "block";
    }
    
    function closeAddModal() {
        document.getElementById("addEmployeeModal").style.display = "none";
        document.getElementById("addEmployeeForm").reset();
    }
    
    function toggleAccountFields() {
        const accountSection = document.getElementById("account-section");
        const createAccount = document.getElementById("create_account").checked;
        const usernameField = document.getElementById("username");
        const passwordField = document.getElementById("password");
        
        if (createAccount) {
            accountSection.style.display = "block";
            usernameField.required = true;
            passwordField.required = true;
        } else {
            accountSection.style.display = "none";
            usernameField.required = false;
            passwordField.required = false;
        }
    }
    
    function viewEmployee(id, name, email, department, phone, joiningDate, username, hasAccount) {
        document.getElementById("view-id").textContent = id;
        document.getElementById("view-name").textContent = name;
        document.getElementById("view-email").textContent = email;
        document.getElementById("view-department").textContent = department;
        document.getElementById("view-phone").textContent = phone || "Not specified";
        document.getElementById("view-joining-date").textContent = joiningDate || "Not specified";
        document.getElementById("edit-employee-link").href = "edit_employee.php?id=" + id;
        
        const accountInfoSection = document.getElementById("account-info-section");
        
        if (hasAccount) {
            accountInfoSection.innerHTML = `
                <div class="has-account">
                    <h4>User Account Information</h4>
                    <p><strong>Username:</strong> ${username}</p>
                </div>
            `;
        } else {
            accountInfoSection.innerHTML = `
                <div class="no-account">
                    <h4>No User Account</h4>
                    <p>This employee does not have a system account.</p>
                </div>
            `;
        }
        
        document.getElementById("viewEmployeeModal").style.display = "block";
    }
    
    function closeViewModal() {
        document.getElementById("viewEmployeeModal").style.display = "none";
    }
    
    // Close modals when clicking outside
    window.onclick = function(event) {
        const addModal = document.getElementById("addEmployeeModal");
        const viewModal = document.getElementById("viewEmployeeModal");
        
        if (event.target == addModal) {
            closeAddModal();
        }
        
        if (event.target == viewModal) {
            closeViewModal();
        }
    }
    
    // Form validation
    document.getElementById("addEmployeeForm").addEventListener("submit", function(event) {
        const createAccount = document.getElementById("create_account").checked;
        
        if (createAccount) {
            const username = document.getElementById("username").value;
            const password = document.getElementById("password").value;
            
            if (!username) {
                alert("Please enter a username");
                event.preventDefault();
                return;
            }
            
            if (!password) {
                alert("Please enter a password");
                event.preventDefault();
                return;
            }
            
            if (password.length < 6) {
                alert("Password must be at least 6 characters long");
                event.preventDefault();
                return;
            }
        }
    });
</script>

</body>
</html>