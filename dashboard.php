<?php
session_start();
include "conect.php";

/* Check if student is logged in */
if (!isset($_SESSION['student_id'])) {
    header('Location: users_login.php');
    exit();
}

$student_id = $_SESSION['student_id']; 

/* Fetch student details */
$studentQuery = $conn->query("SELECT id, student_id, full_name, email, balance FROM students WHERE id = $student_id");
if (!$studentQuery || $studentQuery->num_rows === 0) {
    header('Location: users_login.php');
    exit();
}
$studentData = $studentQuery->fetch_assoc();
$balance = $studentData['balance'];

/* Fetch transactions */
$transactions = $conn->query("SELECT * FROM transactions WHERE student_id = $student_id ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <link rel="stylesheet" href="css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>

<div class="container">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-graduation-cap"></i>
                <h2>StudentPay</h2>
            </div>
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <span>Student</span>
            </div>
        </div>
        <ul class="nav-menu">
            <li class="nav-item active" onclick="showSection('balance')">
                <i class="fas fa-wallet"></i>
                <span>View Balance</span>
            </li>
            <li class="nav-item" onclick="showSection('transactions')">
                <i class="fas fa-history"></i>
                <span>Track Transactions</span>
            </li>
            <li class="nav-item" onclick="showSection('payment')">
                <i class="fas fa-credit-card"></i>
                <span>Make Payment</span>
            </li>
        </ul>
        <div class="sidebar-footer">
            <a href="index.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <!-- VIEW BALANCE -->
        <div id="balance" class="section active">
            <div class="section-header">
                <h1><i class="fas fa-wallet"></i> Your Balance</h1>
                <p>Current account balance</p>
            </div>
            <div class="balance-card">
                <div class="balance-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="balance-amount">
                    <span class="currency">K</span>
                    <span class="amount"><?php echo number_format($balance,2); ?></span>
                </div>
                <div class="balance-status">
                    <span class="status-indicator active"></span>
                    <span>Account Active</span>
                </div>
            </div>
            <div class="quick-actions">
                <div class="action-card">
                    <i class="fas fa-plus-circle"></i>
                    <span>Quick Deposit</span>
                </div>
                <div class="action-card">
                    <i class="fas fa-download"></i>
                    <span>Download Statement</span>
                </div>
            </div>
        </div>

        <!-- TRACK TRANSACTIONS -->
        <div id="transactions" class="section">
            <div class="section-header">
                <h1><i class="fas fa-history"></i> Transaction History</h1>
                <p>View your recent payment activities</p>
            </div>
            <div class="transactions-container">
                <div class="filter-tabs">
                    <button class="filter-btn active">All</button>
                    <button class="filter-btn">Deposits</button>
                    <button class="filter-btn">Payments</button>
                </div>
                <div class="transactions-list">
                    <?php if($transactions->num_rows > 0): ?>
                        <?php while($row = $transactions->fetch_assoc()): ?>
                        <div class="transaction-item">
                            <div class="transaction-icon">
                                <?php if($row['PAYMENT_METHOD'] == 'Mobile Money'): ?>
                                    <i class="fas fa-mobile-alt"></i>
                                <?php else: ?>
                                    <i class="fas fa-university"></i>
                                <?php endif; ?>
                            </div>
                            <div class="transaction-details">
                                <div class="transaction-title"><?php echo $row['PAYMENT_METHOD']; ?></div>
                                <div class="transaction-date"><?php echo date('M d, Y', strtotime($row['CREATED_AT'])); ?></div>
                            </div>
                            <div class="transaction-amount">
                                <span class="amount">K <?php echo number_format($row['AMOUNT'], 2); ?></span>
                                <span class="status">Completed</span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-transactions">
                            <i class="fas fa-receipt"></i>
                            <p>No transactions found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- MAKE PAYMENT -->
        <div id="payment" class="section">
            <div class="section-header">
                <h1><i class="fas fa-credit-card"></i> Make Payment</h1>
                <p>Submit your payment with receipt</p>
            </div>

            <?php
            $error = '';
            $success = '';
            
            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $amount = isset($_POST['amount']) ? trim($_POST['amount']) : '';
                $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
                $description = isset($_POST['description']) ? trim($_POST['description']) : '';
                
                // Validation
                if (empty($amount)) {
                    $error = 'Please enter an amount';
                } elseif (empty($payment_method)) {
                    $error = 'Please select a payment method';
                } elseif (!is_numeric($amount) || $amount <= 0) {
                    $error = 'Amount must be a positive number';
                } elseif (!in_array($payment_method, ['mobile_money', 'bank_transfer', 'credit_card', 'cash'])) {
                    $error = 'Invalid payment method selected';
                } else {
                    // Initialize receipt file name
                    $receipt_file = null;
                    
                    // Handle file upload if provided
                    if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] !== UPLOAD_ERR_NO_FILE) {
                        if ($_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
                            $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
                            $max_file_size = 5 * 1024 * 1024; // 5MB
                            
                            if (!in_array($_FILES['receipt']['type'], $allowed_types)) {
                                $error = 'Invalid file type. Only JPG, PNG, and PDF are allowed';
                            } elseif ($_FILES['receipt']['size'] > $max_file_size) {
                                $error = 'File size must be less than 5MB';
                            } else {
                                // Create unique filename
                                $ext = pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION);
                                $receipt_file = 'receipt_' . $student_id . '_' . time() . '.' . $ext;
                                $upload_path = 'uploads/' . $receipt_file;
                                
                                // Create uploads folder if it doesn't exist
                                if (!is_dir('uploads')) {
                                    mkdir('uploads', 0755, true);
                                }
                                
                                if (!move_uploaded_file($_FILES['receipt']['tmp_name'], $upload_path)) {
                                    $error = 'Failed to upload receipt. Please try again';
                                }
                            }
                        } else {
                            $error = 'Error uploading file';
                        }
                    }
                    
                    // If no errors, insert transaction
                    if (empty($error)) {
                        try {
                            // Generate unique transaction ID
                            $transaction_id = 'TXN' . date('YmdHis') . $student_id;
                            
                            // Prepare payment details as JSON
                            $payment_details = json_encode([
                                'method' => $payment_method,
                                'description' => $description,
                                'submitted_at' => date('Y-m-d H:i:s')
                            ]);
                            
                            $stmt = $conn->prepare("INSERT INTO transactions (transaction_id, student_id, type, amount, payment_method, payment_details, receipt_file, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                            
                            if (!$stmt) {
                                $error = 'Database error: ' . $conn->error;
                            } else {
                                $type = 'payment';
                                $status = 'pending';
                                $stmt->bind_param("sisssss", $transaction_id, $student_id, $type, $amount, $payment_method, $payment_details, $receipt_file, $status);
                                
                                if ($stmt->execute()) {
                                    $success = '✅ Payment submitted successfully! Transaction ID: ' . $transaction_id . ' | Status: Pending Admin Approval';
                                    // Clear form variables
                                    $_POST = array();
                                } else {
                                    $error = 'Error submitting payment: ' . $stmt->error;
                                }
                                $stmt->close();
                            }
                        } catch (\Exception $e) {
                            $error = 'Error: ' . $e->getMessage();
                        }
                    }
                }
            }
            ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <div class="payment-form-wrapper">
                <div class="student-info-payment">
                    <div class="info-row">
                        <span class="info-label">Student ID:</span>
                        <span class="info-value"><?php echo htmlspecialchars($studentData['student_id']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($studentData['full_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($studentData['email']); ?></span>
                    </div>
                </div>

                <form method="POST" enctype="multipart/form-data" class="payment-form" id="paymentForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="amount">
                                <i class="fas fa-money-bill"></i>
                                Payment Amount <span class="required">*</span>
                            </label>
                            <input type="number" id="amount" name="amount" placeholder="0.00" step="0.01" min="0" required value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>">
                            <small>Enter the amount you wish to pay</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_method">
                                <i class="fas fa-credit-card"></i>
                                Payment Method <span class="required">*</span>
                            </label>
                            <select id="payment_method" name="payment_method" required>
                                <option value="">-- Select Payment Method --</option>
                                <option value="mobile_money" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'mobile_money') ? 'selected' : ''; ?>>Mobile Money (MTN, Vodafone)</option>
                                <option value="bank_transfer" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'bank_transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                                <option value="credit_card" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'credit_card') ? 'selected' : ''; ?>>Credit Card</option>
                                <option value="cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'cash') ? 'selected' : ''; ?>>Cash Payment</option>
                            </select>
                            <small>Choose your preferred payment method</small>
                        </div>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="receipt">
                            <i class="fas fa-file-upload"></i>
                            Receipt/Proof of Payment (Optional)
                        </label>
                        <div class="file-upload-area" onclick="document.getElementById('receipt').click()">
                            <input type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.pdf" onchange="handleFileSelect(event)" style="display: none;">
                            <div class="upload-placeholder" id="uploadPlaceholder">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p>Click to upload receipt or drag and drop</p>
                                <small>JPG, PNG, PDF (Max 5MB)</small>
                            </div>
                            <div id="fileName" class="file-name"></div>
                        </div>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="description">
                            <i class="fas fa-comment"></i>
                            Description (Optional)
                        </label>
                        <textarea id="description" name="description" placeholder="Add any additional details about this payment..." maxlength="500" rows="4"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        <small>Max 500 characters</small>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="payment-submit-btn" id="submitBtn">
                            <i class="fas fa-paper-plane"></i>
                            <span>Submit Payment</span>
                        </button>
                        <button type="reset" class="payment-reset-btn" id="resetBtn">
                            <i class="fas fa-redo"></i>
                            <span>Clear Form</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

</div>

<script src="js/dashboard.js"></script>

</body>
</html>
