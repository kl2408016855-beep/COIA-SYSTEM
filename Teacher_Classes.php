<?php
require_once 'config.php';

if (!isLoggedIn() || !isTeacher()) {
    redirect('Login.php');
}

$teacher_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle class update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_class'])) {
    $class_id = intval($_POST['class_id']);
    $class_day = sanitize($_POST['class_day']);
    $class_time = sanitize($_POST['class_time']);
    $price = floatval($_POST['price']);
    $description = sanitize($_POST['description']);
    
    // Verify class belongs to this teacher
    $check = mysqli_query($conn, "SELECT class_id FROM classes WHERE class_id = $class_id AND teacher_id = $teacher_id");
    
    if (mysqli_num_rows($check) > 0) {
        $update = "UPDATE classes SET session = '$class_day', class_time = '$class_time', price = $price, description = '$description' 
                   WHERE class_id = $class_id AND teacher_id = $teacher_id";
        
        if (mysqli_query($conn, $update)) {
            $message = "Class updated successfully!";
        } else {
            $error = "Update failed: " . mysqli_error($conn);
        }
    } else {
        $error = "You can only edit your own class!";
    }
}

// Get all classes
$classes_query = "SELECT c.*, COUNT(ce.enrollment_id) as enrolled_count 
                  FROM classes c 
                  LEFT JOIN class_enrollments ce ON c.class_id = ce.class_id 
                  WHERE c.teacher_id = $teacher_id 
                  GROUP BY c.class_id 
                  ORDER BY c.session, c.class_time";
$classes_result = mysqli_query($conn, $classes_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Class - COIA</title>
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
            <h1>Edit Your Class</h1>
            <p>Update your class details</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Edit Class Form -->
        <?php if (mysqli_num_rows($classes_result) > 0): ?>
            <?php $class = mysqli_fetch_assoc($classes_result); ?>
            <div class="form-container">
                <h2><?php echo htmlspecialchars($class['class_name']); ?></h2>
                <form method="POST" action="">
                    <input type="hidden" name="class_id" value="<?php echo $class['class_id']; ?>">
                    
                    <div class="form-group">
                        <label for="class_name">Class Name</label>
                        <input type="text" id="class_name" value="<?php echo htmlspecialchars($class['class_name']); ?>" disabled style="background: #f0f0f0; cursor: not-allowed;">
                        <small style="color: #666;">Class name cannot be changed</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_day">Session *</label>
                        <select id="class_day" name="class_day" required>
                            <option value="Sesi Pagi" <?php echo ($class['session'] == 'Sesi Pagi') ? 'selected' : ''; ?>>Sesi Pagi</option>
                            <option value="Sesi Petang" <?php echo ($class['session'] == 'Sesi Petang') ? 'selected' : ''; ?>>Sesi Petang</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_time">Class Time *</label>
                        <input type="time" id="class_time" name="class_time" value="<?php echo substr($class['class_time'], 0, 5); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="max_students">Maximum Students</label>
                        <input type="number" id="max_students" value="<?php echo $class['max_students']; ?>" disabled style="background: #f0f0f0; cursor: not-allowed;">
                        <small style="color: #666;">Contact admin to change capacity</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Monthly Fee (RM) *</label>
                        <input type="number" id="price" name="price" step="0.01" value="<?php echo $class['price']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" required><?php echo htmlspecialchars($class['description']); ?></textarea>
                    </div>
                    
                    <button type="submit" name="update_class" class="btn-submit">Update Class</button>
                </form>
            </div>
            
            <!-- Class Info -->
            <div class="table-container" style="margin-top: 2rem;">
                <h3>Class Information</h3>
                <div style="background: #f9f9f9; padding: 1.5rem; border-radius: 5px;">
                    <p><strong>Class Name:</strong> <?php echo htmlspecialchars($class['class_name']); ?></p>
                    <p><strong>Session:</strong> <?php echo htmlspecialchars($class['session']); ?></p>
                    <p><strong>Time:</strong> <?php echo date('h:i A', strtotime($class['class_time'])); ?></p>
                    <p><strong>Enrolled Students:</strong> <?php echo $class['enrolled_count']; ?> / <?php echo $class['max_students']; ?></p>
                    <p><strong>Monthly Fee:</strong> RM <?php echo number_format($class['price'], 2); ?></p>
                    <a href="view_class.php?id=<?php echo $class['class_id']; ?>" class="btn-action btn-view">View Students</a>
                </div>
            </div>
        <?php else: ?>
            <div style="background: #fff3cd; padding: 1rem; border-radius: 5px; border-left: 4px solid #ffc107; margin-bottom: 2rem;">
                <p style="margin: 0; color: #856404;">⚠️ No class assigned to you yet. Please contact the administrator.</p>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>