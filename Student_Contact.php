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

// Get enrolled classes with teacher information
$classes_query = "SELECT c.*, t.name as teacher_name, t.phone as teacher_phone, t.email as teacher_email
                  FROM class_enrollments ce 
                  JOIN classes c ON ce.class_id = c.class_id 
                  LEFT JOIN teachers t ON c.teacher_id = t.teacher_id
                  WHERE ce.student_id = $student_id
                  ORDER BY c.class_name";
$classes_result = mysqli_query($conn, $classes_query);

// FAQ questions
$faqs = array(
    array(
        'question' => 'How do I download course materials?',
        'answer' => 'You can download all course materials from your Classes section. Click on the class to view available materials and click the download button.'
    ),
    array(
        'question' => 'How can I view my payment history?',
        'answer' => 'Visit the Payments section in your dashboard to view all your payment records and invoices.'
    ),
    array(
        'question' => 'What should I do if I cannot attend a class?',
        'answer' => 'Please contact your teacher directly via email or during class sessions to inform them about your absence.'
    ),
    array(
        'question' => 'How do I enroll in a new class?',
        'answer' => 'Visit the Class Info page from the home menu to view all available classes and enroll in the ones you are interested in.'
    ),
    array(
        'question' => 'What are the system requirements for accessing materials?',
        'answer' => 'You need a modern web browser (Chrome, Firefox, Safari, or Edge) and an active internet connection to access all materials.'
    ),
    array(
        'question' => 'How can I contact the teacher?',
        'answer' => 'You can contact your teacher directly via their email address shown in your class details.'
    )
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Teacher - COIA</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .contact-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            margin-bottom: 3rem;
        }

        .contact-form-section,
        .contact-info-section {
            background: white;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .contact-form-section h2,
        .contact-info-section h2 {
            color: #2d5016;
            margin-bottom: 1.5rem;
            font-size: 1.8rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
        }

        .form-group textarea,
        .form-group input {
            width: 100%;
            padding: 0.9rem;
            border: 2px solid #e0e0e0;
            border-radius: 7px;
            font-size: 1rem;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .form-group textarea:focus,
        .form-group input:focus {
            outline: none;
            border-color: #4a7c2c;
            box-shadow: 0 0 0 3px rgba(74, 124, 44, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 150px;
        }

        .contact-btn {
            width: 100%;
            background: linear-gradient(135deg, #4a7c2c 0%, #2d5016 100%);
            color: white;
            padding: 1rem;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(45, 80, 22, 0.2);
        }

        .contact-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(45, 80, 22, 0.3);
        }

        .info-item {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #eee;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-item h3 {
            color: #2d5016;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-item p {
            color: #666;
            margin: 0.3rem 0;
        }

        .faq-section {
            margin-top: 3rem;
        }

        .faq-section h2 {
            color: #2d5016;
            margin-bottom: 2rem;
            font-size: 1.8rem;
        }

        .faq-item {
            background: white;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #4a7c2c;
            transition: all 0.3s ease;
        }

        .faq-item:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .faq-item h4 {
            color: #2d5016;
            margin: 0 0 0.5rem 0;
            font-size: 1.1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .faq-item p {
            color: #666;
            margin: 0;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .contact-container {
                grid-template-columns: 1fr;
            }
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
                <li><a href="Student_Classes.php">Classes</a></li>
                <li><a href="Student_Contact.php" class="active">Contact</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>📞 Contact Us</h1>
            <p>Get in touch with your teachers or find answers to common questions</p>
        </div>

        <!-- Teacher Contact Section -->
        <div style="margin-bottom: 3rem;">
            <h2 style="color: #2d5016; margin-bottom: 2rem; font-size: 1.8rem;">👨‍🏫 Your Class Teachers</h2>
            
            <?php if (mysqli_num_rows($classes_result) > 0): ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 2rem;">
                    <?php while ($class = mysqli_fetch_assoc($classes_result)): ?>
                        <div style="background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 5px solid #4a7c2c;">
                            <h3 style="color: #2d5016; margin-bottom: 1rem; font-size: 1.3rem;">📖 <?php echo htmlspecialchars($class['class_name']); ?></h3>
                            
                            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px; margin-bottom: 1rem;">
                                <div style="margin-bottom: 1rem;">
                                    <strong style="color: #2d5016;">👤 Teacher Name:</strong><br>
                                    <span style="color: #333; font-size: 1.1rem;"><?php echo $class['teacher_name'] ? htmlspecialchars($class['teacher_name']) : 'Not assigned'; ?></span>
                                </div>
                                
                                <div style="margin-bottom: 1rem;">
                                    <strong style="color: #2d5016;">📧 Email:</strong><br>
                                    <?php if ($class['teacher_email']): ?>
                                        <span style="color: #333;"><?php echo htmlspecialchars($class['teacher_email']); ?></span>
                                    <?php else: ?>
                                        <span style="color: #999;">Not provided</span>
                                    <?php endif; ?>
                                </div>
                                
                                <div>
                                    <strong style="color: #2d5016;">📱 Phone:</strong><br>
                                    <?php if ($class['teacher_phone']): ?>
                                        <span style="color: #333;"><?php echo htmlspecialchars($class['teacher_phone']); ?></span>
                                    <?php else: ?>
                                        <span style="color: #999;">Not provided</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div style="font-size: 0.9rem; color: #666; margin-top: 1rem;">
                                <strong>Session:</strong> <?php echo htmlspecialchars($class['session']); ?> at <?php echo date('h:i A', strtotime($class['class_time'])); ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div style="background: #f8f9fa; padding: 2rem; border-radius: 10px; text-align: center; color: #666;">
                    <p>📭 You are not enrolled in any classes yet.</p>
                    <p><a href="Student_Classes.php" style="color: #4a7c2c;">View available classes</a></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- FAQ Section -->
        <div class="faq-section">
            <h2>❓ Frequently Asked Questions</h2>
            <?php foreach ($faqs as $faq): ?>
                <div class="faq-item">
                    <h4><?php echo $faq['question']; ?></h4>
                    <p><?php echo $faq['answer']; ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
