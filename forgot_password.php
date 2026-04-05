<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify reCAPTCHA first to prevent automated abuse
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
    
    if (!verifyRecaptcha($recaptcha_response)) {
        $error = "CAPTCHA verification failed. Please try again.";
    } else {
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($email) || empty($password)) {
            $error = "All fields are required!";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long!";
        } else {
            // Automatically find the user in any of the three tables
            $target_table = '';
            $tables = ['students', 'teachers', 'admin'];
            
            foreach ($tables as $t) {
                $check_sql = "SELECT email FROM $t WHERE email = '$email' LIMIT 1";
                $result = mysqli_query($conn, $check_sql);
                if ($result && mysqli_num_rows($result) > 0) {
                    $target_table = $t;
                    break;
                }
            }

            if (!empty($target_table)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_sql = "UPDATE $target_table SET password = '$hashed_password' WHERE email = '$email'";
                
                if (mysqli_query($conn, $update_sql)) {
                    $login_link = ($target_table === 'admin') ? 'admin_login.php' : 'Login.php';
                    $success = "Your password has been reset successfully! You can now <a href='$login_link' style='color: #2d5016; font-weight: bold;'>Login here</a>.";
                } else {
                    $error = "An error occurred while updating the password. Please try again.";
                }
            } else {
                $error = "No account found with that email address for the selected user type.";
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
    <title>Reset Password - COIA</title>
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
                <li><a href="Login.php" class="btn-login">Login</a></li>
            </ul>
        </div>
    </nav>

    <div class="form-container">
        <h2>Reset Your Password</h2>
        <p style="text-align: center; color: #666; margin-bottom: 2rem;">Please enter your email and choose a new password.</p>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="email">Registered Email *</label>
                <input type="email" id="email" name="email" required placeholder="Enter your registered email">
            </div>
            
            <div class="form-group">
                <label for="password">New Password *</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required minlength="6" placeholder="At least 6 characters">
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">👁️</button>
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm New Password *</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">👁️</button>
                </div>
            </div>
            
            <div class="form-group" style="margin: 1rem 0;">
                <div class="g-recaptcha" data-sitekey="<?php echo RECAPTCHA_SITE_KEY; ?>"></div>
            </div>
            
            <button type="submit" class="btn-submit">Reset Password</button>
        </form>
        
        <p style="text-align: center; margin-top: 1.5rem;">
            Remember your password? <a href="Login.php" style="color: #2d5016;">Login here</a>
        </p>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>