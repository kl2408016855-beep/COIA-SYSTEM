<?php
require_once 'config.php';

if (!isLoggedIn() || !isTeacher()) {
    redirect('Login.php');
}

$teacher_id = $_SESSION['user_id'];
$payment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// Handle form submission for update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_payment'])) {
    $payment_id_post = intval($_POST['payment_id']);
    $payment_month = sanitize($_POST['payment_month']);
    $payment_year = intval($_POST['payment_year']);
    $amount = floatval($_POST['amount']);
    $notes = sanitize($_POST['notes']);

    // Security check: ensure teacher is allowed to edit this payment
    $check_query = "SELECT p.payment_id FROM payments p JOIN classes c ON p.class_id = c.class_id WHERE p.payment_id = $payment_id_post AND c.teacher_id = $teacher_id";
    $check_result = mysqli_query($conn, $check_query);

    if (mysqli_num_rows($check_result) > 0) {
        $file_update = "";
        
        // Handle file upload
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == 0) {
            $upload_dir = 'uploads/payments/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = $_FILES['payment_proof']['name'];
            $file_tmp = $_FILES['payment_proof']['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = array('jpg', 'jpeg', 'png', 'pdf');
            
            if (in_array($file_ext, $allowed_ext)) {
                $new_file_name = 'payment_' . $payment_id_post . '_updated_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $new_file_name;
                
                if (move_uploaded_file($file_tmp, $file_path)) {
                    $file_update = ", payment_proof = '$file_path'";
                } else {
                    $error = "Failed to upload file.";
                }
            } else {
                $error = "Invalid file type! Allowed: JPG, JPEG, PNG, PDF";
            }
        }

        if (empty($error)) {
            $update = "UPDATE payments SET payment_month='$payment_month', payment_year=$payment_year, amount=$amount, notes='$notes' $file_update WHERE payment_id = $payment_id_post";
            if(mysqli_query($conn, $update)) {
                $message = "Payment details updated successfully! Redirecting...";
                echo '<meta http-equiv="refresh" content="2;url=Teacher_Payments.php">';
            } else {
                $error = "Failed to update payment details: " . mysqli_error($conn);
            }
        }
    } else {
        $error = "You do not have permission to edit this payment.";
    }
}

// Fetch payment details for the form
if ($payment_id > 0) {
    $payment_query = "SELECT p.*, s.full_name, c.class_name 
                      FROM payments p 
                      JOIN students s ON p.student_id = s.student_id
                      JOIN classes c ON p.class_id = c.class_id
                      WHERE p.payment_id = $payment_id AND c.teacher_id = $teacher_id";
    $payment_result = mysqli_query($conn, $payment_query);

    if (mysqli_num_rows($payment_result) > 0) {
        $payment = mysqli_fetch_assoc($payment_result);
    } else {
        // Redirect if payment not found or doesn't belong to teacher
        redirect('Teacher_Payments.php');
    }
} else {
    redirect('Teacher_Payments.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Payment - COIA</title>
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
                <li><a href="Teacher_Payments.php" class="active">Verify Payments</a></li>
                <li><a href="Teacher_Materials.php">Upload Materials</a></li>
                <li><a href="logout.php" class="btn-login">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Edit Payment Details</h1>
            <p>Update payment information for <strong><?php echo htmlspecialchars($payment['full_name']); ?></strong></p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="edit_payment.php?id=<?php echo $payment_id; ?>" enctype="multipart/form-data">
                <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                
                <div class="form-group">
                    <label>Student</label>
                    <input type="text" value="<?php echo htmlspecialchars($payment['full_name']); ?>" disabled style="background: #f0f0f0;">
                </div>

                <div class="form-group">
                    <label>Class</label>
                    <input type="text" value="<?php echo htmlspecialchars($payment['class_name']); ?>" disabled style="background: #f0f0f0;">
                </div>

                <div class="form-group">
                    <label for="payment_month">Payment Month *</label>
                    <select id="payment_month" name="payment_month" required>
                        <?php 
                        $months = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
                        foreach ($months as $month) {
                            $selected = ($payment['payment_month'] == $month) ? 'selected' : '';
                            echo "<option value='$month' $selected>$month</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="payment_year">Payment Year *</label>
                    <select id="payment_year" name="payment_year" required>
                        <?php 
                        for ($i = date('Y') - 1; $i <= date('Y') + 2; $i++) {
                            $selected = ($payment['payment_year'] == $i) ? 'selected' : '';
                            echo "<option value='$i' $selected>$i</option>";
                        }
                        ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="payment_proof">Update Proof (Optional)</label>
                    <?php if (!empty($payment['payment_proof'])): ?>
                        <p style="margin-bottom: 5px; font-size: 0.9rem;">Current file: <a href="<?php echo htmlspecialchars($payment['payment_proof']); ?>" target="_blank" style="color: #4a7c2c;">View</a></p>
                    <?php endif; ?>
                    <input type="file" id="payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf">
                    <small>Upload new file to replace the current one. Allowed: JPG, PNG, PDF</small>
                </div>

                <div class="form-group">
                    <label for="amount">Amount (RM) *</label>
                    <input type="number" id="amount" name="amount" step="0.01" required value="<?php echo htmlspecialchars($payment['amount']); ?>">
                </div>

                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes"><?php echo htmlspecialchars($payment['notes']); ?></textarea>
                    <small>Notes for student/parent, e.g., reason for rejection.</small>
                </div>
                
                <button type="submit" name="update_payment" class="btn-submit">Update Payment</button>
                <a href="Teacher_Payments.php" class="btn-action" style="background: #6c757d; color: white; text-decoration: none;">Cancel</a>
            </form>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>
</body>
</html>