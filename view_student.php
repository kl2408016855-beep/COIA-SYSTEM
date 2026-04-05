<?php
require_once 'config.php';

if (!isLoggedIn() || !isTeacher()) {
    redirect('Login.php');
}

if (!isset($_GET['id'])) {
    redirect('Teacher_Dashboard.php');
}

$student_id = intval($_GET['id']);

// Get student details
$student_query = "SELECT s.*, t.name as teacher_name 
                  FROM students s 
                  LEFT JOIN teachers t ON s.teacher_id = t.teacher_id 
                  WHERE s.student_id = $student_id";
$student_result = mysqli_query($conn, $student_query);

if (mysqli_num_rows($student_result) == 0) {
    redirect('Teacher_Dashboard.php');
}

$student = mysqli_fetch_assoc($student_result);

// Get enrolled classes
$classes_query = "SELECT c.*, t.name as teacher_name 
                  FROM class_enrollments ce 
                  JOIN classes c ON ce.class_id = c.class_id 
                  JOIN teachers t ON c.teacher_id = t.teacher_id
                  WHERE ce.student_id = $student_id";
$classes_result = mysqli_query($conn, $classes_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Student Details - COIA</title>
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
                <li><a href="Teacher_Dashboard.php" class="active">Manage Students</a></li>
                <li><a href="Teacher_Classes.php">Edit Class</a></li>
                <li><a href="Teacher_Payments.php">Verify Payments</a></li>
                <li><a href="Teacher_Materials.php">Upload Materials</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Student Details</h1>
            <a href="Teacher_Dashboard.php" class="btn btn-secondary" style="display: inline-block; margin-top: 1rem;">← Back to Students List</a>
        </div>

        <div class="dashboard-grid">
            <!-- Personal Information -->
            <div class="dashboard-card">
                <h3>Personal Information</h3>
                <p><strong>Student ID:</strong> <?php echo $student['student_id']; ?></p>
                <p><strong>Full Name:</strong> <?php echo htmlspecialchars($student['full_name']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                <p><strong>Age:</strong> <?php echo $student['age']; ?> years old</p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($student['address']); ?></p>
                <p><strong>Registration Date:</strong> <?php echo date('d M Y, h:i A', strtotime($student['created_at'])); ?></p>
            </div>

            <!-- Registration Status -->
            <div class="dashboard-card">
                <h3>Registration Status</h3>
                <p><strong>Status:</strong> 
                    <span style="padding: 0.3rem 0.8rem; border-radius: 5px; font-weight: bold; color: white; background: <?php 
                        echo $student['registration_status'] == 'approved' ? '#4a7c2c' : 
                            ($student['registration_status'] == 'pending' ? '#ff6b35' : '#dc3545'); 
                    ?>">
                        <?php echo strtoupper($student['registration_status']); ?>
                    </span>
                </p>
                <?php if ($student['registration_status'] == 'pending'): ?>
                    <div style="margin-top: 1rem;">
                        <a href="Teacher_Dashboard.php?action=approve&id=<?php echo $student['student_id']; ?>" 
                           class="btn-action" style="background: #4a7c2c; color: white; display: inline-block; margin-right: 0.5rem;" 
                           onclick="return confirm('Approve this student?')">
                           Approve Student
                        </a>
                        <a href="Teacher_Dashboard.php?action=reject&id=<?php echo $student['student_id']; ?>" 
                           class="btn-action" style="background: #dc3545; color: white; display: inline-block;" 
                           onclick="return confirm('Reject this student?')">
                           Reject Student
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Parent/Guardian Information -->
            <div class="dashboard-card">
                <h3>Parent/Guardian Information</h3>
                <p><strong>Parent Name:</strong> <?php echo htmlspecialchars($student['parent_name']); ?></p>
                <p><strong>Parent Phone:</strong> <?php echo htmlspecialchars($student['parent_phone']); ?></p>
                <p><strong>Parent Email:</strong> 
                    <?php echo $student['parent_email'] ? htmlspecialchars($student['parent_email']) : '<em>Not provided</em>'; ?>
                </p>
            </div>

            <!-- Teacher Assignment -->
            <div class="dashboard-card">
                <h3>Teacher Assignment</h3>
                <?php if ($student['teacher_id']): ?>
                    <p><strong>Assigned Teacher:</strong> <?php echo htmlspecialchars($student['teacher_name']); ?></p>
                    <p style="color: #4a7c2c;">✓ Teacher assigned</p>
                <?php else: ?>
                    <p style="color: orange;">⚠ No teacher assigned yet</p>
                    <p><em>Teacher will be assigned when registration is approved</em></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Enrolled Classes -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>Enrolled Classes</h3>
            <?php if ($classes_result && mysqli_num_rows($classes_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Class ID</th>
                            <th>Class Name</th>
                            <th>Teacher</th>
                            <th>Session</th>
                            <th>Time</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($class = mysqli_fetch_assoc($classes_result)): ?>
                            <tr>
                                <td><?php echo $class['class_id']; ?></td>
                                <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['teacher_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['session']); ?></td>
                                <td><?php echo date('h:i A', strtotime($class['class_time'])); ?></td>
                                <td><?php echo htmlspecialchars($class['description']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="padding: 1rem; background: #f8f9fa; border-radius: 5px;">
                    📚 This student is not enrolled in any classes yet.
                    <?php if ($student['registration_status'] == 'approved'): ?>
                        <br><em>You can enroll this student in classes from the "Edit Class" section.</em>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>

        <!-- Action Buttons -->
        <div style="margin-top: 2rem; padding: 1.5rem; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="color: #2d5016; margin-bottom: 1rem;">Quick Actions</h3>
            <a href="Teacher_Dashboard.php" class="btn-action btn-view" style="margin-right: 0.5rem;">← Back to Students</a>
            <a href="Teacher_Classes.php" class="btn-action" style="background: #6c757d; color: white; margin-right: 0.5rem;">Edit Class</a>
            <a href="Teacher_Dashboard.php?action=delete&id=<?php echo $student['student_id']; ?>" 
               class="btn-action" style="background: #dc3545; color: white;" 
               onclick="return confirm('Are you sure you want to delete this student? This action cannot be undone!')">
               Delete Student
            </a>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>