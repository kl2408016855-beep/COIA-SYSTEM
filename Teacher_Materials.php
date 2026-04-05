<?php
require_once 'config.php';

if (!isLoggedIn() || !isTeacher()) {
    redirect('Login.php');
}

$teacher_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Create uploads directory if it doesn't exist
$upload_dir = 'uploads/materials/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle material upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload'])) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $class_id = intval($_POST['class_id']);
    
    // Handle file upload
    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] == 0) {
        $file_name = $_FILES['material_file']['name'];
        $file_tmp = $_FILES['material_file']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = array('pdf', 'doc', 'docx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png');
        
        if (in_array($file_ext, $allowed_ext)) {
            $new_file_name = uniqid() . '_' . $file_name;
            $file_path = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $file_path)) {
                $insert = "INSERT INTO materials (title, description, file_name, file_path, uploaded_by, class_id) 
                          VALUES ('$title', '$description', '$new_file_name', '$file_path', $teacher_id, $class_id)";
                
                if (mysqli_query($conn, $insert)) {
                    $message = "Material uploaded successfully!";
                } else {
                    $error = "Database error: " . mysqli_error($conn);
                }
            } else {
                $error = "Failed to upload file!";
            }
        } else {
            $error = "Invalid file type! Allowed: PDF, DOC, DOCX, PPT, PPTX, JPG, PNG";
        }
    } else {
        $error = "Please select a file to upload!";
    }
}

// Handle material deletion
if (isset($_GET['delete'])) {
    $material_id = intval($_GET['delete']);
    
    $get_file = mysqli_query($conn, "SELECT file_path FROM materials WHERE material_id = $material_id AND uploaded_by = $teacher_id");
    if ($file_data = mysqli_fetch_assoc($get_file)) {
        if (file_exists($file_data['file_path'])) {
            unlink($file_data['file_path']);
        }
        
        $delete = "DELETE FROM materials WHERE material_id = $material_id AND uploaded_by = $teacher_id";
        if (mysqli_query($conn, $delete)) {
            $message = "Material deleted successfully!";
        }
    }
}

// Get teacher's classes
$classes_query = "SELECT * FROM classes WHERE teacher_id = $teacher_id ORDER BY class_name";
$classes_result = mysqli_query($conn, $classes_query);

// Get uploaded materials
$materials_query = "SELECT m.*, c.class_name 
                    FROM materials m 
                    LEFT JOIN classes c ON m.class_id = c.class_id 
                    WHERE m.uploaded_by = $teacher_id 
                    ORDER BY m.upload_date DESC";
$materials_result = mysqli_query($conn, $materials_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Materials - COIA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <h2>COIA</h2>
                <p>Teacher Dashboard</p>
            </div>
            <ul class="nav-menu">
                <li><a href="Teacher_Dashboard.php">Manage Students</a></li>
                <li><a href="Teacher_Classes.php">Edit Class</a></li>
                <li><a href="Teacher_Payments.php">Verify Payments</a></li>
                <li><a href="Teacher_Materials.php" class="active">Upload Materials</a></li>
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Upload Learning Materials</h1>
            <p>Share resources with your students</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Upload Form -->
        <div class="form-container">
            <h2>Upload New Material</h2>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="title">Material Title *</label>
                    <input type="text" id="title" name="title" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="class_id">Select Class *</label>
                    <select id="class_id" name="class_id" required>
                        <option value="">-- Select Class --</option>
                        <?php 
                        mysqli_data_seek($classes_result, 0);
                        while ($class = mysqli_fetch_assoc($classes_result)): 
                        ?>
                            <option value="<?php echo $class['class_id']; ?>">
                                <?php echo htmlspecialchars($class['class_name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="material_file">Upload File * (PDF, DOC, DOCX, PPT, PPTX, JPG, PNG - Max 10MB)</label>
                    <input type="file" id="material_file" name="material_file" required>
                </div>
                
                <button type="submit" name="upload" class="btn-submit">Upload Material</button>
            </form>
        </div>

        <!-- Uploaded Materials -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>Uploaded Materials</h3>
            <?php if (mysqli_num_rows($materials_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Description</th>
                            <th>Class</th>
                            <th>File Name</th>
                            <th>Upload Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($material = mysqli_fetch_assoc($materials_result)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($material['title']); ?></td>
                                <td><?php echo htmlspecialchars($material['description']); ?></td>
                                <td><?php echo htmlspecialchars($material['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($material['file_name']); ?></td>
                                <td><?php echo date('d M Y', strtotime($material['upload_date'])); ?></td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($material['file_path']); ?>" 
                                       class="btn-action btn-view" target="_blank">View</a>
                                    <a href="?delete=<?php echo $material['material_id']; ?>" 
                                       class="btn-action" style="background: #dc3545; color: white;" 
                                       onclick="return confirm('Delete this material?')">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No materials uploaded yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>