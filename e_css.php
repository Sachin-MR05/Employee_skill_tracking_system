```php
<?php
header("Content-type: text/css");
?>

/* General Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

body {
    margin: 0;
    padding: 0;
    display: flex;
    background-color: #f5f7fa;
    color: #333;
}

/* Sidebar Styles */
.sidebar {
    width: 250px;
    background: linear-gradient(to bottom, #2c3e50, #34495e);
    color: white;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    padding-top: 20px;
    transition: all 0.3s ease-in-out;
    overflow: hidden;
    box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
    z-index: 1000;
}

.sidebar-header {
    text-align: center;
    padding-bottom: 15px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    margin-bottom: 10px;
}

.sidebar-header h2 {
    font-size: 22px;
    font-weight: 600;
    color: #ecf0f1;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
}

.sidebar-toggle {
    background: transparent;
    border: none;
    color: white;
    font-size: 20px;
    cursor: pointer;
    padding: 5px 10px;
    display: none;
}

.sidebar-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar-menu li {
    padding: 0;
    cursor: pointer;
    transition: all 0.2s ease;
}

.sidebar-menu li a {
    text-decoration: none;
    color: #ecf0f1;
    display: flex;
    align-items: center;
    padding: 12px 15px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.sidebar-menu li a i {
    margin-right: 12px;
    font-size: 16px;
    width: 20px;
    text-align: center;
}

.sidebar-menu li:hover {
    background: rgba(52, 73, 94, 0.8);
    border-left: 4px solid #1abc9c;
}

.sidebar-menu li:hover a {
    color: #1abc9c;
}

/* Logout Button */
.sidebar .logout {
    color: #e74c3c;
    font-weight: bold;
    margin-top: 20px;
}

.sidebar .logout:hover {
    background: rgba(231, 76, 60, 0.2);
    border-left: 4px solid #e74c3c;
}

/* Collapsed Sidebar */
.collapsed {
    width: 60px;
}

.collapsed .sidebar-header h2 {
    display: none;
}

.collapsed .sidebar-menu li a {
    justify-content: center;
    padding: 15px 0;
}

.collapsed .sidebar-menu li a i {
    margin-right: 0;
    font-size: 18px;
}

.collapsed .sidebar-menu li a span {
    display: none;
}

/* Main Content Area */
.main-content {
    margin-left: 250px;
    padding: 20px 30px;
    transition: all 0.3s ease-in-out;
    width: calc(100% - 250px);
    min-height: 100vh;
}

.expanded {
    margin-left: 60px;
    width: calc(100% - 60px);
}

/* Cards */
.dashboard-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.card {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
}

.card h3 {
    color: #2c3e50;
    margin-bottom: 15px;
    font-size: 18px;
    border-bottom: 2px solid #ecf0f1;
    padding-bottom: 10px;
}

/* Lists */
ul {
    list-style: none;
}

ul li {
    padding: 8px 0;
    border-bottom: 1px solid #f1f1f1;
}

ul li:last-child {
    border-bottom: none;
}

/* Profile Styles */
.profile-title {
    color: #2c3e50;
    margin: 20px 0;
    padding-bottom: 10px;
    border-bottom: 2px solid #ecf0f1;
}

.profile-card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
    margin-bottom: 30px;
    position: relative;
}

.profile-table {
    width: 100%;
    border-collapse: collapse;
}

.profile-table tr {
    border-bottom: 1px solid #f1f1f1;
}

.profile-table tr:last-child {
    border-bottom: none;
}

.profile-table td {
    padding: 12px 8px;
}

.profile-table td:first-child {
    width: 150px;
    font-weight: 600;
    color: #2c3e50;
}

.edit-btn {
    background: #3498db;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 4px;
    cursor: pointer;
    position: absolute;
    top: 25px;
    right: 25px;
    transition: background 0.3s ease;
}

.edit-btn:hover {
    background: #2980b9;
}

/* Animation */
.animate-profile {
    animation: fadeInUp 0.5s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Notifications */
.notification {
    background: #f8f9fa;
    border-left: 4px solid #3498db;
    padding: 10px 15px;
    margin-bottom: 10px;
    border-radius: 4px;
}

.notification.urgent {
    border-left-color: #e74c3c;
}

.notification .date {
    color: #7f8c8d;
    font-size: 12px;
}

/* Media Queries */
@media (max-width: 991px) {
    .sidebar {
        width: 60px;
    }
    
    .sidebar-header h2 {
        display: none;
    }
    
    .sidebar-menu li a {
        justify-content: center;
        padding: 15px 0;
    }
    
    .sidebar-menu li a i {
        margin-right: 0;
        font-size: 18px;
    }
    
    .sidebar-menu li a span {
        display: none;
    }
    
    .main-content {
        margin-left: 60px;
        width: calc(100% - 60px);
    }
    
    .sidebar-toggle {
        display: block;
        position: fixed;
        top: 15px;
        left: 15px;
        z-index: 1001;
        background: #2c3e50;
        padding: 5px 10px;
        border-radius: 4px;
    }
}

@media (max-width: 767px) {
    .dashboard-container {
        grid-template-columns: 1fr;
    }
    
    .card {
        margin-bottom: 15px;
    }
}
```