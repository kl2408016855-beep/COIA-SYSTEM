<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('admin_login.php');
}

$message = '';
$error = '';

// Handle student deletion
if (isset($_GET['delete'])) {
    $student_id = intval($_GET['delete']);
    $delete = "DELETE FROM students WHERE student_id = $student_id";
    if (mysqli_query($conn, $delete)) {
        $message = "Student deleted successfully!";
    } else {
        $error = "Failed to delete student";
    }
}

// Get filter status from URL
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$status_query = $status_filter ? "AND registration_status = '$status_filter'" : '';

// Get students with class info
$students_query = "SELECT s.*, c.class_name FROM students s 
                   LEFT JOIN classes c ON s.class_id = c.class_id 
                   WHERE 1=1 $status_query 
                   ORDER BY s.created_at DESC";
$students_result = mysqli_query($conn, $students_query);

// Get statistics
$total_students = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM students"));
$pending_students = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM students WHERE registration_status = 'pending'"));
$approved_students = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM students WHERE registration_status = 'approved'"));
$rejected_students = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM students WHERE registration_status = 'rejected'"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Admin - COIA</title>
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
                <li><a href="admin_dashboard.php">Dashboard</a></li>
                <li><a href="admin_classes.php">Manage Classes</a></li>
                <li><a href="admin_teachers.php">Manage Teachers</a></li>
                <li><a href="admin_students.php" class="active">Manage Students</a></li>
                <li><a href="logout.php" class="btn-login"
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Manage Students</h1>
            <p>View student registrations and manage records (Students are approved by their assigned teachers)</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3>Total Students</h3>
                <p style="font-size: 2.5rem; color: #2d5016; font-weight: bold;"><?php echo $total_students; ?></p>
            </div>
            <div class="dashboard-card">
                <h3>Pending</h3>
                <p style="font-size: 2.5rem; color: #ff6b35; font-weight: bold;"><?php echo $pending_students; ?></p>
                <a href="?status=pending" style="color: #ff6b35; text-decoration: none; font-weight: bold;">View →</a>
            </div>
            <div class="dashboard-card">
                <h3>Approved</h3>
                <p style="font-size: 2.5rem; color: #4a7c2c; font-weight: bold;"><?php echo $approved_students; ?></p>
                <a href="?status=approved" style="color: #4a7c2c; text-decoration: none; font-weight: bold;">View →</a>
            </div>
            <div class="dashboard-card">
                <h3>Rejected</h3>
                <p style="font-size: 2.5rem; color: #dc3545; font-weight: bold;"><?php echo $rejected_students; ?></p>
                <a href="?status=rejected" style="color: #dc3545; text-decoration: none; font-weight: bold;">View →</a>
            </div>
        </div>

        <!-- Filter Buttons -->
        <div style="margin: 1.5rem 0; display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="admin_students.php" class="btn-action" style="background: <?php echo !$status_filter ? '#2d5016' : '#6c757d'; ?>; color: white;">All Students</a>
            <a href="?status=pending" class="btn-action" style="background: <?php echo $status_filter == 'pending' ? '#ff6b35' : '#6c757d'; ?>; color: white;">Pending</a>
            <a href="?status=approved" class="btn-action" style="background: <?php echo $status_filter == 'approved' ? '#4a7c2c' : '#6c757d'; ?>; color: white;">Approved</a>
            <a href="?status=rejected" class="btn-action" style="background: <?php echo $status_filter == 'rejected' ? '#dc3545' : '#6c757d'; ?>; color: white;">Rejected</a>
        </div>

        <!-- Students Table -->
        <div class="table-container">
            <h3><?php echo $status_filter ? ucfirst($status_filter) . ' Students' : 'All Students'; ?></h3>
            <?php if (mysqli_num_rows($students_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Class</th>
                            <th>Age</th>
                            <th>Parent</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = mysqli_fetch_assoc($students_result)): ?>
                            <tr>
                                <td><?php echo $student['student_id']; ?></td>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?></td>
                                <td><?php echo $student['age']; ?></td>
                                <td><?php echo htmlspecialchars($student['parent_name']); ?></td>
                                <td>
                                    <span style="color: <?php 
                                        echo $student['registration_status'] == 'approved' ? '#4a7c2c' : 
                                            ($student['registration_status'] == 'pending' ? '#ff6b35' : 'red'); 
                                    ?>; font-weight: bold;">
                                        <?php echo ucfirst($student['registration_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?action=delete&id=<?php echo $student['student_id']; ?>" 
                                       class="btn-action" style="background: #dc3545; color: white; font-size: 0.85rem;" 
                                       onclick="return confirm('Delete this student?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No students found <?php echo $status_filter ? "with status: " . ucfirst($status_filter) : ""; ?>.</p>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
