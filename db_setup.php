<?php
require_once 'config.php';

echo "<h1>Database Setup</h1>";
echo "<p>Creating required tables...</p>";

// Drop and recreate for fresh setup
$tables = array();

// Contact Messages Table
$tables[] = "CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message LONGTEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// Materials Table
$tables[] = "CREATE TABLE IF NOT EXISTS materials (
    material_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT,
    file_name VARCHAR(255),
    file_path VARCHAR(255),
    uploaded_by INT,
    class_id INT,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$success_count = 0;
$error_count = 0;

foreach ($tables as $table_sql) {
    if (mysqli_query($conn, $table_sql)) {
        echo "✅ Table created successfully<br>";
        $success_count++;
    } else {
        echo "⚠️ Table already exists or error: " . mysqli_error($conn) . "<br>";
        $error_count++;
    }
}

echo "<hr>";
echo "<h2>Results:</h2>";
echo "<p>✅ Successfully created: $success_count tables<br>";
echo "ℹ️ Warnings/Existing: $error_count<br>";
echo "<p><strong>Database setup complete!</strong></p>";
echo "<p><a href='Teacher_Messages.php'>Go to Teacher Messages</a></p>";
?>
