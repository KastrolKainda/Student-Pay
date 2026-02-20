// Admin Dashboard JavaScript
let currentSection = 'dashboard';
let currentPage = 1;
let itemsPerPage = 10;

// Initialize dashboard
document.addEventListener('DOMContentLoaded', function() {
    initializeNavigation();
    loadTransactions();
    loadStudents();
    initializeFilters();
    initializeModals();
});

// Navigation
function initializeNavigation() {
    const navItems = document.querySelectorAll('.nav-item');
    
    navItems.forEach(item => {
        item.addEventListener('click', function() {
            const section = this.getAttribute('data-section');
            showSection(section);
        });
    });
}

function showSection(sectionName) {
    // Update navigation
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
    });
    
    document.querySelector(`[data-section="${sectionName}"]`).classList.add('active');
    
    // Update content sections
    document.querySelectorAll('.content-section').forEach(section => {
        section.classList.remove('active');
    });
    
    const targetSection = document.getElementById(`${sectionName}-section`);
    if (targetSection) {
        targetSection.classList.add('active');
    }
    
    currentSection = sectionName;
    
    // Load section-specific data
    if (sectionName === 'transactions') {
        loadTransactions();
    } else if (sectionName === 'students') {
        loadStudents();
    }
}

// Transaction Management
function loadTransactions(page = 1) {
    const statusFilter = document.getElementById('status-filter')?.value || '';
    const methodFilter = document.getElementById('method-filter')?.value || '';
    const searchTerm = document.getElementById('search-transaction')?.value || '';
    
    // Simulate API call - replace with actual AJAX
    fetchTransactionsData(statusFilter, methodFilter, searchTerm, page);
}

function fetchTransactionsData(status, method, search, page) {
    // This would be an actual API call
    // For demo, we'll simulate with mock data
    
    const mockTransactions = [
        {
            id: 1,
            transaction_id: 'TXN001',
            student_name: 'John Doe',
            student_id: 'STD001',
            amount: 1500.00,
            method: 'Mobile Money',
            status: 'pending',
            created_at: '2024-01-15 10:30:00'
        },
        {
            id: 2,
            transaction_id: 'TXN002',
            student_name: 'Jane Smith',
            student_id: 'STD002',
            amount: 750.00,
            method: 'Bank Transfer',
            status: 'approved',
            created_at: '2024-01-15 09:15:00'
        }
    ];
    
    displayTransactions(mockTransactions);
}

function displayTransactions(transactions) {
    const tbody = document.getElementById('transactions-tbody');
    
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    if (transactions.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="no-data">
                    <div class="no-data">
                        <i class="fas fa-inbox"></i>
                        <p>No transactions found</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    transactions.forEach(transaction => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${transaction.transaction_id}</td>
            <td>
                <div class="student-info">
                    <div>${transaction.student_name}</div>
                    <small>${transaction.student_id}</small>
                </div>
            </td>
            <td>GHC ${transaction.amount.toFixed(2)}</td>
            <td>${transaction.method}</td>
            <td>
                <span class="status-badge status-${transaction.status}">
                    ${transaction.status.charAt(0).toUpperCase() + transaction.status.slice(1)}
                </span>
            </td>
            <td>${formatDate(transaction.created_at)}</td>
            <td>
                <div class="action-buttons">
                    <button class="btn-view" onclick="viewTransaction(${transaction.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    ${transaction.status === 'pending' ? `
                        <button class="btn-approve" onclick="approveTransaction(${transaction.id})">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="btn-reject" onclick="rejectTransaction(${transaction.id})">
                            <i class="fas fa-times"></i>
                        </button>
                    ` : ''}
                </div>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function viewTransaction(id) {
    // Load transaction details and show modal
    const modal = document.getElementById('transaction-modal');
    const modalBody = modal.querySelector('.modal-body');
    
    // Simulate loading transaction details
    modalBody.innerHTML = `
        <div class="transaction-details">
            <div class="detail-row">
                <label>Transaction ID:</label>
                <span>TXN001</span>
            </div>
            <div class="detail-row">
                <label>Student Name:</label>
                <span>John Doe</span>
            </div>
            <div class="detail-row">
                <label>Student ID:</label>
                <span>STD001</span>
            </div>
            <div class="detail-row">
                <label>Amount:</label>
                <span>GHC 1,500.00</span>
            </div>
            <div class="detail-row">
                <label>Payment Method:</label>
                <span>Mobile Money</span>
            </div>
            <div class="detail-row">
                <label>Status:</label>
                <span class="status-badge status-pending">Pending</span>
            </div>
            <div class="detail-row">
                <label>Created At:</label>
                <span>Jan 15, 2024 10:30 AM</span>
            </div>
            <div class="detail-row">
                <label>Receipt:</label>
                <button class="btn-download" onclick="downloadReceipt('TXN001')">
                    <i class="fas fa-download"></i> Download Receipt
                </button>
            </div>
        </div>
        <div class="modal-actions">
            <button class="btn-approve" onclick="approveTransaction(1)">
                <i class="fas fa-check"></i> Approve
            </button>
            <button class="btn-reject" onclick="rejectTransaction(1)">
                <i class="fas fa-times"></i> Reject
            </button>
        </div>
    `;
    
    modal.style.display = 'block';
}

function approveTransaction(id) {
    if (confirm('Are you sure you want to approve this transaction?')) {
        // Make API call to approve transaction
        showNotification('Transaction approved successfully!', 'success');
        closeModal('transaction-modal');
        loadTransactions();
    }
}

function rejectTransaction(id) {
    const reason = prompt('Please enter rejection reason:');
    if (reason) {
        // Make API call to reject transaction
        showNotification('Transaction rejected!', 'warning');
        closeModal('transaction-modal');
        loadTransactions();
    }
}

// Student Management
function loadStudents(page = 1) {
    const statusFilter = document.getElementById('student-status-filter')?.value || '';
    const searchTerm = document.getElementById('search-student')?.value || '';
    
    // Simulate API call
    fetchStudentsData(statusFilter, searchTerm, page);
}

function fetchStudentsData(status, search, page) {
    // Mock data
    const mockStudents = [
        {
            id: 1,
            student_id: 'STD001',
            full_name: 'John Doe',
            email: 'john.doe@university.edu',
            balance: 2500.00,
            status: 'active',
            created_at: '2024-01-10 14:30:00'
        },
        {
            id: 2,
            student_id: 'STD002',
            full_name: 'Jane Smith',
            email: 'jane.smith@university.edu',
            balance: 1800.00,
            status: 'active',
            created_at: '2024-01-12 09:15:00'
        }
    ];
    
    displayStudents(mockStudents);
}

function displayStudents(students) {
    const tbody = document.getElementById('students-tbody');
    
    if (!tbody) return;
    
    tbody.innerHTML = '';
    
    if (students.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="no-data">
                    <div class="no-data">
                        <i class="fas fa-user-graduate"></i>
                        <p>No students found</p>
                    </div>
                </td>
            </tr>
        `;
        return;
    }
    
    students.forEach(student => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${student.student_id}</td>
            <td>${student.full_name}</td>
            <td>${student.email}</td>
            <td>GHC ${student.balance.toFixed(2)}</td>
            <td>
                <span class="status-badge status-${student.status}">
                    ${student.status.charAt(0).toUpperCase() + student.status.slice(1)}
                </span>
            </td>
            <td>${formatDate(student.created_at)}</td>
            <td>
                <div class="action-buttons">
                    <button class="btn-view" onclick="viewStudent(${student.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn-edit" onclick="editStudent(${student.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn-suspend" onclick="toggleStudentStatus(${student.id})">
                        <i class="fas fa-ban"></i>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(row);
    });
}

function viewStudent(id) {
    const modal = document.getElementById('student-modal');
    const modalBody = modal.querySelector('.modal-body');
    
    modalBody.innerHTML = `
        <div class="student-details">
            <div class="student-header">
                <div class="student-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="student-info">
                    <h3>John Doe</h3>
                    <p>STD001</p>
                </div>
            </div>
            <div class="detail-grid">
                <div class="detail-row">
                    <label>Email:</label>
                    <span>john.doe@university.edu</span>
                </div>
                <div class="detail-row">
                    <label>Phone:</label>
                    <span>+233 20 123 4567</span>
                </div>
                <div class="detail-row">
                    <label>Balance:</label>
                    <span>GHC 2,500.00</span>
                </div>
                <div class="detail-row">
                    <label>Status:</label>
                    <span class="status-badge status-active">Active</span>
                </div>
                <div class="detail-row">
                    <label>Registered:</label>
                    <span>Jan 10, 2024</span>
                </div>
                <div class="detail-row">
                    <label>Last Login:</label>
                    <span>Jan 15, 2024 10:30 AM</span>
                </div>
            </div>
        </div>
        <div class="modal-actions">
            <button class="btn-edit" onclick="editStudent(1)">
                <i class="fas fa-edit"></i> Edit Student
            </button>
            <button class="btn-suspend" onclick="toggleStudentStatus(1)">
                <i class="fas fa-ban"></i> Suspend
            </button>
        </div>
    `;
    
    modal.style.display = 'block';
}

function editStudent(id) {
    // Open edit form
    showNotification('Edit student functionality coming soon!', 'info');
}

function toggleStudentStatus(id) {
    if (confirm('Are you sure you want to toggle this student\'s status?')) {
        showNotification('Student status updated!', 'success');
        loadStudents();
    }
}

function addStudent() {
    showNotification('Add student functionality coming soon!', 'info');
}

// Filters
function initializeFilters() {
    // Transaction filters
    const statusFilter = document.getElementById('status-filter');
    const methodFilter = document.getElementById('method-filter');
    const searchTransaction = document.getElementById('search-transaction');
    
    if (statusFilter) {
        statusFilter.addEventListener('change', () => loadTransactions());
    }
    
    if (methodFilter) {
        methodFilter.addEventListener('change', () => loadTransactions());
    }
    
    if (searchTransaction) {
        searchTransaction.addEventListener('input', debounce(() => loadTransactions(), 500));
    }
    
    // Student filters
    const studentStatusFilter = document.getElementById('student-status-filter');
    const searchStudent = document.getElementById('search-student');
    
    if (studentStatusFilter) {
        studentStatusFilter.addEventListener('change', () => loadStudents());
    }
    
    if (searchStudent) {
        searchStudent.addEventListener('input', debounce(() => loadStudents(), 500));
    }
}

// Modals
function initializeModals() {
    // Close modals when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    });
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Reports
function generateReport(type) {
    showNotification(`Generating ${type} report...`, 'info');
    
    // Simulate report generation
    setTimeout(() => {
        showNotification(`${type.charAt(0).toUpperCase() + type.slice(1)} report generated successfully!`, 'success');
    }, 2000);
}

// Settings
function saveSettings() {
    const settings = {
        siteName: document.getElementById('site-name').value,
        currency: document.getElementById('currency').value,
        autoApprove: document.getElementById('auto-approve').checked,
        paymentThreshold: document.getElementById('payment-threshold').value,
        notificationEmail: document.getElementById('notification-email').value
    };
    
    // Save settings via API
    showNotification('Settings saved successfully!', 'success');
}

// Utility Functions
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 3000);
}

function exportTransactions() {
    showNotification('Exporting transactions...', 'info');
    
    // Simulate export
    setTimeout(() => {
        showNotification('Transactions exported successfully!', 'success');
    }, 2000);
}

function downloadReceipt(transactionId) {
    showNotification('Downloading receipt...', 'info');
    
    // Simulate download
    setTimeout(() => {
        showNotification('Receipt downloaded successfully!', 'success');
    }, 1500);
}

// Add CSS for notifications
const notificationStyles = `
    .notification {
        position: fixed;
        top: 20px;
        right: 20px;
        background: linear-gradient(135deg, #1e3c72, #2a5298);
        color: white;
        padding: 15px 20px;
        border-radius: 10px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        display: flex;
        align-items: center;
        gap: 10px;
        transform: translateX(400px);
        transition: transform 0.3s ease;
        z-index: 3000;
        max-width: 350px;
    }
    
    .notification.show {
        transform: translateX(0);
    }
    
    .notification-success {
        background: linear-gradient(135deg, #22c55e, #16a34a);
    }
    
    .notification-warning {
        background: linear-gradient(135deg, #f59e0b, #d97706);
    }
    
    .notification-info {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
    }
    
    .notification i {
        font-size: 1.2rem;
    }
    
    .action-buttons {
        display: flex;
        gap: 5px;
    }
    
    .btn-view, .btn-edit, .btn-approve, .btn-reject, .btn-suspend {
        padding: 5px 8px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 0.8rem;
    }
    
    .btn-view {
        background: #3b82f6;
        color: white;
    }
    
    .btn-edit {
        background: #f59e0b;
        color: white;
    }
    
    .btn-approve {
        background: #22c55e;
        color: white;
    }
    
    .btn-reject {
        background: #ef4444;
        color: white;
    }
    
    .btn-suspend {
        background: #6b7280;
        color: white;
    }
    
    .btn-view:hover, .btn-edit:hover, .btn-approve:hover, .btn-reject:hover, .btn-suspend:hover {
        transform: translateY(-2px);
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    
    .transaction-details, .student-details {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    
    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    
    .detail-row label {
        font-weight: 500;
        color: rgba(255,255,255,0.8);
    }
    
    .detail-row span {
        color: white;
    }
    
    .student-header {
        display: flex;
        align-items: center;
        gap: 20px;
        padding: 20px;
        background: rgba(255,255,255,0.1);
        border-radius: 10px;
    }
    
    .student-header .student-avatar {
        width: 60px;
        height: 60px;
        background: linear-gradient(135deg, #fbbf24, #f59e0b);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: white;
    }
    
    .student-header h3 {
        color: white;
        margin-bottom: 5px;
    }
    
    .student-header p {
        color: rgba(255,255,255,0.8);
    }
    
    .modal-actions {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid rgba(255,255,255,0.1);
    }
    
    .btn-download {
        padding: 8px 15px;
        border: none;
        border-radius: 5px;
        background: #3b82f6;
        color: white;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    
    .btn-download:hover {
        transform: translateY(-2px);
        box-shadow: 0 2px 8px rgba(59,130,246,0.3);
    }
`;

// Add styles to head
const styleSheet = document.createElement('style');
styleSheet.textContent = notificationStyles;
document.head.appendChild(styleSheet);
