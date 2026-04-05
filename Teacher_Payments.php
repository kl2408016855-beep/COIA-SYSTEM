<?php
require_once 'config.php';

if (!isLoggedIn() || !isTeacher()) {
    redirect('Login.php');
}

$teacher_id = $_SESSION['user_id'];
$message = '';

// Handle payment verification
if (isset($_GET['action']) && isset($_GET['id'])) {
    $payment_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'verify') {
        $update = "UPDATE payments SET payment_status = 'verified', verification_date = NOW(), verified_by = $teacher_id WHERE payment_id = $payment_id";
        if (mysqli_query($conn, $update)) {
            $message = "Payment verified successfully!";
        }
    } elseif ($action == 'reject') {
        $notes = isset($_POST['notes']) ? sanitize($_POST['notes']) : 'Payment rejected';
        $update = "UPDATE payments SET payment_status = 'rejected', verification_date = NOW(), verified_by = $teacher_id, notes = '$notes' WHERE payment_id = $payment_id";
        if (mysqli_query($conn, $update)) {
            $message = "Payment rejected.";
        }
    }
}

// Filter by status
$status_filter = '';
if (isset($_GET['status']) && $_GET['status'] != '') {
    $status = sanitize($_GET['status']);
    $status_filter = "AND p.payment_status = '$status'";
}

// Get all payments
$payments_query = "SELECT p.*, s.full_name, s.parent_name, s.parent_phone, c.class_name, 
                   t.name as verified_by_name
                   FROM payments p 
                   JOIN students s ON p.student_id = s.student_id 
                   JOIN classes c ON p.class_id = c.class_id 
                   LEFT JOIN teachers t ON p.verified_by = t.teacher_id
                   WHERE c.teacher_id = $teacher_id $status_filter
                   ORDER BY p.upload_date DESC";
$payments_result = mysqli_query($conn, $payments_query);

// Get statistics
$total_payments = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments p JOIN classes c ON p.class_id = c.class_id WHERE c.teacher_id = $teacher_id"));
$pending_payments = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments p JOIN classes c ON p.class_id = c.class_id WHERE c.teacher_id = $teacher_id AND p.payment_status = 'pending'"));
$verified_payments = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments p JOIN classes c ON p.class_id = c.class_id WHERE c.teacher_id = $teacher_id AND p.payment_status = 'verified'"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Payments - COIA</title>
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
                <li><a href="logout.php" class="btn-login" onclick="return confirm('Are you sure you want to logout from this system?')">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Payment Verification</h1>
            <p>Review and verify student payments</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="dashboard-grid">
            <div class="dashboard-card">
                <h3>Total Payments</h3>
                <p style="font-size: 2.5rem; color: #2d5016; font-weight: bold;"><?php echo $total_payments; ?></p>
            </div>
            <div class="dashboard-card">
                <h3>Pending Verification</h3>
                <p style="font-size: 2.5rem; color: #ff6b35; font-weight: bold;"><?php echo $pending_payments; ?></p>
            </div>
            <div class="dashboard-card">
                <h3>Verified Payments</h3>
                <p style="font-size: 2.5rem; color: #4a7c2c; font-weight: bold;"><?php echo $verified_payments; ?></p>
            </div>
        </div>

        <!-- Filter -->
        <div class="table-container" style="margin-top: 2rem;">
            <form method="GET" action="" style="margin-bottom: 1rem;">
                <div class="form-group" style="display: inline-block; width: auto; margin-right: 1rem;">
                    <select name="status" style="padding: 0.5rem;">
                        <option value="">All Statuses</option>
                        <option value="pending" <?php echo (isset($_GET['status']) && $_GET['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="verified" <?php echo (isset($_GET['status']) && $_GET['status'] == 'verified') ? 'selected' : ''; ?>>Verified</option>
                        <option value="rejected" <?php echo (isset($_GET['status']) && $_GET['status'] == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                <button type="submit" class="btn-action btn-view">Filter</button>
                <a href="Teacher_Payments.php" class="btn-action" style="background: #6c757d; color: white; text-decoration: none;">Clear</a>
            </form>

            <h3>Payment Records</h3>
            <?php if (mysqli_num_rows($payments_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Student Name</th>
                            <th>Parent</th>
                            <th>Class</th>
                            <th>Month/Year</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Upload Date</th>
                            <th>Payment Proof</th>
                            <th>Notes</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($payment = mysqli_fetch_assoc($payments_result)): ?>
                            <tr>
                                <td>#<?php echo $payment['payment_id']; ?></td>
                                <td><?php echo htmlspecialchars($payment['full_name']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($payment['parent_name']); ?><br>
                                    <small><?php echo htmlspecialchars($payment['parent_phone']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($payment['class_name']); ?></td>
                                <td><?php echo $payment['payment_month'] . ' ' . $payment['payment_year']; ?></td>
                                <td style="font-weight: bold;">RM <?php echo number_format($payment['amount'], 2); ?></td>
                                <td>
                                    <span style="padding: 0.3rem 0.8rem; border-radius: 3px; font-weight: bold; color: white; background: <?php 
                                        echo $payment['payment_status'] == 'verified' ? '#4a7c2c' : 
                                            ($payment['payment_status'] == 'pending' ? '#ff6b35' : '#dc3545'); 
                                    ?>">
                                        <?php echo ucfirst($payment['payment_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y, h:i A', strtotime($payment['upload_date'])); ?></td>
                                <td>
                                    <?php if ($payment['payment_proof']): ?>
                                        <a href="<?php echo htmlspecialchars($payment['payment_proof']); ?>" 
                                           class="btn-action btn-view" target="_blank">View Proof</a>
                                    <?php else: ?>
                                        No proof
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($payment['notes'] ?? '-'); ?></td>
                                <td>
                                    <a href="edit_payment.php?id=<?php echo $payment['payment_id']; ?>" class="btn-action" style="background: #17a2b8; color: white; display: inline-block; margin-bottom: 5px;">Edit</a>
                                    <?php if ($payment['payment_status'] == 'pending'): ?>
                                        <a href="?action=verify&id=<?php echo $payment['payment_id']; ?>" 
                                           class="btn-action" style="background: #4a7c2c; color: white;" 
                                           onclick="return confirm('Verify this payment?')">Verify</a>
                                        <a href="javascript:void(0);" onclick="rejectPayment(<?php echo $payment['payment_id']; ?>)"
                                           class="btn-action" style="background: #dc3545; color: white;" 
                                            >Reject</a>
                                    <?php else: ?>
                                        <small><?php echo ucfirst($payment['payment_status']); ?> by:<br><?php echo htmlspecialchars($payment['verified_by_name']); ?></small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No payment records found.</p>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>

    <script>
    function rejectPayment(paymentId) {
        const notes = prompt("Please enter the reason for rejection (this will be visible to the student):", "Invalid payment proof");
        if (notes !== null && notes.trim() !== '') {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = `Teacher_Payments.php?action=reject&id=${paymentId}`;
            
            const notesInput = document.createElement('input');
            notesInput.type = 'hidden';
            notesInput.name = 'notes';
            notesInput.value = notes;
            form.appendChild(notesInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>
</body>
</html>