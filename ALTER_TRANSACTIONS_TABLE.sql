-- ALTER EXISTING TRANSACTIONS TABLE TO ADD/ENSURE NECESSARY COLUMNS
-- Run this if the transactions table already exists

ALTER TABLE transactions 
ADD COLUMN IF NOT EXISTS transaction_id VARCHAR(50) UNIQUE NOT NULL AFTER id,
ADD COLUMN IF NOT EXISTS student_id INT NOT NULL AFTER transaction_id,
ADD COLUMN IF NOT EXISTS admin_id INT NULL AFTER student_id,
ADD COLUMN IF NOT EXISTS type ENUM('payment', 'deposit', 'refund', 'fee') DEFAULT 'payment' AFTER admin_id,
ADD COLUMN IF NOT EXISTS amount DECIMAL(10,2) NOT NULL AFTER type,
ADD COLUMN IF NOT EXISTS payment_method ENUM('mobile_money', 'bank_transfer', 'credit_card', 'cash') NOT NULL AFTER amount,
ADD COLUMN IF NOT EXISTS payment_details JSON AFTER payment_method,
ADD COLUMN IF NOT EXISTS receipt_file VARCHAR(255) AFTER payment_details,
ADD COLUMN IF NOT EXISTS status ENUM('pending', 'approved', 'rejected', 'completed') DEFAULT 'pending' AFTER receipt_file,
ADD COLUMN IF NOT EXISTS admin_notes TEXT AFTER status,
ADD COLUMN IF NOT EXISTS processed_at TIMESTAMP NULL AFTER admin_notes,
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP AFTER processed_at,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Add Foreign Keys if they don't exist
ALTER TABLE transactions 
ADD CONSTRAINT fk_transactions_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
ADD CONSTRAINT fk_transactions_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL;

-- Create indexes for better performance
CREATE INDEX IF NOT EXISTS idx_transactions_student_id ON transactions(student_id);
CREATE INDEX IF NOT EXISTS idx_transactions_status ON transactions(status);
CREATE INDEX IF NOT EXISTS idx_transactions_created_at ON transactions(created_at);
CREATE INDEX IF NOT EXISTS idx_transactions_transaction_id ON transactions(transaction_id);
