<?php
require_once 'config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('admin_login.php');
}

$message = '';
$error = '';

// Handle class creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_class'])) {
    $class_name = sanitize($_POST['class_name']);
    $teacher_id = intval($_POST['teacher_id']);
    $class_day = sanitize($_POST['class_day']);
    $class_time = sanitize($_POST['class_time']);
    $max_students = intval($_POST['max_students']);
    $price = floatval($_POST['price']);
    $description = sanitize($_POST['description']);
    
    if ($teacher_id <= 0) {
        $error = "Please select a teacher!";
    } else {
        $insert = "INSERT INTO classes (class_name, teacher_id, session, class_time, max_students, price, description) 
                   VALUES ('$class_name', $teacher_id, '$class_day', '$class_time', $max_students, $price, '$description')";
        
        if (mysqli_query($conn, $insert)) {
            $message = "Class created successfully!";
        } else {
            $error = "Failed to create class: " . mysqli_error($conn);
        }
    }
}

// Handle class update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_class'])) {
    $class_id = intval($_POST['class_id']);
    $class_name = sanitize($_POST['class_name']);
    $teacher_id = intval($_POST['teacher_id']);
    $class_day = sanitize($_POST['class_day']);
    $class_time = sanitize($_POST['class_time']);
    $max_students = intval($_POST['max_students']);
    $price = floatval($_POST['price']);
    $description = sanitize($_POST['description']);
    
    if ($teacher_id <= 0) {
        $error = "Please select a teacher!";
    } else {
        $update = "UPDATE classes SET class_name = '$class_name', teacher_id = $teacher_id, session = '$class_day', 
                   class_time = '$class_time', max_students = $max_students, price = $price, description = '$description' 
                   WHERE class_id = $class_id";
        
        if (mysqli_query($conn, $update)) {
            $message = "Class updated successfully!";
        } else {
            $error = "Failed to update class: " . mysqli_error($conn);
        }
    }
}

// Handle class deletion
if (isset($_GET['delete'])) {
    $class_id = intval($_GET['delete']);
    $delete = "DELETE FROM classes WHERE class_id = $class_id";
    if (mysqli_query($conn, $delete)) {
        $message = "Class deleted successfully!";
    } else {
        $error = "Failed to delete class: " . mysqli_error($conn);
    }
}

// Get all classes with teacher info
$classes_query = "SELECT c.*, t.name as teacher_name, COUNT(s.student_id) as enrolled_count 
                  FROM classes c 
                  LEFT JOIN teachers t ON c.teacher_id = t.teacher_id 
                  LEFT JOIN students s ON c.class_id = s.class_id AND s.registration_status = 'approved'
                  GROUP BY c.class_id 
                  ORDER BY c.session, c.class_time";
$classes_result = mysqli_query($conn, $classes_query);

// Get all teachers
$teachers_query = "SELECT teacher_id, name FROM teachers ORDER BY name";
$teachers_result = mysqli_query($conn, $teachers_query);

// Check if editing
$edit_class = null;
if (isset($_GET['edit'])) {
    $class_id = intval($_GET['edit']);
    $edit_result = mysqli_query($conn, "SELECT * FROM classes WHERE class_id = $class_id");
    $edit_class = mysqli_fetch_assoc($edit_result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classes - Admin - COIA</title>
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
                <li><a href="admin_classes.php" class="active">Manage Classes</a></li>
                <li><a href="admin_teachers.php">Manage Teachers</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1><?php echo $edit_class ? 'Edit Class' : 'Manage Classes'; ?></h1>
            <p>Add, edit, or delete classes</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Add/Edit Class Form -->
        <div class="form-container">
            <h2><?php echo $edit_class ? 'Edit Class' : 'Add New Class'; ?></h2>
            <form method="POST" action="">
                <?php if ($edit_class): ?>
                    <input type="hidden" name="class_id" value="<?php echo $edit_class['class_id']; ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="class_name">Class Name *</label>
                    <input type="text" id="class_name" name="class_name" required 
                           value="<?php echo $edit_class ? htmlspecialchars($edit_class['class_name']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="teacher_id">Assign Teacher *</label>
                    <select id="teacher_id" name="teacher_id" required>
                        <option value="">-- Select Teacher --</option>
                        <?php 
                        mysqli_data_seek($teachers_result, 0);
                        while ($teacher = mysqli_fetch_assoc($teachers_result)): 
                        ?>
                            <option value="<?php echo $teacher['teacher_id']; ?>" 
                                    <?php echo ($edit_class && $edit_class['teacher_id'] == $teacher['teacher_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($teacher['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="class_day">Session *</label>
                    <select id="class_day" name="class_day" required>
                        <option value="Sesi Pagi" <?php echo ($edit_class && $edit_class['session'] == 'Sesi Pagi') ? 'selected' : ''; ?>>Sesi Pagi</option>
                        <option value="Sesi Petang" <?php echo ($edit_class && $edit_class['session'] == 'Sesi Petang') ? 'selected' : ''; ?>>Sesi Petang</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="class_time">Class Time *</label>
                    <input type="time" id="class_time" name="class_time" required
                           value="<?php echo $edit_class ? substr($edit_class['class_time'], 0, 5) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="max_students">Maximum Students *</label>
                    <input type="number" id="max_students" name="max_students" required min="1" max="50"
                           value="<?php echo $edit_class ? $edit_class['max_students'] : '15'; ?>">
                </div>
                
                <div class="form-group">
                    <label for="price">Monthly Fee (RM) *</label>
                    <input type="number" id="price" name="price" step="0.01" required min="0"
                           value="<?php echo $edit_class ? $edit_class['price'] : '50.00'; ?>">
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" required><?php echo $edit_class ? htmlspecialchars($edit_class['description']) : ''; ?></textarea>
                </div>
                
                <button type="submit" name="<?php echo $edit_class ? 'update_class' : 'add_class'; ?>" class="btn-submit">
                    <?php echo $edit_class ? 'Update Class' : 'Add Class'; ?>
                </button>
                <?php if ($edit_class): ?>
                    <a href="admin_classes.php" class="btn-action" style="background: #6c757d; color: white;">Cancel</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- Classes List -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>All Classes</h3>
            <?php if (mysqli_num_rows($classes_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Class Name</th>
                            <th>Teacher</th>
                            <th>Session</th>
                            <th>Time</th>
                            <th>Enrolled</th>
                            <th>Max</th>
                            <th>Fee (RM)</th>
                            <th>Actions</th>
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
                                <td><?php echo $class['enrolled_count']; ?></td>
                                <td><?php echo $class['max_students']; ?></td>
                                <td style="font-weight: bold; color: #4a7c2c;">RM <?php echo number_format($class['price'], 2); ?></td>
                                <td>
                                    <a href="?edit=<?php echo $class['class_id']; ?>" class="btn-action btn-view">Edit</a>
                                    <a href="?delete=<?php echo $class['class_id']; ?>" class="btn-action" style="background: #dc3545; color: white;" 
                                       onclick="return confirm('Delete this class? All enrollments will be affected.')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No classes found.</p>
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
