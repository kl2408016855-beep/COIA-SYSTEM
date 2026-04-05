<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('Login.php');
}

$student_id = $_SESSION['user_id'];

// Get student information
$student_query = "SELECT * FROM students WHERE student_id = $student_id";
$student_result = mysqli_query($conn, $student_query);
$student = mysqli_fetch_assoc($student_result);

// Get enrolled classes with prices
$classes_query = "SELECT c.* FROM class_enrollments ce 
                  JOIN classes c ON ce.class_id = c.class_id 
                  WHERE ce.student_id = $student_id";
$classes_result = mysqli_query($conn, $classes_query);

// Get learning materials
$materials_query = "SELECT m.* FROM materials m 
                    JOIN class_enrollments ce ON m.class_id = ce.class_id 
                    WHERE ce.student_id = $student_id 
                    ORDER BY m.upload_date DESC";
$materials_result = mysqli_query($conn, $materials_query);

// Get payment history
$payments_query = "SELECT p.*, c.class_name 
                   FROM payments p 
                   JOIN classes c ON p.class_id = c.class_id 
                   WHERE p.student_id = $student_id 
                   ORDER BY p.upload_date DESC";
$payments_result = mysqli_query($conn, $payments_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - COIA</title>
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
                <li><a href="Student_Dashboard.php" class="active">Dashboard</a></li>
                <li><a href="Student_Payment.php">Payments</a></li>
                <li><a href="Student_Classes.php">Classes</a></li>
                <li><a href="Student_Contact.php">Contact</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Welcome, <?php echo htmlspecialchars($student['full_name']); ?>!</h1>
            <p>Student Dashboard</p>
        </div>

        <div class="dashboard-grid">
            <!-- Student Information -->
            <div class="dashboard-card">
                <h3>My Information</h3>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($student['email']); ?></p>
                <p><strong>Age:</strong> <?php echo $student['age']; ?> years old</p>
                <p><strong>Parent/Guardian:</strong> <?php echo htmlspecialchars($student['parent_name']); ?></p>
                <p><strong>Parent Contact:</strong> <?php echo htmlspecialchars($student['parent_phone']); ?></p>
                <p><strong>Registration Date:</strong> <?php echo date('d M Y', strtotime($student['created_at'])); ?></p>
            </div>

            <!-- Quick Stats -->
            <div class="dashboard-card">
                <h3>My Progress</h3>
                <p><strong>Enrolled Classes:</strong> <?php echo mysqli_num_rows($classes_result); ?></p>
                <p><strong>Available Materials:</strong> <?php echo mysqli_num_rows($materials_result); ?></p>
                <p><strong>Payment Records:</strong> <?php echo mysqli_num_rows($payments_result); ?></p>
                <p><strong>Status:</strong> <span style="color: #4a7c2c; font-weight: bold;">Active</span></p>
            </div>
        </div>

        <!-- Enrolled Classes -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>My Classes</h3>
            <?php if (mysqli_num_rows($classes_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Session</th>
                            <th>Time</th>
                            <th>Monthly Fee</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($class = mysqli_fetch_assoc($classes_result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['session']); ?></td>
                                <td><?php echo date('h:i A', strtotime($class['class_time'])); ?></td>
                                <td>RM <?php echo number_format($class['price'], 2); ?></td>
                                <td><?php echo htmlspecialchars($class['description']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>You are not enrolled in any classes yet. Please contact the administrator.</p>
            <?php endif; ?>
        </div>

        <!-- Recent Payments -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>Recent Payments 
                <a href="Student_Payment.php" class="btn-action btn-view" style="float: right;">Upload Payment</a>
            </h3>
            <?php if (mysqli_num_rows($payments_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Class</th>
                            <th>Month/Year</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Upload Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $count = 0;
                        while ($payment = mysqli_fetch_assoc($payments_result)): 
                            if ($count >= 5) break; // Show only 5 recent
                            $count++;
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payment['class_name']); ?></td>
                                <td><?php echo $payment['payment_month'] . ' ' . $payment['payment_year']; ?></td>
                                <td>RM <?php echo number_format($payment['amount'], 2); ?></td>
                                <td>
                                    <span style="padding: 0.3rem 0.6rem; border-radius: 3px; color: white; background: <?php 
                                        echo $payment['payment_status'] == 'verified' ? '#4a7c2c' : 
                                            ($payment['payment_status'] == 'pending' ? '#ff6b35' : '#dc3545'); 
                                    ?>">
                                        <?php echo ucfirst($payment['payment_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($payment['upload_date'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <p style="text-align: center; margin-top: 1rem;">
                    <a href="Student_Payment.php" style="color: #2d5016;">View All Payments →</a>
                </p>
            <?php else: ?>
                <p>No payment records yet. <a href="Student_Payment.php" style="color: #2d5016;">Upload your first payment proof</a></p>
            <?php endif; ?>
        </div>

        <!-- Learning Materials -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>Learning Materials</h3>
            <?php if (mysqli_num_rows($materials_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Upload Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($material = mysqli_fetch_assoc($materials_result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($material['title']); ?></td>
                                <td><?php echo htmlspecialchars($material['description']); ?></td>
                                <td><?php echo date('d M Y', strtotime($material['upload_date'])); ?></td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($material['file_path']); ?>" 
                                       class="btn-action btn-view" target="_blank">View/Download</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No learning materials available yet.</p>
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