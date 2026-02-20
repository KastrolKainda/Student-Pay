-- StudentPay Online Payment System Database Schema
-- Complete Database Structure for Admin and Student System

-- 1. Admins Table
CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin', 'admin', 'moderator') DEFAULT 'admin',
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Enhanced Students Table
CREATE TABLE students (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    address TEXT,
    profile_picture VARCHAR(255),
    balance DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    is_verified BOOLEAN DEFAULT FALSE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 3. Enhanced Transactions Table
CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id VARCHAR(50) UNIQUE NOT NULL,
    student_id INT NOT NULL,
    admin_id INT NULL,
    type ENUM('payment', 'deposit', 'refund', 'fee') DEFAULT 'payment',
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('mobile_money', 'bank_transfer', 'credit_card', 'cash') NOT NULL,
    payment_details JSON,
    receipt_file VARCHAR(255),
    status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending',
    admin_notes TEXT,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
);

-- 4. Payment Methods Table
CREATE TABLE payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    type ENUM('mobile', 'bank', 'card') NOT NULL,
    provider VARCHAR(100),
    account_details JSON,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Transaction History Log
CREATE TABLE transaction_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    performed_by ENUM('student', 'admin') NOT NULL,
    performer_id INT NOT NULL,
    old_status VARCHAR(20),
    new_status VARCHAR(20),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
);

-- 6. System Settings Table
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    description TEXT,
    updated_by INT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- 7. Notifications Table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_type ENUM('student', 'admin') NOT NULL,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 8. Student Documents Table
CREATE TABLE student_documents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    document_type VARCHAR(50) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_size INT,
    mime_type VARCHAR(100),
    is_verified BOOLEAN DEFAULT FALSE,
    verified_by INT NULL,
    verified_at TIMESTAMP NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL
);

-- Insert Default Admin Account
INSERT INTO admins (username, email, password, full_name, role) VALUES 
('admin', 'admin123@gmail.com', '$2y$10$V2jsOaYAqNjIa4BzYfRpJuoQrzT2jtJfj/7XxQXRD0qWmArt1bUYy', 'System Administrator', 'super_admin');

-- Insert Default Payment Methods
INSERT INTO payment_methods (name, type, provider, account_details) VALUES 
('Mobile Money - MTN', 'mobile', 'MTN', '{"shortcode": "*170#", "name": "MTN Mobile Money"}'),
('Mobile Money - Vodafone', 'mobile', 'Vodafone', '{"shortcode": "*110#", "name": "Vodafone Cash"}'),
('Bank Transfer - GCB', 'bank', 'GCB Bank', '{"account_number": "1234567890", "account_name": "StudentPay System", "branch": "Main Branch"}'),
('Credit Card - Visa', 'card', 'Visa', '{"accepted": true, "fees": "2.5%"}');

-- Insert Default System Settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES 
('site_name', 'StudentPay System', 'string', 'Name of the payment system'),
('currency', 'GHS', 'string', 'Default currency'),
('auto_approve_payments', 'false', 'boolean', 'Automatically approve payments below threshold'),
('payment_threshold', '1000.00', 'number', 'Maximum amount for auto-approval'),
('notification_email', 'notifications@studentpay.com', 'string', 'System notification email'),
('maintenance_mode', 'false', 'boolean', 'Enable maintenance mode');

-- Create Indexes for Better Performance
CREATE INDEX idx_students_student_id ON students(student_id);
CREATE INDEX idx_students_email ON students(email);
CREATE INDEX idx_transactions_student_id ON transactions(student_id);
CREATE INDEX idx_transactions_status ON transactions(status);
CREATE INDEX idx_transactions_created_at ON transactions(created_at);
CREATE INDEX idx_notifications_user ON notifications(user_type, user_id);
CREATE INDEX idx_transaction_logs_transaction_id ON transaction_logs(transaction_id);

-- Create Views for Common Queries
CREATE VIEW student_transaction_summary AS
SELECT 
    s.id,
    s.student_id,
    s.full_name,
    s.email,
    COUNT(t.id) as total_transactions,
    SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END) as total_spent,
    SUM(CASE WHEN t.status = 'pending' THEN t.amount ELSE 0 END) as pending_amount,
    s.balance,
    s.status as student_status
FROM students s
LEFT JOIN transactions t ON s.id = t.student_id
GROUP BY s.id;

CREATE VIEW admin_transaction_stats AS
SELECT 
    a.id,
    a.username,
    a.full_name,
    COUNT(t.id) as transactions_processed,
    SUM(t.amount) as total_amount_processed,
    AVG(TIMESTAMPDIFF(HOUR, t.created_at, t.processed_at)) as avg_processing_time
FROM admins a
LEFT JOIN transactions t ON a.id = t.admin_id
WHERE t.status IN ('approved', 'completed', 'rejected')
GROUP BY a.id;
