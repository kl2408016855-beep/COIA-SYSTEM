<?php
require_once 'config.php';

// Secure query using prepared statement
$stmt = $conn->prepare("
    SELECT c.*, 
    (SELECT COUNT(*) FROM students s WHERE s.class_id = c.class_id AND s.registration_status != 'rejected') as enrolled_count
    FROM classes c
    GROUP BY c.class_id
    ORDER BY c.session, c.class_time
");
$stmt->execute();
$classes_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Information - COIA</title>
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
                <li><a href="index.html">Home</a></li>
                <li><a href="Class_Info.php" class="active">Class Info</a></li>
                <li><a href="About_Us.html">About Us</a></li>
                <li><a href="Contact.html">Contact</a></li>
                <li><a href="Teacher_Register.php">Teacher Register</a></li>
                <li><a href="Login.php" class="btn-login">Login</a></li>
            </ul>
        </div>
    </nav>

    <section style="padding: 4rem 2rem; min-height: calc(100vh - 200px);">
        <div class="container">
            <h1 style="text-align: center; color: #2d5016; margin-bottom: 2rem;">Available Classes</h1>
            <p style="text-align: center; margin-bottom: 3rem; font-size: 1.1rem;">
                Choose from our comprehensive Iqra' classes designed for different learning levels
            </p>

            <div class="dashboard-grid">
                <?php if (mysqli_num_rows($classes_result) > 0): ?>
                    <?php while ($class = mysqli_fetch_assoc($classes_result)): ?>
                        <div class="dashboard-card">
                            <h3 style="color: #2d5016; border-bottom: 2px solid #4a7c2c; padding-bottom: 0.5rem;">
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </h3>
                            <p><strong>Session:</strong> <?php echo htmlspecialchars($class['session']); ?></p>
                            <p><strong>Time:</strong> <?php echo date('h:i A', strtotime($class['class_time'])); ?></p>
                            <p><strong>Monthly Fee:</strong> <span style="color: #4a7c2c; font-weight: bold; font-size: 1.2rem;">RM <?php echo number_format($class['price'], 2); ?></span></p>
                            <p><strong>Seats Filled:</strong> 
                                <?php echo $class['enrolled_count']; ?> / <?php echo $class['max_students']; ?>
                            </p>
                            <p><strong>Description:</strong><br>
                                <?php echo htmlspecialchars($class['description']); ?>
                            </p>
                            <div style="margin-top: 1rem;">
                                <a href="register.php?class_id=<?php echo $class['class_id']; ?>" class="btn btn-primary" style="text-decoration: none; display: inline-block; text-align: center; background: #2d5016;">
                                    Register Now
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="text-align: center; grid-column: 1 / -1;">No classes available at the moment. Please check back later.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>