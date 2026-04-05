<?php
require_once 'config.php';

$error = '';
$success = '';

// If already logged in as admin, redirect to dashboard
if (isLoggedIn() && isAdmin()) {
    redirect('admin_dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    // Admin credentials - Change these to your desired credentials
    $admin_username = 'admin';
    $admin_password = 'coia123'; // Change this password!
    
    if ($username === $admin_username && $password === $admin_password) {
        $_SESSION['user_id'] = 1;
        $_SESSION['user_name'] = 'Administrator';
        $_SESSION['user_type'] = 'admin';
        redirect('admin_dashboard.php');
    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - COIA</title>
    <link rel="stylesheet" href="style.css">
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
                <li><a href="Login.php" class="btn-login">Student/Teacher Login</a></li>
            </ul>
        </div>
    </nav>

    <div class="form-container">
        <h2>Admin Login</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password">Password *</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required>
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">👁️</button>
                </div>
            </div>
            
            <button type="submit" class="btn-submit">Login</button>
        </form>
        
        <p style="text-align: center; margin-top: 1rem;">
            <a href="Login.php">Student/Teacher Login</a>
        </p>
        <p style="text-align: center; margin-top: 0.5rem;">
            <a href="forgot_password.php" style="color: #666; font-size: 0.9rem;">Forgot password?</a>
        </p>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>
