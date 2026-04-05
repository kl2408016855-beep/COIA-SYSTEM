<?php
require_once 'config.php';

// Create tables needed for the system
echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<style>";
echo "body { font-family: Arial; margin: 20px; background: #f5f5f5; }";
echo ".success { background: #d4edda; padding: 15px; margin: 10px 0; border-radius: 5px; color: #155724; border-radius: 5px; }";
echo ".error { background: #f8d7da; padding: 15px; margin: 10px 0; border-radius: 5px; color: #721c24; }";
echo "h1 { color: #2d5016; }";
echo "a { color: #2d5016; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h1>🔧 Initialize Database Tables</h1>";

$tables_created = 0;
$tables_error = 0;

// 1. Contact Messages Table
echo "<h3>Creating contact_messages table...</h3>";
$sql1 = "CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message LONGTEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql1)) {
    echo "<div class='success'>✅ contact_messages table ready</div>";
    $tables_created++;
} else {
    echo "<div class='error'>❌ Error: " . mysqli_error($conn) . "</div>";
    $tables_error++;
}

// 2. Materials Table
echo "<h3>Creating materials table...</h3>";
$sql2 = "CREATE TABLE IF NOT EXISTS materials (
    material_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT,
    file_name VARCHAR(255),
    file_path VARCHAR(255),
    uploaded_by INT,
    class_id INT,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql2)) {
    echo "<div class='success'>✅ materials table ready</div>";
    $tables_created++;
} else {
    echo "<div class='error'>❌ Error: " . mysqli_error($conn) . "</div>";
    $tables_error++;
}

echo "<h2>Setup Complete!</h2>";
echo "<div class='success'>";
echo "<strong>✅ $tables_created tables created/verified</strong><br>";
echo "You can now use:<br>";
echo "- <a href='Teacher_Messages.php'>👨‍🏫 Teacher Messages</a><br>";
echo "- <a href='Student_Contact.php'>📧 Student Contact Form</a><br>";
echo "- <a href='Student_Classes.php'>📚 Student Classes & Materials</a>";
echo "</div>";

echo "</body>";
echo "</html>";
?>
