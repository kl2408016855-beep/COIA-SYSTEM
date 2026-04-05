<?php
require_once 'config.php';

if (!isLoggedIn() || !isTeacher()) {
    redirect('Login.php');
}

$teacher_id = $_SESSION['user_id'];
$message = '';

// Handle approval/rejection
if (isset($_GET['action']) && isset($_GET['id'])) {
    $student_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    // Check if the student is from this teacher's class
    $student_check = mysqli_query($conn, "SELECT s.student_id, c.teacher_id 
                                         FROM students s 
                                         JOIN classes c ON s.class_id = c.class_id 
                                         WHERE s.student_id = $student_id");
    
    if (mysqli_num_rows($student_check) > 0) {
        $student_class = mysqli_fetch_assoc($student_check);
        
        // Only allow if this is the teacher's class
        if ($student_class['teacher_id'] == $teacher_id) {
            if ($action == 'approve') {
                $update = "UPDATE students SET registration_status = 'approved', teacher_id = $teacher_id WHERE student_id = $student_id";
                if (mysqli_query($conn, $update)) {
                    $message = "Student approved successfully!";
                }
            } elseif ($action == 'reject') {
                $update = "UPDATE students SET registration_status = 'rejected' WHERE student_id = $student_id";
                if (mysqli_query($conn, $update)) {
                    $message = "Student rejected.";
                }
            } elseif ($action == 'delete') {
                $delete = "DELETE FROM students WHERE student_id = $student_id";
                if (mysqli_query($conn, $delete)) {
                    $message = "Student deleted successfully!";
                }
            }
        } else {
            $message = "❌ You can only approve students from your own class!";
        }
    }
}

// Search functionality
$search = '';
$search_query = '';
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
    $search_query = "AND (full_name LIKE '%$search%' OR email LIKE '%$search%' OR parent_name LIKE '%$search%')";
}

// Get students from this teacher's class
$students_query = "SELECT s.* FROM students s 
                   JOIN classes c ON s.class_id = c.class_id 
                   WHERE c.teacher_id = $teacher_id $search_query 
                   ORDER BY s.created_at DESC";
$students_result = mysqli_query($conn, $students_query);

// Get statistics for this teacher's students
$total_students = mysqli_num_rows(mysqli_query($conn, "SELECT s.student_id FROM students s 
                                               JOIN classes c ON s.class_id = c.class_id 
                                               WHERE c.teacher_id = $teacher_id"));
$pending_students = mysqli_num_rows(mysqli_query($conn, "SELECT s.student_id FROM students s 
                                                 JOIN classes c ON s.class_id = c.class_id 
                                                 WHERE c.teacher_id = $teacher_id AND s.registration_status = 'pending'"));
$approved_students = mysqli_num_rows(mysqli_query($conn, "SELECT s.student_id FROM students s 
                                                  JOIN classes c ON s.class_id = c.class_id 
                                                  WHERE c.teacher_id = $teacher_id AND s.registration_status = 'approved'"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - COIA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <h2>COIA</h2>
                <p>Class Of Iqra Al-Mubarak</p>
            </div>
            <ul class="nav-menu">
                <li><a href="Teacher_Dashboard.php" class="active">Manage Students</a></li>
                <li><a href="Teacher_Classes.php">Edit Class</a></li>
                <li><a href="Teacher_Materials.php">Upload Materials</a></li>
                <li><a href="Teacher_Payments.php">Verify Payments</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
            <p>Manage Student Registrations</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3>Total Students</h3>
                <p style="font-size: 2.5rem; color: #2d5016; font-weight: bold;"><?php echo $total_students; ?></p>
            </div>
            <div class="dashboard-card">
                <h3>Pending Approval</h3>
                <p style="font-size: 2.5rem; color: #ff6b35; font-weight: bold;"><?php echo $pending_students; ?></p>
            </div>
            <div class="dashboard-card">
                <h3>Approved Students</h3>
                <p style="font-size: 2.5rem; color: #4a7c2c; font-weight: bold;"><?php echo $approved_students; ?></p>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="table-container" style="margin-top: 2rem;">
            <form method="GET" action="" style="margin-bottom: 1rem;">
                <div class="form-group">
                    <input type="text" name="search" placeholder="Search by name, email, or parent name..." 
                           value="<?php echo htmlspecialchars($search); ?>" 
                           style="width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                <button type="submit" class="btn-action btn-view">Search</button>
                <a href="Teacher_Dashboard.php" class="btn-action" style="background: #6c757d; color: white; text-decoration: none;">Clear</a>
            </form>

            <h3>All Students</h3>
            <?php if (mysqli_num_rows($students_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student Name</th>
                            <th>Email</th>
                            <th>Age</th>
                            <th>Parent Name</th>
                            <th>Parent Phone</th>
                            <th>Class</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = mysqli_fetch_assoc($students_result)): 
                            // Get class name
                            $class_result = mysqli_query($conn, "SELECT class_name FROM classes WHERE class_id = {$student['class_id']}");
                            $class_data = mysqli_fetch_assoc($class_result);
                            $class_name = $class_data ? $class_data['class_name'] : 'N/A';
                        ?>
                            <tr>
                                <td><?php echo $student['student_id']; ?></td>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo $student['age']; ?></td>
                                <td><?php echo htmlspecialchars($student['parent_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['parent_phone']); ?></td>
                                <td><?php echo htmlspecialchars($class_name); ?></td>
                                <td>
                                    <span style="color: <?php 
                                        echo $student['registration_status'] == 'approved' ? '#4a7c2c' : 
                                            ($student['registration_status'] == 'pending' ? '#ff6b35' : 'red'); 
                                    ?>">
                                        <?php echo ucfirst($student['registration_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($student['registration_status'] == 'pending'): ?>
                                        <a href="?action=approve&id=<?php echo $student['student_id']; ?>" 
                                           class="btn-action" style="background: #4a7c2c; color: white;" 
                                           onclick="return confirm('Approve this student?')">Approve</a>
                                        <a href="?action=reject&id=<?php echo $student['student_id']; ?>" 
                                           class="btn-action" style="background: #dc3545; color: white;" 
                                           onclick="return confirm('Reject this student?')">Reject</a>
                                    <?php endif; ?>
                                    <a href="view_student.php?id=<?php echo $student['student_id']; ?>" 
                                       class="btn-action btn-view">View</a>
                                    <a href="?action=delete&id=<?php echo $student['student_id']; ?>" 
                                       class="btn-action" style="background: #dc3545; color: white;" 
                                       onclick="return confirm('Delete this student?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No students found.</p>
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