<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('Login.php');
}

$student_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Create uploads directory if it doesn't exist
$upload_dir = 'uploads/payments/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle payment proof upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_payment'])) {
    $class_id = intval($_POST['class_id']);
    $payment_month = sanitize($_POST['payment_month']);
    $payment_year = intval($_POST['payment_year']);
    $amount = floatval($_POST['amount']);
    
    // Check if payment already exists for this month/year/class
    $check_payment = mysqli_query($conn, "SELECT * FROM payments WHERE student_id = $student_id AND class_id = $class_id AND payment_month = '$payment_month' AND payment_year = $payment_year");
    
    if (mysqli_num_rows($check_payment) > 0) {
        $error = "Payment for this class and month already submitted!";
    } else {
        // Handle file upload
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] == 0) {
            $file_name = $_FILES['payment_proof']['name'];
            $file_tmp = $_FILES['payment_proof']['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_ext = array('jpg', 'jpeg', 'png', 'pdf');
            
            if (in_array($file_ext, $allowed_ext)) {
                $new_file_name = 'payment_' . $student_id . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $new_file_name;
                
                if (move_uploaded_file($file_tmp, $file_path)) {
                    $insert = "INSERT INTO payments (student_id, class_id, amount, payment_month, payment_year, payment_proof, payment_status) 
                              VALUES ($student_id, $class_id, $amount, '$payment_month', $payment_year, '$file_path', 'pending')";
                    
                    if (mysqli_query($conn, $insert)) {
                        $message = "Payment proof uploaded successfully! Waiting for verification.";
                    } else {
                        $error = "Database error: " . mysqli_error($conn);
                    }
                } else {
                    $error = "Failed to upload file!";
                }
            } else {
                $error = "Invalid file type! Allowed: JPG, JPEG, PNG, PDF";
            }
        } else {
            $error = "Please select a payment proof file!";
        }
    }
}

// Get enrolled classes
$classes_query = "SELECT c.* FROM class_enrollments ce 
                  JOIN classes c ON ce.class_id = c.class_id 
                  WHERE ce.student_id = $student_id";
$classes_result = mysqli_query($conn, $classes_query);

// Get all payment history
$payments_query = "SELECT p.*, c.class_name, c.price,
                   t.name as verified_by_name
                   FROM payments p 
                   JOIN classes c ON p.class_id = c.class_id 
                   LEFT JOIN teachers t ON p.verified_by = t.teacher_id
                   WHERE p.student_id = $student_id 
                   ORDER BY p.upload_date DESC";
$payments_result = mysqli_query($conn, $payments_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - COIA</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <h2>COIA</h2>
                <p>Class Of Iqra Al-Mubarak</p>
            </div>
            <ul class="nav-menu">
                <li><a href="Student_Dashboard.php">Dashboard</a></li>
                <li><a href="Student_Payment.php" class="active">Payments</a></li>
                <li><a href="Student_Classes.php">Classes</a></li>
                <li><a href="Student_Contact.php">Contact</a></li>
                <li><a href="logout.php" class="btn-login">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="dashboard">
        <div class="dashboard-header">
            <h1>Payment Management</h1>
            <p>Upload payment proof and track payment status</p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Upload Payment Proof Form -->
        <div class="form-container">
            <h2>Upload Payment Proof</h2>
            <p style="color: #666; margin-bottom: 1.5rem;">Please upload your payment receipt or bank transfer proof for verification.</p>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="class_id">Select Class *</label>
                    <select id="class_id" name="class_id" required onchange="updateAmount()">
                        <option value="">-- Select Class --</option>
                        <?php 
                        mysqli_data_seek($classes_result, 0);
                        while ($class = mysqli_fetch_assoc($classes_result)): 
                        ?>
                            <option value="<?php echo $class['class_id']; ?>" data-price="<?php echo $class['price']; ?>">
                                <?php echo htmlspecialchars($class['class_name']); ?> - RM <?php echo number_format($class['price'], 2); ?>/month
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="payment_month">Payment Month *</label>
                    <select id="payment_month" name="payment_month" required>
                        <option value="">-- Select Month --</option>
                        <option value="January">January</option>
                        <option value="February">February</option>
                        <option value="March">March</option>
                        <option value="April">April</option>
                        <option value="May">May</option>
                        <option value="June">June</option>
                        <option value="July">July</option>
                        <option value="August">August</option>
                        <option value="September">September</option>
                        <option value="October">October</option>
                        <option value="November">November</option>
                        <option value="December">December</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="payment_year">Payment Year *</label>
                    <select id="payment_year" name="payment_year" required>
                        <option value="2025">2025</option>
                        <option value="2026">2026</option>
                        <option value="2027">2027</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="amount">Amount (RM) *</label>
                    <input type="number" id="amount" name="amount" step="0.01" required readonly style="background: #f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label for="payment_proof">Upload Payment Proof * (JPG, PNG, PDF - Max 5MB)</label>
                    <input type="file" id="payment_proof" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                    <p style="font-size: 0.9rem; color: #666; margin-top: 0.5rem;">
                        Accepted: Bank transfer receipt, online banking screenshot, or payment receipt
                    </p>
                </div>
                
                <button type="submit" name="upload_payment" class="btn-submit">Upload Payment Proof</button>
            </form>
        </div>

        <!-- Payment History -->
        <div class="table-container" style="margin-top: 2rem;">
            <h3>Payment History</h3>
            <?php if (mysqli_num_rows($payments_result) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Class</th>
                            <th>Month/Year</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Upload Date</th>
                            <th>Verified By</th>
                            <th>Notes</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($payment = mysqli_fetch_assoc($payments_result)): ?>
                            <tr>
                                <td>#<?php echo $payment['payment_id']; ?></td>
                                <td><?php echo htmlspecialchars($payment['class_name']); ?></td>
                                <td><?php echo $payment['payment_month'] . ' ' . $payment['payment_year']; ?></td>
                                <td>RM <?php echo number_format($payment['amount'], 2); ?></td>
                                <td>
                                    <span style="padding: 0.3rem 0.8rem; border-radius: 3px; font-weight: bold; color: white; background: <?php 
                                        echo $payment['payment_status'] == 'verified' ? '#4a7c2c' : 
                                            ($payment['payment_status'] == 'pending' ? '#ff6b35' : '#dc3545'); 
                                    ?>">
                                        <?php echo ucfirst($payment['payment_status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y, h:i A', strtotime($payment['upload_date'])); ?></td>
                                <td><?php echo $payment['verified_by_name'] ? htmlspecialchars($payment['verified_by_name']) : '-'; ?></td>
                                <td><?php echo $payment['notes'] ? htmlspecialchars($payment['notes']) : '-'; ?></td>
                                <td>
                                    <?php if ($payment['payment_proof']): ?>
                                        <a href="<?php echo htmlspecialchars($payment['payment_proof']); ?>" 
                                           class="btn-action btn-view" target="_blank">View Proof</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No payment records yet.</p>
            <?php endif; ?>
        </div>

        <!-- Payment Instructions -->
        <div style="background: white; padding: 2rem; margin-top: 2rem; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="color: #2d5016; margin-bottom: 1rem;">Payment Instructions</h3>
            <ol style="line-height: 2;">
                <li>Make payment to the following bank account:
                    <ul style="list-style: none; padding-left: 1rem; margin-top: 0.5rem;">
                        <li><strong>Bank:</strong> Maybank</li>
                        <li><strong>Account Name:</strong> COIA Class</li>
                        <li><strong>Account Number:</strong> 1234567890</li>
                    </ul>
                </li>
                <li>Take a clear photo or screenshot of your payment receipt</li>
                <li>Upload the payment proof using the form above</li>
                <li>Wait for teacher verification (usually within 24-48 hours)</li>
                <li>Check your payment status on this page</li>
            </ol>
            <p style="color: #dc3545; font-weight: bold; margin-top: 1rem;">
                ⚠ Important: Please ensure the payment proof is clear and shows the transaction details.
            </p>
        </div>
    </div>

    <footer>
        <div class="container">
            <p>&copy; 2025 COIA - Class Of Iqra Al-Mubarak. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function updateAmount() {
            const classSelect = document.getElementById('class_id');
            const amountInput = document.getElementById('amount');
            const selectedOption = classSelect.options[classSelect.selectedIndex];
            
            if (selectedOption.value) {
                const price = selectedOption.getAttribute('data-price');
                amountInput.value = parseFloat(price).toFixed(2);
            } else {
                amountInput.value = '';
            }
        }
    </script>
</body>
</html> 