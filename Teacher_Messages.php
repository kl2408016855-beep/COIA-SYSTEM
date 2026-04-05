<?php
require_once 'config.php';

if (!isLoggedIn() || !isTeacher()) {
    redirect('Login.php');
}

$teacher_id = $_SESSION['user_id'];
$message = '';

// Ensure the table exists
$table_create = "CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message LONGTEXT NOT NULL,
    status ENUM('unread', 'read', 'replied') DEFAULT 'unread',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
@mysqli_query($conn, $table_create);

// Handle mark as read
if (isset($_GET['action']) && isset($_GET['id'])) {
    $message_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'read') {
        $update = "UPDATE contact_messages SET status = 'read' WHERE message_id = $message_id";
        if (@mysqli_query($conn, $update)) {
            $message = "Message marked as read.";
        }
    } elseif ($action == 'delete') {
        $delete = "DELETE FROM contact_messages WHERE message_id = $message_id";
        if (@mysqli_query($conn, $delete)) {
            $message = "Message deleted successfully.";
        }
    }
}

// Get statistics and messages
$total_messages = 0;
$unread_messages = 0;
$replied_messages = 0;
$messages_result = null;

$total_result = @mysqli_query($conn, "SELECT COUNT(*) as count FROM contact_messages");
if ($total_result) {
    $total_row = mysqli_fetch_assoc($total_result);
    $total_messages = $total_row['count'];
}

$unread_result = @mysqli_query($conn, "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'unread'");
if ($unread_result) {
    $unread_row = mysqli_fetch_assoc($unread_result);
    $unread_messages = $unread_row['count'];
}

$replied_result = @mysqli_query($conn, "SELECT COUNT(*) as count FROM contact_messages WHERE status = 'replied'");
if ($replied_result) {
    $replied_row = mysqli_fetch_assoc($replied_result);
    $replied_messages = $replied_row['count'];
}

$check_query = "SELECT m.*, s.full_name, s.email, s.parent_phone 
                FROM contact_messages m 
                LEFT JOIN students s ON m.student_id = s.student_id 
                ORDER BY m.created_at DESC";

$messages_result = @mysqli_query($conn, $check_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Messages - COIA</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .message-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            border-top: 4px solid #4a7c2c;
        }

        .stat-card h3 {
            color: #2d5016;
            margin: 0.5rem 0;
            font-size: 2rem;
        }

        .stat-card p {
            color: #666;
            margin: 0;
            font-size: 0.9rem;
        }

        .message-item {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
            border-left: 5px solid #4a7c2c;
            transition: all 0.3s ease;
        }

        .message-item:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .message-item.unread {
            background: #f8f9fa;
            border-left-color: #ff6b35;
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .message-header h3 {
            color: #2d5016;
            margin: 0;
            flex: 1;
        }

        .message-status {
            display: inline-block;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .status-unread {
            background: #ffcccc;
            color: #721c24;
        }

        .status-read {
            background: #d4edda;
            color: #155724;
        }

        .status-replied {
            background: #cfe2ff;
            color: #084298;
        }

        .message-meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .meta-item {
            font-size: 0.9rem;
        }

        .meta-item strong {
            color: #2d5016;
        }

        .message-content {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            margin: 1rem 0;
            line-height: 1.6;
            color: #333;
            border-left: 3px solid #4a7c2c;
        }

        .message-actions {
            display: flex;
            gap: 0.8rem;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }

        .btn-read {
            background: #4a7c2c;
            color: white;
        }

        .btn-read:hover {
            background: #2d5016;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        .no-messages {
            background: white;
            padding: 3rem;
            border-radius: 10px;
            text-align: center;
            color: #666;
        }

        .search-box {
            margin-bottom: 2rem;
        }

        .search-box input {
            width: 100%;
            max-width: 400px;
            padding: 0.8rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: #4a7c2c;
            box-shadow: 0 0 0 3px rgba(74, 124, 44, 0.1);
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
                <li><a href="Teacher_Dashboard.php">Dashboard</a></li>
                <li><a href="Teacher_Classes.php">Classes</a></li>
                <li><a href="Teacher_Materials.php">Materials</a></li>
                <li><a href="Teacher_Messages.php" class="active">Messages</a></li>
                <li><a href="Teacher_Payments.php">Payments</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>💬 Student Messages</h1>
            <p>View and manage messages from your students</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Statistics -->
        <?php if ($table_exists): ?>
        <div class="message-stats">
            <div class="stat-card">
                <p>Total Messages</p>
                <h3><?php echo $total_messages; ?></h3>
            </div>
            <div class="stat-card">
                <p>Unread Messages</p>
                <h3 style="color: #ff6b35;"><?php echo $unread_messages; ?></h3>
            </div>
            <div class="stat-card">
                <p>Replied Messages</p>
                <h3 style="color: #4a7c2c;"><?php echo $replied_messages; ?></h3>
            </div>
        </div>

        <!-- Messages List -->
        <?php if ($messages_result !== false && mysqli_num_rows($messages_result) > 0): ?>
            <div class="search-box">
                <input type="text" id="searchBox" placeholder="Search by student name or email..." onkeyup="searchMessages()">
            </div>

            <div id="messagesContainer">
                <?php while ($msg = mysqli_fetch_assoc($messages_result)): ?>
                    <div class="message-item <?php echo $msg['status'] == 'unread' ? 'unread' : ''; ?>" data-search="<?php echo strtolower($msg['full_name'] . ' ' . $msg['email']); ?>">
                        <div class="message-header">
                            <h3><?php echo htmlspecialchars($msg['subject']); ?></h3>
                            <span class="message-status status-<?php echo $msg['status']; ?>">
                                <?php echo ucfirst($msg['status']); ?>
                            </span>
                        </div>

                        <div class="message-meta">
                            <div class="meta-item">
                                <strong>👤 From:</strong> <?php echo htmlspecialchars($msg['full_name']); ?>
                            </div>
                            <div class="meta-item">
                                <strong>📧 Email:</strong> <?php echo htmlspecialchars($msg['email']); ?>
                            </div>
                            <div class="meta-item">
                                <strong>📱 Phone:</strong> <?php echo htmlspecialchars($msg['parent_phone']); ?>
                            </div>
                            <div class="meta-item">
                                <strong>⏰ Date:</strong> <?php echo date('d M Y H:i', strtotime($msg['created_at'])); ?>
                            </div>
                        </div>

                        <div class="message-content">
                            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                        </div>

                        <div class="message-actions">
                            <?php if ($msg['status'] == 'unread'): ?>
                                <a href="Teacher_Messages.php?action=read&id=<?php echo $msg['message_id']; ?>" class="action-btn btn-read">
                                    ✓ Mark as Read
                                </a>
                            <?php endif; ?>
                            <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="action-btn" style="background: #6c757d; color: white;">
                                ✉️ Reply via Email
                            </a>
                            <a href="Teacher_Messages.php?action=delete&id=<?php echo $msg['message_id']; ?>" class="action-btn btn-delete" onclick="return confirm('Are you sure?');">
                                🗑️ Delete
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-messages">
                <h3>📭 No Messages Yet</h3>
                <p>You don't have any student messages at this time.</p>
            </div>
        <?php endif; ?>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function searchMessages() {
            const searchBox = document.getElementById('searchBox');
            const filter = searchBox.value.toLowerCase();
            const messages = document.querySelectorAll('.message-item');

            messages.forEach(message => {
                const searchText = message.getAttribute('data-search');
                if (searchText.includes(filter)) {
                    message.style.display = '';
                } else {
                    message.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
