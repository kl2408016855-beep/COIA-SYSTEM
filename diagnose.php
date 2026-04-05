<?php
require_once 'config.php';

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<style>";
echo "body { font-family: Arial; margin: 20px; background: #f5f5f5; }";
echo ".success { background: #d4edda; padding: 15px; margin: 10px 0; border-radius: 5px; color: #155724; }";
echo ".error { background: #f8d7da; padding: 15px; margin: 10px 0; border-radius: 5px; color: #721c24; }";
echo ".info { background: #d1ecf1; padding: 15px; margin: 10px 0; border-radius: 5px; color: #0c5460; }";
echo "h1 { color: #333; }";
echo "h2 { color: #666; margin-top: 20px; }";
echo "code { background: #eee; padding: 2px 5px; border-radius: 3px; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h1>🔧 COIA System Diagnostic</h1>";

// 1. Check Database Connection
echo "<h2>1. Database Connection</h2>";
if ($conn) {
    echo "<div class='success'>✅ Database connection successful</div>";
} else {
    echo "<div class='error'>❌ Database connection failed: " . mysqli_connect_error() . "</div>";
    exit;
}

// 2. Check if students table exists
echo "<h2>2. Checking Students Table</h2>";
$students_check = mysqli_query($conn, "SHOW TABLES LIKE 'students'");
if (mysqli_num_rows($students_check) > 0) {
    echo "<div class='success'>✅ Students table exists</div>";
    
    // Get students table structure
    $columns_result = mysqli_query($conn, "DESCRIBE students");
    echo "<div class='info'><strong>Students table columns:</strong><br>";
    while ($column = mysqli_fetch_assoc($columns_result)) {
        echo "- " . $column['Field'] . " (" . $column['Type'] . ")<br>";
    }
    echo "</div>";
} else {
    echo "<div class='error'>❌ Students table does NOT exist</div>";
}

// 3. Create contact_messages table
echo "<h2>3. Creating Contact Messages Table</h2>";
$sql = "CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message LONGTEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $sql)) {
    echo "<div class='success'>✅ Contact messages table created successfully</div>";
} else {
    echo "<div class='error'>❌ Error creating table: " . mysqli_error($conn) . "</div>";
}

// 4. Verify table was created
echo "<h2>4. Verifying Table Creation</h2>";
$verify = mysqli_query($conn, "SHOW TABLES LIKE 'contact_messages'");
if (mysqli_num_rows($verify) > 0) {
    echo "<div class='success'>✅ Contact messages table verified</div>";
} else {
    echo "<div class='error'>❌ Contact messages table not found</div>";
}

// 5. Test a query
echo "<h2>5. Testing Database Query</h2>";
$test_query = mysqli_query($conn, "SELECT COUNT(*) as count FROM contact_messages");
if ($test_query) {
    $result = mysqli_fetch_assoc($test_query);
    echo "<div class='success'>✅ Query successful. Messages in database: " . $result['count'] . "</div>";
} else {
    echo "<div class='error'>❌ Query failed: " . mysqli_error($conn) . "</div>";
}

// 6. Create materials table
echo "<h2>6. Creating Materials Table</h2>";
$materials_sql = "CREATE TABLE IF NOT EXISTS materials (
    material_id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description LONGTEXT,
    file_name VARCHAR(255),
    file_path VARCHAR(255),
    uploaded_by INT,
    class_id INT,
    upload_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (mysqli_query($conn, $materials_sql)) {
    echo "<div class='success'>✅ Materials table created successfully</div>";
} else {
    echo "<div class='error'>❌ Error creating materials table: " . mysqli_error($conn) . "</div>";
}

echo "<h2>7. Summary</h2>";
echo "<div class='info'>";
echo "<strong>Setup Complete!</strong><br>";
echo "You can now:<br>";
echo "- Visit <a href='Teacher_Messages.php'>Teacher Messages</a><br>";
echo "- Visit <a href='Student_Contact.php'>Student Contact</a><br>";
echo "- Visit <a href='Student_Classes.php'>Student Classes</a>";
echo "</div>";

echo "</body>";
echo "</html>";
?>
