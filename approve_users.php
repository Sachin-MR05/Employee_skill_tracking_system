<?php
session_start();
include 'config.php';
include 'a_sidebar.php';

// Ensure only admin can access this page
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Fetch all users with 'pending' status and their details
$query = "SELECT u.User_ID, u.Username, u.Role, 
          e.Name as Employee_Name, e.Department, e.Position
          FROM users u 
          LEFT JOIN employees e ON u.User_ID = e.User_ID 
          WHERE u.Status = 'pending'
          ORDER BY u.User_ID DESC";
$result = $conn->query($query);

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    if (isset($_POST['selected_users']) && !empty($_POST['selected_users'])) {
        $user_ids = implode(',', array_map('intval', $_POST['selected_users']));
        $action = $_POST['bulk_action'];
        
        if ($action === 'approve') {
            $conn->query("UPDATE users SET Status = 'active' WHERE User_ID IN ($user_ids)");
        } elseif ($action === 'reject') {
            $conn->query("UPDATE users SET Status = 'rejected' WHERE User_ID IN ($user_ids)");
        }
        
        // Refresh the page to show updated list
        header("Location: approve_users.php");
        exit();
    }
}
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
            transition: margin-left 0.3s ease-in-out;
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

        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .bulk-select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-right: 10px;
        }

        .action-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .approve-btn {
            background: #2ecc71;
            color: white;
        }

        .reject-btn {
            background: #e74c3c;
            color: white;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .users-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .users-table th {
            background: #f8f9fa;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #dee2e6;
        }

        .users-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
            color: #2c3e50;
        }

        .users-table tr:last-child td {
            border-bottom: none;
        }

        .users-table tr:hover {
            background: #f8f9fa;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .user-details {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 500;
            color: #2c3e50;
        }

        .user-email {
            font-size: 0.9em;
            color: #7f8c8d;
        }

        .role-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.8em;
            font-weight: 500;
            text-transform: uppercase;
        }

        .role-employee { background: #e1f5fe; color: #0288d1; }
        .role-hr { background: #e8f5e9; color: #2e7d32; }
        .role-admin { background: #fce4ec; color: #c2185b; }

        .action-buttons {
            display: flex;
            gap: 8px;
        }

        .action-buttons button {
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9em;
            transition: all 0.3s ease;
        }

        .approve-btn {
            background: #2ecc71;
            color: white;
        }

        .reject-btn {
            background: #e74c3c;
            color: white;
        }

        .view-btn {
            background: #3498db;
            color: white;
        }

        .no-users {
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .no-users i {
            font-size: 48px;
            color: #bdc3c7;
            margin-bottom: 15px;
        }

        .no-users p {
            color: #7f8c8d;
            font-size: 1.1em;
        }

        .checkbox-cell {
            width: 40px;
            text-align: center;
        }

        .checkbox-cell input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        @media (max-width: 1024px) {
            .users-table {
                display: block;
                overflow-x: auto;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 15px;
            }

            .page-header {
                flex-direction: column;
                gap: 15px;
            }

            .bulk-actions {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Pending User Approvals</h1>
            <div class="bulk-actions">
                <select class="bulk-select" id="bulkAction">
                    <option value="">Bulk Actions</option>
                    <option value="approve">Approve Selected</option>
                    <option value="reject">Reject Selected</option>
                </select>
                <button class="action-btn approve-btn" onclick="handleBulkAction('approve')">
                    <i class="fas fa-check"></i> Approve Selected
                </button>
                <button class="action-btn reject-btn" onclick="handleBulkAction('reject')">
                    <i class="fas fa-times"></i> Reject Selected
                </button>
            </div>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <form id="bulkActionForm" method="POST">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th class="checkbox-cell">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                            </th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Department</th>
                            <th>Position</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected_users[]" value="<?= $row['User_ID'] ?>">
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <?= strtoupper(substr($row['Username'], 0, 1)) ?>
                                        </div>
                                        <div class="user-details">
                                            <span class="user-name"><?= htmlspecialchars($row['Employee_Name'] ?? $row['Username']) ?></span>
                                            <span class="user-email"><?= htmlspecialchars($row['Username']) ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="role-badge role-<?= strtolower($row['Role']) ?>">
                                        <?= ucfirst($row['Role']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($row['Department'] ?? 'N/A') ?></td>
                                <td><?= htmlspecialchars($row['Position'] ?? 'N/A') ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="view-btn" onclick="viewUserDetails(<?= $row['User_ID'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button type="button" class="approve-btn" onclick="confirmAction(<?= $row['User_ID'] ?>, 'approve')">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="reject-btn" onclick="confirmAction(<?= $row['User_ID'] ?>, 'reject')">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <input type="hidden" name="bulk_action" id="bulkActionInput">
            </form>
        <?php else: ?>
            <div class="no-users">
                <i class="fas fa-user-check"></i>
                <p>No pending user approvals at the moment.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function toggleSelectAll() {
            const selectAllCheckbox = document.getElementById('selectAll');
            const checkboxes = document.getElementsByName('selected_users[]');
            checkboxes.forEach(checkbox => checkbox.checked = selectAllCheckbox.checked);
        }

        function handleBulkAction(action) {
            const selectedUsers = document.getElementsByName('selected_users[]');
            const hasSelected = Array.from(selectedUsers).some(checkbox => checkbox.checked);
            
            if (!hasSelected) {
                alert('Please select at least one user to perform the action.');
                return;
            }

            if (confirm(`Are you sure you want to ${action} the selected users?`)) {
                document.getElementById('bulkActionInput').value = action;
                document.getElementById('bulkActionForm').submit();
            }
        }

        function confirmAction(userId, action) {
            if (confirm(`Are you sure you want to ${action} this user?`)) {
                window.location.href = `approve_action.php?id=${userId}&action=${action}`;
            }
        }

        function viewUserDetails(userId) {
            // Implement user details view functionality
            window.location.href = `view_user.php?id=${userId}`;
        }

        // Update bulk action buttons based on selection
        document.addEventListener('change', function(e) {
            if (e.target.name === 'selected_users[]') {
                const selectedUsers = document.getElementsByName('selected_users[]');
                const hasSelected = Array.from(selectedUsers).some(checkbox => checkbox.checked);
                document.querySelector('.bulk-actions').style.display = hasSelected ? 'flex' : 'none';
            }
        });
    </script>
</body>
</html>
