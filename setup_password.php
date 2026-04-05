<?php
$conn = mysqli_connect('localhost', 'root', '', 'coia_db');

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

echo "<h2>Setting up passwords for COIA...</h2>";

$teacher_password = password_hash('teacher123', PASSWORD_DEFAULT);
$student_password = password_hash('student123', PASSWORD_DEFAULT);

$update_teacher = "UPDATE teachers SET password = '$teacher_password', email = 'teacher@coia.com' WHERE teacher_id = 1";
if (mysqli_query($conn, $update_teacher)) {
    echo "<p style='color: green;'>✓ Teacher password updated successfully!</p>";
    echo "<p><strong>Teacher Login:</strong> teacher@coia.com / teacher123</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating teacher: " . mysqli_error($conn) . "</p>";
}

$update_student = "UPDATE students SET password = '$student_password', email = 'student@coia.com' WHERE student_id = 1";
if (mysqli_query($conn, $update_student)) {
    echo "<p style='color: green;'>✓ Student password updated successfully!</p>";
    echo "<p><strong>Student Login:</strong> student@coia.com / student123</p>";
} else {
    echo "<p style='color: red;'>✗ Error updating student: " . mysqli_error($conn) . "</p>";
}

mysqli_close($conn);

echo "<hr>";
echo "<h3>Setup Complete!</h3>";
echo "<p style='color: red; font-weight: bold;'>IMPORTANT: Delete this file (setup_passwords.php) now for security!</p>";
echo "<p><a href='Login.php'>Go to Login Page</a></p>";
?>

<style>
    body {
        font-family: Arial, sans-serif;
        max-width: 600px;
        margin: 50px auto;
        padding: 20px;
        background: #f4f4f4;
    }
    h2 {
        color: #2d5016;
    }
</style>