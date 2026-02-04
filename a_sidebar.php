<?php
// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit();
}

// Fetch pending approvals count
$pending_query = "SELECT COUNT(*) as count FROM users WHERE status = 'pending'";
$pending_result = $conn->query($pending_query);
$pending_count = $pending_result ? $pending_result->fetch_assoc()['count'] : 0;
?>

<style>
    .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        height: 100%;
        width: 250px;
        background: #2c3e50;
        color: white;
        transition: all 0.3s ease;
        z-index: 1000;
    }

    .sidebar.collapsed {
        width: 60px;
    }

    .sidebar-header {
        padding: 20px;
        text-align: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .sidebar-header h3 {
        margin: 0;
        font-size: 1.2em;
        color: #ecf0f1;
    }

    .sidebar-menu {
        padding: 20px 0;
        list-style: none;
        margin: 0;
    }

    .menu-item {
        padding: 0;
        margin: 0;
    }

    .menu-link {
        display: flex;
        align-items: center;
        padding: 12px 20px;
        color: #ecf0f1;
        text-decoration: none;
        transition: all 0.3s ease;
        position: relative;
    }

    .menu-link:hover {
        background: rgba(255, 255, 255, 0.1);
        color: #3498db;
    }

    .menu-link.active {
        background: #3498db;
        color: white;
    }

    .menu-icon {
        width: 20px;
        margin-right: 10px;
        text-align: center;
    }

    .menu-text {
        flex-grow: 1;
    }

    .sidebar.collapsed .menu-text {
        display: none;
    }

    .sidebar-footer {
        position: absolute;
        bottom: 0;
        width: 100%;
        padding: 20px;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }

    .user-info {
        display: flex;
        align-items: center;
        color: #ecf0f1;
    }

    .user-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        margin-right: 10px;
        background: #3498db;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .user-name {
        font-size: 0.9em;
    }

    .user-role {
        font-size: 0.8em;
        color: #bdc3c7;
    }

    .sidebar.collapsed .user-info {
        justify-content: center;
    }

    .sidebar.collapsed .user-name,
    .sidebar.collapsed .user-role {
        display: none;
    }

    .menu-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.1);
        margin: 8px 0;
    }

    .notification-badge {
        background: #e74c3c;
        color: white;
        border-radius: 10px;
        padding: 2px 8px;
        font-size: 12px;
        font-weight: 600;
        min-width: 20px;
        text-align: center;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.4);
        }
        70% {
            transform: scale(1.05);
            box-shadow: 0 0 0 6px rgba(231, 76, 60, 0);
        }
        100% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(231, 76, 60, 0);
        }
    }

    .approve-users-link {
        background: rgba(46, 204, 113, 0.1);
    }

    .approve-users-link:hover {
        background: rgba(46, 204, 113, 0.2);
    }

    .approve-users-link.active {
        background: #2ecc71;
    }

    .approve-users-link .menu-icon {
        color: #2ecc71;
    }

    .approve-users-link.active .menu-icon {
        color: white;
    }

    @media (max-width: 768px) {
        .sidebar {
            transform: translateX(-100%);
        }

        .sidebar.active {
            transform: translateX(0);
        }
    }
</style>

<div class="sidebar">
    <div class="sidebar-header">
        <h3>Admin Panel</h3>
    </div>

    <ul class="sidebar-menu">
        <li class="menu-item">
            <a href="admin_dashboard.php" class="menu-link <?= basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt menu-icon"></i>
                <span class="menu-text">Dashboard</span>
            </a>
        </li>
        
        <div class="menu-divider"></div>
        
        <li class="menu-item">
            <a href="manage_users.php" class="menu-link <?= basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : '' ?>">
                <i class="fas fa-users-cog menu-icon"></i>
                <span class="menu-text">Manage Users</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="approve_users.php" class="menu-link approve-users-link <?= basename($_SERVER['PHP_SELF']) == 'approve_users.php' ? 'active' : '' ?>">
                <i class="fas fa-user-check menu-icon"></i>
                <span class="menu-text">Approve Users</span>
                <?php if ($pending_count > 0): ?>
                    <span class="notification-badge"><?= $pending_count ?></span>
                <?php endif; ?>
            </a>
        </li>
        
        <div class="menu-divider"></div>
        
        <li class="menu-item">
            <a href="manage_training.php" class="menu-link <?= basename($_SERVER['PHP_SELF']) == 'manage_training.php' ? 'active' : '' ?>">
                <i class="fas fa-graduation-cap menu-icon"></i>
                <span class="menu-text">Manage Training</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="reports.php" class="menu-link <?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : '' ?>">
                <i class="fas fa-file-alt menu-icon"></i>
                <span class="menu-text">Reports</span>
            </a>
        </li>
        
        <div class="menu-divider"></div>
        
        <li class="menu-item">
            <a href="settings.php" class="menu-link <?= basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : '' ?>">
                <i class="fas fa-cog menu-icon"></i>
                <span class="menu-text">Settings</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="logout.php" class="menu-link">
                <i class="fas fa-sign-out-alt menu-icon"></i>
                <span class="menu-text">Logout</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div>
                <div class="user-name"><?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></div>
                <div class="user-role">Administrator</div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle sidebar on mobile
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
                sidebar.classList.remove('active');
            }
        }
    });

    // Add hover effect for notification badge
    const approveLink = document.querySelector('.approve-users-link');
    if (approveLink) {
        approveLink.addEventListener('mouseenter', function() {
            const badge = this.querySelector('.notification-badge');
            if (badge) {
                badge.style.transform = 'scale(1.1)';
            }
        });
        
        approveLink.addEventListener('mouseleave', function() {
            const badge = this.querySelector('.notification-badge');
            if (badge) {
                badge.style.transform = 'scale(1)';
            }
        });
    }
});
</script> 