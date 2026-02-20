<?php
session_start();
include 'conect.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Get admin info
$admin_id = $_SESSION['admin_id'];
$admin_stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
$admin_stmt->bind_param("i", $admin_id);
$admin_stmt->execute();
$admin = $admin_stmt->get_result()->fetch_assoc();

// Get statistics
$stats = [];
$stats['total_students'] = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$stats['total_transactions'] = $conn->query("SELECT COUNT(*) as count FROM transactions")->fetch_assoc()['count'];
$stats['pending_transactions'] = $conn->query("SELECT COUNT(*) as count FROM transactions WHERE status = 'pending'")->fetch_assoc()['count'];
$stats['total_revenue'] = $conn->query("SELECT SUM(amount) as total FROM transactions WHERE status = 'completed'")->fetch_assoc()['total'] ?? 0;

// Get recent transactions
$recent_transactions = $conn->query("
    SELECT t.*, s.full_name, s.student_id, s.email 
    FROM transactions t 
    LEFT JOIN students s ON t.student_id = s.id 
    ORDER BY t.created_at DESC 
    LIMIT 10
");

// Get recent students
$recent_students = $conn->query("
    SELECT id, student_id, full_name, email, balance, status, created_at 
    FROM students 
    ORDER BY created_at DESC 
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | StudentPay System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/admin_dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="admin-profile">
                    <div class="admin-avatar">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <div class="admin-info">
                        <h3><?php echo htmlspecialchars($admin['full_name']); ?></h3>
                        <span class="admin-role"><?php echo ucfirst($admin['role']); ?></span>
                    </div>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li class="nav-item active" data-section="dashboard">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </li>
                    <li class="nav-item" data-section="transactions">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Transactions</span>
                    </li>
                    <li class="nav-item" data-section="students">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Students</span>
                    </li>
                    <li class="nav-item" data-section="reports">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </li>
                    <li class="nav-item" data-section="settings">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer">
                <a href="admin_logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Dashboard Section -->
            <section id="dashboard-section" class="content-section active">
                <div class="section-header">
                    <h1><i class="fas fa-tachometer-alt"></i> Dashboard Overview</h1>
                    <p>System statistics and recent activity</p>
                </div>

                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['total_students']); ?></h3>
                            <p>Total Students</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['total_transactions']); ?></h3>
                            <p>Total Transactions</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo number_format($stats['pending_transactions']); ?></h3>
                            <p>Pending Transactions</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-content">
                            <h3>GHC <?php echo number_format($stats['total_revenue'], 2); ?></h3>
                            <p>Total Revenue</p>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="activity-grid">
                    <div class="activity-card">
                        <div class="card-header">
                            <h3><i class="fas fa-exchange-alt"></i> Recent Transactions</h3>
                            <a href="#" class="view-all" onclick="showSection('transactions')">View All</a>
                        </div>
                        <div class="transaction-list">
                            <?php if ($recent_transactions->num_rows > 0): ?>
                                <?php while ($transaction = $recent_transactions->fetch_assoc()): ?>
                                    <div class="transaction-item">
                                        <div class="transaction-info">
                                            <div class="transaction-name"><?php echo htmlspecialchars($transaction['full_name']); ?></div>
                                            <div class="transaction-details">
                                                <span class="transaction-method"><?php echo htmlspecialchars($transaction['payment_method']); ?></span>
                                                <span class="transaction-date"><?php echo date('M d, Y H:i', strtotime($transaction['created_at'])); ?></span>
                                            </div>
                                        </div>
                                        <div class="transaction-amount">
                                            GHC <?php echo number_format($transaction['amount'], 2); ?>
                                            <span class="status-badge status-<?php echo $transaction['status']; ?>">
                                                <?php echo ucfirst($transaction['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="no-data">
                                    <i class="fas fa-inbox"></i>
                                    <p>No recent transactions</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="activity-card">
                        <div class="card-header">
                            <h3><i class="fas fa-graduation-cap"></i> Recent Students</h3>
                            <a href="#" class="view-all" onclick="showSection('students')">View All</a>
                        </div>
                        <div class="student-list">
                            <?php if ($recent_students->num_rows > 0): ?>
                                <?php while ($student = $recent_students->fetch_assoc()): ?>
                                    <div class="student-item">
                                        <div class="student-avatar">
                                            <i class="fas fa-user"></i>
                                        </div>
                                        <div class="student-info">
                                            <div class="student-name"><?php echo htmlspecialchars($student['full_name']); ?></div>
                                            <div class="student-details">
                                                <span class="student-id"><?php echo htmlspecialchars($student['student_id']); ?></span>
                                                <span class="student-date"><?php echo date('M d, Y', strtotime($student['created_at'])); ?></span>
                                            </div>
                                        </div>
                                        <div class="student-balance">
                                            GHC <?php echo number_format($student['balance'], 2); ?>
                                            <span class="status-badge status-<?php echo $student['status']; ?>">
                                                <?php echo ucfirst($student['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="no-data">
                                    <i class="fas fa-user-graduate"></i>
                                    <p>No recent students</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Transactions Section -->
            <section id="transactions-section" class="content-section">
                <div class="section-header">
                    <h1><i class="fas fa-exchange-alt"></i> Transaction Management</h1>
                    <p>View, approve, and manage all transactions</p>
                </div>

                <div class="transactions-controls">
                    <div class="filter-controls">
                        <select id="status-filter" class="filter-select">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="completed">Completed</option>
                        </select>
                        <select id="method-filter" class="filter-select">
                            <option value="">All Methods</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="credit_card">Credit Card</option>
                        </select>
                        <input type="text" id="search-transaction" placeholder="Search by student name or ID..." class="search-input">
                    </div>
                    <button class="export-btn" onclick="exportTransactions()">
                        <i class="fas fa-download"></i>
                        Export
                    </button>
                </div>

                <div class="transactions-table-container">
                    <table class="data-table" id="transactions-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Student</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="transactions-tbody">
                            <!-- Transactions will be loaded here via AJAX -->
                        </tbody>
                    </table>
                    <div class="pagination" id="transactions-pagination">
                        <!-- Pagination will be loaded here -->
                    </div>
                </div>
            </section>

            <!-- Students Section -->
            <section id="students-section" class="content-section">
                <div class="section-header">
                    <h1><i class="fas fa-graduation-cap"></i> Student Management</h1>
                    <p>View and manage all student accounts</p>
                </div>

                <div class="students-controls">
                    <div class="filter-controls">
                        <select id="student-status-filter" class="filter-select">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                        <input type="text" id="search-student" placeholder="Search by name, ID, or email..." class="search-input">
                    </div>
                    <button class="add-btn" onclick="addStudent()">
                        <i class="fas fa-plus"></i>
                        Add Student
                    </button>
                </div>

                <div class="students-table-container">
                    <table class="data-table" id="students-table">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="students-tbody">
                            <!-- Students will be loaded here via AJAX -->
                        </tbody>
                    </table>
                    <div class="pagination" id="students-pagination">
                        <!-- Pagination will be loaded here -->
                    </div>
                </div>
            </section>

            <!-- Reports Section -->
            <section id="reports-section" class="content-section">
                <div class="section-header">
                    <h1><i class="fas fa-chart-bar"></i> Reports & Analytics</h1>
                    <p>Generate and view system reports</p>
                </div>

                <div class="reports-grid">
                    <div class="report-card">
                        <div class="report-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3>Revenue Report</h3>
                        <p>Monthly and yearly revenue analysis</p>
                        <button class="generate-btn" onclick="generateReport('revenue')">Generate</button>
                    </div>

                    <div class="report-card">
                        <div class="report-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3>Student Report</h3>
                        <p>Student registration and activity</p>
                        <button class="generate-btn" onclick="generateReport('students')">Generate</button>
                    </div>

                    <div class="report-card">
                        <div class="report-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <h3>Transaction Report</h3>
                        <p>Detailed transaction analysis</p>
                        <button class="generate-btn" onclick="generateReport('transactions')">Generate</button>
                    </div>

                    <div class="report-card">
                        <div class="report-icon">
                            <i class="fas fa-cog"></i>
                        </div>
                        <h3>System Report</h3>
                        <p>System performance and usage</p>
                        <button class="generate-btn" onclick="generateReport('system')">Generate</button>
                    </div>
                </div>
            </section>

            <!-- Settings Section -->
            <section id="settings-section" class="content-section">
                <div class="section-header">
                    <h1><i class="fas fa-cog"></i> System Settings</h1>
                    <p>Configure system preferences and parameters</p>
                </div>

                <div class="settings-container">
                    <div class="settings-form">
                        <div class="setting-group">
                            <label for="site-name">Site Name</label>
                            <input type="text" id="site-name" value="StudentPay System">
                        </div>

                        <div class="setting-group">
                            <label for="currency">Default Currency</label>
                            <select id="currency">
                                <option value="GHC">GHC - Ghana Cedi</option>
                                <option value="USD">USD - US Dollar</option>
                                <option value="EUR">EUR - Euro</option>
                            </select>
                        </div>

                        <div class="setting-group">
                            <label for="auto-approve">Auto-Approve Payments</label>
                            <div class="toggle-switch">
                                <input type="checkbox" id="auto-approve">
                                <span class="slider"></span>
                            </div>
                        </div>

                        <div class="setting-group">
                            <label for="payment-threshold">Payment Threshold</label>
                            <input type="number" id="payment-threshold" value="1000.00" step="0.01">
                        </div>

                        <div class="setting-group">
                            <label for="notification-email">Notification Email</label>
                            <input type="email" id="notification-email" value="notifications@studentpay.com">
                        </div>

                        <button class="save-settings-btn" onclick="saveSettings()">
                            <i class="fas fa-save"></i>
                            Save Settings
                        </button>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <!-- Transaction Modal -->
    <div id="transaction-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Transaction Details</h3>
                <button class="close-btn" onclick="closeModal('transaction-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <!-- Transaction details will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Student Modal -->
    <div id="student-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Student Details</h3>
                <button class="close-btn" onclick="closeModal('student-modal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <!-- Student details will be loaded here -->
            </div>
        </div>
    </div>

    <script src="js/admin_dashboard.js"></script>
</body>
</html>
