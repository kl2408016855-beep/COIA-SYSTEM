<?php
require_once 'config.php';

if (!isLoggedIn() || !isTeacher()) {
    redirect('Login.php');
}

if (!isset($_GET['id'])) {
    redirect('Teacher_Classes.php');
}

$class_id = intval($_GET['id']);
$teacher_id = $_SESSION['user_id'];

// Get class details
$class_query = "SELECT c.*, t.name as teacher_name 
                FROM classes c 
                JOIN teachers t ON c.teacher_id = t.teacher_id 
                WHERE c.class_id = $class_id AND c.teacher_id = $teacher_id";
$class_result = mysqli_query($conn, $class_query);

if (mysqli_num_rows($class_result) == 0) {
    redirect('Teacher_Classes.php');
}

$class = mysqli_fetch_assoc($class_result);

// Handle enrollment actions
$message = '';
if (isset($_GET['action']) && isset($_GET['student_id'])) {
    $student_id = intval($_GET['student_id']);
    $action = $_GET['action'];
    
    if ($action == 'enroll' && isset($_GET['enroll_student'])) {
        // Check capacity before enrolling
        $cap_check = mysqli_query($conn, "SELECT max_students, 
                                         (SELECT COUNT(*) FROM class_enrollments WHERE class_id = $class_id) as current_count 
                                         FROM classes WHERE class_id = $class_id");
        $cap_data = mysqli_fetch_assoc($cap_check);

        if ($cap_data['max_students'] > 0 && $cap_data['current_count'] >= $cap_data['max_students']) {
            $message = "Error: Cannot enroll student. This class is already full!";
        } else {
            $check = mysqli_query($conn, "SELECT * FROM class_enrollments WHERE student_id = $student_id AND class_id = $class_id");
            if (mysqli_num_rows($check) == 0) {
                $insert = "INSERT INTO class_enrollments (student_id, class_id) VALUES ($student_id, $class_id)";
                if (mysqli_query($conn, $insert)) {
                    $message = "Student enrolled successfully!";
                }
            } else {
                $message = "Student already enrolled in this class!";
            }
        }
    } elseif ($action == 'remove') {
        $delete = "DELETE FROM class_enrollments WHERE student_id = $student_id AND class_id = $class_id";
        if (mysqli_query($conn, $delete)) {
            $message = "Student removed from class!";
        }
    }
}

// Get enrolled students
$enrolled_query = "SELECT s.*, ce.enrollment_date 
                   FROM class_enrollments ce 
                   JOIN students s ON ce.student_id = s.student_id 
                   WHERE ce.class_id = $class_id 
                   ORDER BY s.full_name";
$enrolled_result = mysqli_query($conn, $enrolled_query);

// Get available students
$available_query = "SELECT * FROM students 
                    WHERE registration_status = 'approved' 
                    AND teacher_id = $teacher_id 
                    AND student_id NOT IN (
                        SELECT student_id FROM class_enrollments WHERE class_id = $class_id
                    )
                    ORDER BY full_name";
$available_result = mysqli_query($conn, $available_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Class Students - COIA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <h2>COIA</h2>
                <p>Teacher Dashboard</p>
            </div>
            <ul class="nav-menu">
                <li><a href="Teacher_Dashboard.php">Manage Students</a></li>
                <li><a href="Teacher_Classes.php" class="active">Edit Class</a></li>
                <li><a href="Teacher_Payments.php">Verify Payments</a></li>
                <li><a href="Teacher_Materials.php">Upload Materials</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1><?php echo htmlspecialchars($class['class_name']); ?></h1>
            <p>Manage Students in This Class</p>
            <a href="Teacher_Classes.php" class="btn btn-secondary" style="display: inline-block; margin-top: 1rem;">← Back to Classes</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Class Information -->
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3>Class Details</h3>
                <p><strong>Session:</strong> <?php echo htmlspecialchars($class['session']); ?></p>
                <p><strong>Time:</strong> <?php echo date('h:i A', strtotime($class['class_time'])); ?></p>
                <p><strong>Teacher:</strong> <?php echo htmlspecialchars($class['teacher_name']); ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Enrollment Status</h3>
                <p><strong>Enrolled Students:</strong> <?php echo mysqli_num_rows($enrolled_result); ?></p>
                <p><strong>Maximum Students:</strong> <?php echo $class['max_students']; ?></p>
                <p><strong>Available Seats:</strong> <?php echo ($class['max_students'] - mysqli_num_rows($enrolled_result)); ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Description</h3>
                <p><?php echo htmlspecialchars($class['description']); ?></p>
            </div>
        </div>

        <!-- Enrolled Students -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>Enrolled Students</h3>
            <?php if (mysqli_num_rows($enrolled_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Age</th>
                            <th>Parent Name</th>
                            <th>Parent Phone</th>
                            <th>Enrollment Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = mysqli_fetch_assoc($enrolled_result)): ?>
                            <tr>
                                <td><?php echo $student['student_id']; ?></td>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo $student['age']; ?></td>
                                <td><?php echo htmlspecialchars($student['parent_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['parent_phone']); ?></td>
                                <td><?php echo date('d M Y', strtotime($student['enrollment_date'])); ?></td>
                                <td>
                                    <a href="view_student.php?id=<?php echo $student['student_id']; ?>" 
                                       class="btn-action btn-view">View Details</a>
                                    <a href="?id=<?php echo $class_id; ?>&action=remove&student_id=<?php echo $student['student_id']; ?>" 
                                       class="btn-action" style="background: #dc3545; color: white;" 
                                       onclick="return confirm('Remove this student from class?')">Remove</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No students enrolled in this class yet.</p>
            <?php endif; ?>
        </div>

        <!-- Available Students to Enroll -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>Add Students to This Class</h3>
            <?php if (mysqli_num_rows($available_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Age</th>
                            <th>Parent Name</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($student = mysqli_fetch_assoc($available_result)): ?>
                            <tr>
                                <td><?php echo $student['student_id']; ?></td>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                <td><?php echo $student['age']; ?></td>
                                <td><?php echo htmlspecialchars($student['parent_name']); ?></td>
                                <td>
                                    <a href="?id=<?php echo $class_id; ?>&action=enroll&student_id=<?php echo $student['student_id']; ?>&enroll_student=1" 
                                       class="btn-action" style="background: #4a7c2c; color: white;" 
                                       onclick="return confirm('Enroll this student in the class?')">Enroll</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>All approved students are already enrolled in this class or no approved students available.</p>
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