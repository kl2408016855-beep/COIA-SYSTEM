<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify reCAPTCHA first
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
    
    if (!verifyRecaptcha($recaptcha_response)) {
        $error = "CAPTCHA verification failed. Please try again.";
    } else {
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $user_type = $_POST['user_type'];
    
    if ($user_type == 'teacher') {
        $sql = "SELECT * FROM teachers WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if ($result && mysqli_num_rows($result) == 1) {
            $teacher = mysqli_fetch_assoc($result);
            
            // Check if teacher is pending approval
            if ($teacher['registration_status'] == 'pending') {
                $error = "Your account is pending admin approval. Please wait for approval notification.";
            } elseif ($teacher['registration_status'] == 'rejected') {
                $error = "Your registration has been rejected. Please contact the administrator.";
            } elseif (password_verify($password, $teacher['password'])) {
                $_SESSION['user_id'] = $teacher['teacher_id'];
                $_SESSION['user_name'] = $teacher['name'];
                $_SESSION['user_type'] = 'teacher';
                redirect('Teacher_Dashboard.php');
            } else {
                if ($password === $teacher['password']) {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    mysqli_query($conn, "UPDATE teachers SET password = '$hashed' WHERE teacher_id = {$teacher['teacher_id']}");
                    
                    $_SESSION['user_id'] = $teacher['teacher_id'];
                    $_SESSION['user_name'] = $teacher['name'];
                    $_SESSION['user_type'] = 'teacher';
                    redirect('Teacher_Dashboard.php');
                } else {
                    $error = "Invalid password!";
                }
            }
        } else {
            $error = "Teacher account not found!";
        }
    } else {
        $sql = "SELECT * FROM students WHERE email = '$email'";
        $result = mysqli_query($conn, $sql);
        
        if ($result && mysqli_num_rows($result) == 1) {
            $student = mysqli_fetch_assoc($result);
            
            if ($student['registration_status'] == 'pending') {
                $error = "Your account is pending approval. Please wait for teacher's approval.";
            } elseif ($student['registration_status'] == 'rejected') {
                $error = "Your account has been rejected. Please contact the teacher.";
            } elseif (password_verify($password, $student['password'])) {
                $_SESSION['user_id'] = $student['student_id'];
                $_SESSION['user_name'] = $student['full_name'];
                $_SESSION['user_type'] = 'student';
                redirect('Student_Dashboard.php');
            } else {
                if ($password === $student['password']) {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    mysqli_query($conn, "UPDATE students SET password = '$hashed' WHERE student_id = {$student['student_id']}");
                    
                    $_SESSION['user_id'] = $student['student_id'];
                    $_SESSION['user_name'] = $student['full_name'];
                    $_SESSION['user_type'] = 'student';
                    redirect('Student_Dashboard.php');
                } else {
                    $error = "Invalid password!";
                }
            }
        } else {
            $error = "Student account not found!";
        }
    }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - COIA</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <script>
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = event.currentTarget;
            
            if (field.type === 'password') {
                field.type = 'text';
                button.classList.add('active');
            } else {
                field.type = 'password';
                button.classList.remove('active');
            }
        }
    </script>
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
                <li><a href="Class_Info.php">Class Info</a></li>
                <li><a href="About_Us.html">About Us</a></li>
                <li><a href="Contact.html">Contact</a></li>
                <li><a href="Teacher_Register.php">Teacher Register</a></li>
                <li><a href="Login.php" class="btn-login active">Login</a></li>
            </ul>
        </div>
    </nav>

    <div class="form-container">
        <h2>Login to COIA</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="user_type">Login As *</label>
                <select id="user_type" name="user_type" required>
                    <option value="student">Student</option>
                    <option value="teacher">Teacher</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password *</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required>
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">👁️</button>
                </div>
            </div>
            
            <div class="form-group" style="margin: 1rem 0;">
                <div class="g-recaptcha" data-sitekey="<?php echo RECAPTCHA_SITE_KEY; ?>"></div>
            </div>
            
            <button type="submit" class="btn-submit">Login</button>
        </form>
        
        <p style="text-align: center; margin-top: 1rem;">
            Don't have an account? <a href="Class_Info.php" style="color: #2d5016;">Register here</a>
        </p>
        <p style="text-align: center; margin-top: 0.5rem;">
            <a href="forgot_password.php" style="color: #666; font-size: 0.9rem;">Forgot password?</a>
        </p>
        
        <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin-top: 1.5rem;">
            <h4 style="color: #2d5016; margin-bottom: 0.5rem;">Demo Accounts:</h4>
            <p style="margin: 0.25rem 0;"><strong>Teacher:</strong> teacher@coia.com / teacher123</p>
            <p style="margin: 0.25rem 0;"><strong>Student:</strong> student@coia.com / student123</p>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>