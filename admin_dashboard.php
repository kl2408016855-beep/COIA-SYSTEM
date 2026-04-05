<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('admin_login.php');
}

// Get statistics
$total_classes = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM classes"));
$total_teachers = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM teachers WHERE registration_status = 'approved'"));
$pending_teachers = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM teachers WHERE registration_status = 'pending'"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - COIA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <h2>COIA</h2>
                <p>Admin Panel</p>
            </div>
            <ul class="nav-menu">
                <li><a href="admin_dashboard.php" class="active">Dashboard</a></li>
                <li><a href="admin_classes.php">Manage Classes</a></li>
                <li><a href="admin_teachers.php">Manage Teachers</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Welcome, Administrator!</h1>
            <p>System Overview & Management</p>
        </div>

        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3>Total Classes</h3>
                <p style="font-size: 2.5rem; color: #2d5016; font-weight: bold;"><?php echo $total_classes; ?></p>
                <a href="admin_classes.php" style="color: #2d5016; text-decoration: none; font-weight: bold;">View Classes →</a>
            </div>
            <div class="dashboard-card">
                <h3>Approved Teachers</h3>
                <p style="font-size: 2.5rem; color: #ff6b35; font-weight: bold;"><?php echo $total_teachers; ?></p>
                <a href="admin_teachers.php" style="color: #ff6b35; text-decoration: none; font-weight: bold;">View Teachers →</a>
            </div>
            <div class="dashboard-card">
                <h3>Pending Teacher Approvals</h3>
                <p style="font-size: 2.5rem; color: #ffc107; font-weight: bold;"><?php echo $pending_teachers; ?></p>
                <a href="admin_teachers.php" style="color: #ffc107; text-decoration: none; font-weight: bold;">Review →</a>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>Quick Actions</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                <a href="admin_classes.php?action=add" class="btn-action" style="background: #2d5016; color: white; text-align: center; padding: 1rem; border-radius: 5px; text-decoration: none; font-weight: bold;">
                    ➕ Add New Class
                </a>
                <a href="admin_teachers.php" class="btn-action" style="background: #ff6b35; color: white; text-align: center; padding: 1rem; border-radius: 5px; text-decoration: none; font-weight: bold;">
                    👨‍🏫 Approve Teachers
                </a>
            </div>
        </div>

        <!-- System Information -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>System Information</h3>
            <div style="background: #f9f9f9; padding: 1.5rem; border-radius: 5px;">
                <p><strong>Approved Teachers:</strong> <?php echo $total_teachers; ?></p>
                <p><strong>Pending Teacher Approvals:</strong> <?php echo $pending_teachers; ?></p>
            </div>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
