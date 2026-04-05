<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('admin_login.php');
}

$message = '';
$error = '';

// Handle teacher approval/rejection
if (isset($_GET['action']) && isset($_GET['id'])) {
    $teacher_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        $update = "UPDATE teachers SET registration_status = 'approved' WHERE teacher_id = $teacher_id";
        if (mysqli_query($conn, $update)) {
            $message = "Teacher approved successfully!";
        } else {
            $error = "Failed to approve teacher";
        }
    } elseif ($action == 'reject') {
        $delete = "DELETE FROM teachers WHERE teacher_id = $teacher_id";
        if (mysqli_query($conn, $delete)) {
            $message = "Teacher registration rejected and deleted!";
        } else {
            $error = "Failed to reject teacher";
        }
    }
}

// Handle teacher deletion (approved teachers only)
if (isset($_GET['delete'])) {
    $teacher_id = intval($_GET['delete']);
    $delete = "DELETE FROM teachers WHERE teacher_id = $teacher_id";
    if (mysqli_query($conn, $delete)) {
        $message = "Teacher deleted successfully!";
    } else {
        $error = "Failed to delete teacher: " . mysqli_error($conn);
    }
}

// Get all teachers with class count
$pending_teachers_query = "SELECT t.*, COUNT(c.class_id) as class_count 
                   FROM teachers t 
                   LEFT JOIN classes c ON t.teacher_id = c.teacher_id 
                   WHERE t.registration_status = 'pending'
                   GROUP BY t.teacher_id 
                   ORDER BY t.created_at DESC";
$pending_teachers_result = mysqli_query($conn, $pending_teachers_query);

$approved_teachers_query = "SELECT t.*, COUNT(c.class_id) as class_count 
                   FROM teachers t 
                   LEFT JOIN classes c ON t.teacher_id = c.teacher_id 
                   WHERE t.registration_status = 'approved'
                   GROUP BY t.teacher_id 
                   ORDER BY t.name";
$approved_teachers_result = mysqli_query($conn, $approved_teachers_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teachers - Admin - COIA</title>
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
                <li><a href="admin_teachers.php" class="active">Manage Teachers</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Manage Teachers</h1>
            <p>Approve pending teacher registrations and manage approved teachers</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Pending Teacher Registrations -->
        <div class="table-container" style="margin-bottom: 2rem;">
            <h3>⏳ Pending Teacher Registrations</h3>
            <?php if (mysqli_num_rows($pending_teachers_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Registration Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($teacher = mysqli_fetch_assoc($pending_teachers_result)): ?>
                            <tr style="background: #fff3cd;">
                                <td><?php echo $teacher['teacher_id']; ?></td>
                                <td><?php echo htmlspecialchars($teacher['name']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($teacher['created_at'])); ?></td>
                                <td>
                                    <a href="?action=approve&id=<?php echo $teacher['teacher_id']; ?>" 
                                       class="btn-action" style="background: #4a7c2c; color: white;" 
                                       onclick="return confirm('Approve this teacher?')">✓ Approve</a>
                                    <a href="?action=reject&id=<?php echo $teacher['teacher_id']; ?>" 
                                       class="btn-action" style="background: #dc3545; color: white;" 
                                       onclick="return confirm('Reject this teacher registration?')">✗ Reject</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="background: #d4edda; padding: 1rem; border-radius: 5px; color: #155724;">
                    <p>✓ No pending registrations. All teachers are approved!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Approved Teachers -->
        <div class="table-container">
            <h3>✓ Approved Teachers</h3>
            <?php if (mysqli_num_rows($approved_teachers_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Classes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($teacher = mysqli_fetch_assoc($approved_teachers_result)): ?>
                            <tr>
                                <td><?php echo $teacher['teacher_id']; ?></td>
                                <td><?php echo htmlspecialchars($teacher['name']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                <td>
                                    <span style="background: #2d5016; color: white; padding: 0.3rem 0.6rem; border-radius: 3px; font-weight: bold;">
                                        <?php echo $teacher['class_count']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?delete=<?php echo $teacher['teacher_id']; ?>" 
                                       class="btn-action" style="background: #dc3545; color: white;" 
                                       onclick="return confirm('Delete this teacher? Associated classes will be affected.')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No approved teachers yet.</p>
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
