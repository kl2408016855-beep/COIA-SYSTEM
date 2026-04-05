<?php
require_once 'config.php';

if (!isLoggedIn() || !isStudent()) {
    redirect('Login.php');
}

$student_id = $_SESSION['user_id'];

// Get student information
$student_query = "SELECT * FROM students WHERE student_id = $student_id";
$student_result = mysqli_query($conn, $student_query);
$student = mysqli_fetch_assoc($student_result);

// Get enrolled classes
$classes_query = "SELECT c.* FROM class_enrollments ce 
                  JOIN classes c ON ce.class_id = c.class_id 
                  WHERE ce.student_id = $student_id";
$classes_result = mysqli_query($conn, $classes_query);

// Get selected class ID from URL
$selected_class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : null;

// Get materials for selected class
$materials_result = null;
$selected_class = null;

if ($selected_class_id) {
    // Verify student is enrolled in this class
    $verify_query = "SELECT c.* FROM classes c 
                     JOIN class_enrollments ce ON c.class_id = ce.class_id 
                     WHERE c.class_id = $selected_class_id AND ce.student_id = $student_id";
    $verify_result = mysqli_query($conn, $verify_query);
    
    if (mysqli_num_rows($verify_result) > 0) {
        $selected_class = mysqli_fetch_assoc($verify_result);
        
        // Get materials for this class
        $materials_query = "SELECT m.* FROM materials m 
                          WHERE m.class_id = $selected_class_id 
                          ORDER BY m.upload_date DESC";
        $materials_result = mysqli_query($conn, $materials_query);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Classes - COIA</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .class-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .class-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
            border-left: 5px solid #4a7c2c;
        }

        .class-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 20px rgba(74, 124, 44, 0.15);
        }

        .class-card h3 {
            color: #2d5016;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .class-info {
            font-size: 0.95rem;
            color: #555;
            margin: 0.5rem 0;
        }

        .class-info strong {
            color: #2d5016;
        }

        .view-btn {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.7rem 1.5rem;
            background: #4a7c2c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            font-size: 1rem;
            font-weight: 600;
        }

        .view-btn:hover {
            background: #2d5016;
            transform: translateY(-2px);
        }

        .materials-container {
            margin-top: 3rem;
        }

        .materials-header {
            background: linear-gradient(135deg, #2d5016 0%, #4a7c2c 100%);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .materials-header h2 {
            margin: 0;
            font-size: 2rem;
        }

        .back-btn {
            display: inline-block;
            padding: 0.6rem 1.5rem;
            background: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: #555;
        }

        .material-item {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #4a7c2c;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .material-item:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .material-item h3 {
            color: #2d5016;
            margin: 0 0 0.5rem 0;
        }

        .material-item p {
            color: #666;
            margin: 0.5rem 0;
        }

        .material-date {
            font-size: 0.85rem;
            color: #999;
            margin-top: 0.5rem;
        }

        .download-btn {
            display: inline-block;
            padding: 0.6rem 1.2rem;
            background: #4a7c2c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 1rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .download-btn:hover {
            background: #2d5016;
            transform: translateY(-2px);
        }

        .no-materials {
            background: #f8f9fa;
            padding: 2rem;
            text-align: center;
            border-radius: 10px;
            color: #666;
        }

        .no-classes {
            background: white;
            padding: 3rem;
            border-radius: 10px;
            text-align: center;
            color: #666;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <h2>COIA</h2>
                <p>Class Of Iqra Al-Mubarak</p>
            </div>
            <ul class="nav-menu">
                <li><a href="Student_Dashboard.php">Dashboard</a></li>
                <li><a href="Student_Payment.php">Payments</a></li>
                <li><a href="Student_Classes.php" class="active">Classes</a></li>
                <li><a href="Student_Contact.php">Contact</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>📚 My Classes</h1>
            <p>View your enrolled classes and learning materials</p>
        </div>

        <?php if ($selected_class): ?>
            <!-- Back to Classes -->
            <a href="Student_Classes.php" class="back-btn">← Back to Classes</a>

            <!-- Materials Section -->
            <div class="materials-container">
                <div class="materials-header">
                    <h2><?php echo htmlspecialchars($selected_class['class_name']); ?></h2>
                    <p style="margin-top: 0.5rem; opacity: 0.9;">📂 Learning Materials</p>
                </div>

                <?php if ($materials_result && mysqli_num_rows($materials_result) > 0): ?>
                    <?php while ($material = mysqli_fetch_assoc($materials_result)): ?>
                        <div class="material-item">
                            <h3><?php echo htmlspecialchars($material['title']); ?></h3>
                            <p><?php echo htmlspecialchars($material['description']); ?></p>
                            <div class="material-date">
                                📅 Uploaded: <?php echo date('d M Y H:i', strtotime($material['upload_date'])); ?>
                            </div>
                            <a href="<?php echo htmlspecialchars($material['file_path']); ?>" class="download-btn" download>
                                📥 Download Material
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-materials">
                        <p>📭 No materials uploaded yet for this class.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Classes List -->
            <h2 style="color: #2d5016; margin-bottom: 1.5rem;">Your Enrolled Classes</h2>

            <?php if (mysqli_num_rows($classes_result) > 0): ?>
                <div class="class-list">
                    <?php while ($class = mysqli_fetch_assoc($classes_result)): ?>
                        <div class="class-card">
                            <h3>🎓 <?php echo htmlspecialchars($class['class_name']); ?></h3>
                            <div class="class-info">
                                <strong>Session:</strong> <?php echo htmlspecialchars($class['session']); ?> at <?php echo date('h:i A', strtotime($class['class_time'])); ?>
                            </div>
                            <div class="class-info">
                                <strong>Monthly Fee:</strong> RM <?php echo number_format($class['price'], 2); ?>
                            </div>
                            <div class="class-info">
                                <strong>Description:</strong> <?php echo htmlspecialchars(substr($class['description'], 0, 100)); ?>...
                            </div>
                            <a href="Student_Classes.php?class_id=<?php echo $class['class_id']; ?>" class="view-btn">
                                View Materials
                            </a>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-classes">
                    <h3>No Classes Enrolled</h3>
                    <p>You haven't enrolled in any classes yet. Visit the Classes Info page to enroll in a class.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
