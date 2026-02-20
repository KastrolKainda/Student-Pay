<?php
session_start();
include "conect.php";

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: users_login.php');
    exit();
}

$error = '';
$success = '';
$student_id = $_SESSION['student_id'];

// Fetch student details
$stmt = $conn->prepare("SELECT id, student_id, full_name, email FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    header('Location: users_login.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = isset($_POST['amount']) ? trim($_POST['amount']) : '';
    $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    
    // Validation
    if (empty($amount) || empty($payment_method)) {
        $error = 'Please enter amount and select a payment method';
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
                $error = 'Error uploading file: ' . $_FILES['receipt']['error'];
            }
        }
        
        // If no errors, insert transaction
        if (empty($error)) {
            // Generate unique transaction ID
            $transaction_id = 'TXN' . date('YmdHis') . $student_id;
            
            // Prepare payment details as JSON
            $payment_details = json_encode([
                'method' => $payment_method,
                'description' => $description,
                'submitted_at' => date('Y-m-d H:i:s')
            ]);
            
            $stmt = $conn->prepare("INSERT INTO transactions (transaction_id, student_id, type, amount, payment_method, payment_details, receipt_file, status) VALUES (?, ?, 'payment', ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("sidsss", $transaction_id, $student_id, $amount, $payment_method, $payment_details, $receipt_file);
            
            if ($stmt->execute()) {
                $success = 'Payment submitted successfully. Status: Pending Admin Approval';
                // Clear form
                $_POST = array();
            } else {
                $error = 'Error submitting payment. Please try again';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Payment | StudentPay System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .header p {
            color: #666;
            font-size: 14px;
        }
        
        .student-info {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #667eea;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .info-row:last-child {
            margin-bottom: 0;
        }
        
        .info-label {
            color: #666;
            font-weight: 600;
        }
        
        .info-value {
            color: #333;
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
        }
        
        .alert-error {
            background-color: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }
        
        .alert-success {
            background-color: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }
        
        .required {
            color: #e74c3c;
        }
        
        input[type="number"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input[type="number"]:focus,
        input[type="file"]:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .file-info {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
        
        .payment-method-desc {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
            padding-left: 0;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        
        button,
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-cancel {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-cancel:hover {
            background: #e0e0e0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-credit-card"></i> Submit Payment</h1>
            <p>StudentPay Online Payment System</p>
        </div>
        
        <!-- Student Information -->
        <div class="student-info">
            <div class="info-row">
                <span class="info-label">Student ID:</span>
                <span class="info-value"><?php echo htmlspecialchars($student['student_id']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Name:</span>
                <span class="info-value"><?php echo htmlspecialchars($student['full_name']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Email:</span>
                <span class="info-value"><?php echo htmlspecialchars($student['email']); ?></span>
            </div>
        </div>
        
        <!-- Error/Success Messages -->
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
        
        <!-- Payment Form -->
        <form method="POST" enctype="multipart/form-data">
            <div class="form-row">
                <div class="form-group">
                    <label for="amount">
                        Payment Amount <span class="required">*</span>
                    </label>
                    <input type="number" id="amount" name="amount" placeholder="0.00" step="0.01" min="0" required value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : ''; ?>">
                    <div class="file-info">Enter the amount you wish to pay</div>
                </div>
                
                <div class="form-group">
                    <label for="payment_method">
                        Payment Method <span class="required">*</span>
                    </label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="">-- Select Payment Method --</option>
                        <option value="mobile_money" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'mobile_money') ? 'selected' : ''; ?>>Mobile Money (MTN, Vodafone, etc.)</option>
                        <option value="bank_transfer" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'bank_transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                        <option value="credit_card" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'credit_card') ? 'selected' : ''; ?>>Credit Card</option>
                        <option value="cash" <?php echo (isset($_POST['payment_method']) && $_POST['payment_method'] === 'cash') ? 'selected' : ''; ?>>Cash Payment</option>
                    </select>
                    <div class="payment-method-desc">Choose how you want to make the payment</div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="receipt">
                    Receipt/Proof of Payment <span class="required">*</span>
                </label>
                <input type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.pdf" required>
                <div class="file-info">
                    <i class="fas fa-info-circle"></i> 
                    Accepted formats: JPG, PNG, PDF (Max 5MB). Upload receipt or proof of payment.
                </div>
            </div>
            
            <div class="form-group">
                <label for="description">
                    Description (Optional)
                </label>
                <textarea id="description" name="description" placeholder="Add any additional details about this payment..." maxlength="500"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                <div class="file-info">Max 500 characters</div>
            </div>
            
            <div class="button-group">
                <button type="submit" class="btn-submit">
                    <i class="fas fa-paper-plane"></i> Submit Payment
                </button>
                <a href="dashboard.php" class="btn btn-cancel">
                    <i class="fas fa-arrow-left"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</body>
</html>
