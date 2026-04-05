<?php
require_once 'config.php';

// Create contact_messages table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message LONGTEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE
)";

if (mysqli_query($conn, $create_table)) {
    echo "✅ Database table created successfully!<br>";
    echo "Contact messages table is now ready to use.";
} else {
    echo "❌ Error creating table: " . mysqli_error($conn);
}

// Also create a materials table if missing
$materials_table = "CREATE TABLE IF NOT EXISTS materials (
    material_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT,
    file_name VARCHAR(255),
    file_path VARCHAR(255),
    uploaded_by INT,
    class_id INT,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE
)";

if (mysqli_query($conn, $materials_table)) {
    echo "<br>✅ Materials table verified!<br>";
} else {
    echo "<br>ℹ️ Materials table info: " . mysqli_error($conn);
}
?>
