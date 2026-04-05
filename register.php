<?php
require_once 'config.php';

$success = '';
$error = '';
$selected_class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

// Get all available classes
$classes_query = "SELECT c.class_id, c.class_name, c.teacher_id, c.max_students, 
                  (SELECT COUNT(*) FROM students s WHERE s.class_id = c.class_id AND s.registration_status != 'rejected') as enrolled_count 
                  FROM classes c 
                  GROUP BY c.class_id 
                  HAVING enrolled_count < c.max_students OR c.max_students = 0
                  ORDER BY c.class_name";
$classes_result = mysqli_query($conn, $classes_query);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Verify reCAPTCHA first
    $recaptcha_response = $_POST['g-recaptcha-response'] ?? '';
    
    if (!verifyRecaptcha($recaptcha_response)) {
        $error = "CAPTCHA verification failed. Please try again.";
    } else {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $parent_name = sanitize($_POST['parent_name']);
        $parent_phone = sanitize($_POST['parent_phone']);
        $parent_email = sanitize($_POST['parent_email']);
        $age = intval($_POST['age']);
        $address = sanitize($_POST['address']);
        $class_id = intval($_POST['class_id']);
        
        // Check if passwords match
        if ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } else if (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long!";
        } else if ($class_id <= 0) {
            $error = "Please select a class!";
        } else {
            // Final capacity check before inserting
            $cap_check = mysqli_query($conn, "SELECT c.max_students, 
                                             (SELECT COUNT(*) FROM students s WHERE s.class_id = c.class_id AND s.registration_status != 'rejected') as current_enrolled 
                                             FROM classes c WHERE c.class_id = $class_id");
            $cap_data = mysqli_fetch_assoc($cap_check);
            
            if ($cap_data && $cap_data['max_students'] > 0 && $cap_data['current_enrolled'] >= $cap_data['max_students']) {
                $error = "Sorry, this class has just reached its maximum capacity. Please select another class.";
            } else {
        $password = password_hash($password, PASSWORD_DEFAULT);
        $check_email = mysqli_query($conn, "SELECT email FROM students WHERE email = '$email'");
        
        if (mysqli_num_rows($check_email) > 0) {
            $error = "Email already registered!";
        } else {
        $sql = "INSERT INTO students (full_name, email, password, parent_name, parent_phone, parent_email, age, address, class_id, registration_status) 
                VALUES ('$full_name', '$email', '$password', '$parent_name', '$parent_phone', '$parent_email', $age, '$address', $class_id, 'pending')";
        
            if (mysqli_query($conn, $sql)) {
                $success = "Registration successful! Your account is pending teacher approval.";
            } else {
                $error = "Registration failed: " . mysqli_error($conn);
            }
        }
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
    <title>Register - COIA</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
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
                <li><a href="Login.php" class="btn-login">Login</a></li>
            </ul>
        </div>
    </nav>

    <div class="form-container">
        <h2>Student Registration</h2>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="class_id">Select Class *</label>
                <select id="class_id" name="class_id" required <?php echo ($selected_class_id > 0) ? 'disabled' : ''; ?>>
                    <option value="">-- Choose a Class --</option>
                    <?php 
                    // Reset classes result pointer
                    mysqli_data_seek($classes_result, 0);
                    while ($class = mysqli_fetch_assoc($classes_result)): 
                    ?>
                        <option value="<?php echo $class['class_id']; ?>" <?php echo ($selected_class_id == $class['class_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class['class_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <?php if ($selected_class_id > 0): ?>
                    <input type="hidden" name="class_id" value="<?php echo $selected_class_id; ?>">
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="full_name">Student Full Name *</label>
                <input type="text" id="full_name" name="full_name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Student Email *</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Password *</label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password" required minlength="6">
                    <button type="button" class="toggle-password" onclick="togglePassword('password')">👁️</button>
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Confirm Password *</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">👁️</button>
                </div>
            </div>
            
            <div class="form-group">
                <label for="age">Age *</label>
                <input type="number" id="age" name="age" required min="5" max="18">
            </div>
            
            <div class="form-group">
                <label for="parent_name">Parent/Guardian Name *</label>
                <input type="text" id="parent_name" name="parent_name" required>
            </div>
            
            <div class="form-group">
                <label for="parent_phone">Parent Phone Number *</label>
                <input type="tel" id="parent_phone" name="parent_phone" required>
            </div>
            
            <div class="form-group">
                <label for="parent_email">Parent Email</label>
                <input type="email" id="parent_email" name="parent_email">
            </div>
            
            <div class="form-group">
                <label for="address">Address *</label>
                <textarea id="address" name="address" required></textarea>
            </div>
            
            <div class="form-group" style="margin: 1rem 0;">
                <div class="g-recaptcha" data-sitekey="<?php echo RECAPTCHA_SITE_KEY; ?>"></div>
            </div>
            
            <button type="submit" class="btn-submit">Register</button>
        </form>
        
        <p style="text-align: center; margin-top: 1rem;">
            Already have an account? <a href="Login.php" style="color: #2d5016;">Login here</a>
        </p>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>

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
</body>
</html>