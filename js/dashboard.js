function showSection(sectionId) {
    // Remove active class from all sections and nav items
    let sections = document.querySelectorAll('.section');
    let navItems = document.querySelectorAll('.nav-item');

    sections.forEach(section => {
        section.classList.remove('active');
    });

    navItems.forEach(item => {
        item.classList.remove('active');
    });

    // Add active class to selected section and corresponding nav item
    document.getElementById(sectionId).classList.add('active');

    // Find and activate the corresponding nav item
    navItems.forEach(item => {
        if (item.getAttribute('onclick').includes(sectionId)) {
            item.classList.add('active');
        }
    });
}

// Add smooth scroll behavior
document.addEventListener('DOMContentLoaded', function () {
    // Animate elements on page load
    const animateElements = document.querySelectorAll('.balance-card, .action-card, .transaction-item');
    animateElements.forEach((el, index) => {
        el.style.animationDelay = `${index * 0.1}s`;
    });

    // Add hover effects for action cards
    const actionCards = document.querySelectorAll('.action-card');
    actionCards.forEach(card => {
        card.addEventListener('click', function () {
            // Add ripple effect
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = '';
            }, 150);
        });
    });

    // File upload enhancement
    const fileInput = document.getElementById('receipt');
    const fileLabel = document.querySelector('.file-label span');

    if (fileInput && fileLabel) {
        fileInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                const fileName = this.files[0].name;
                fileLabel.textContent = fileName.length > 20 ? fileName.substring(0, 20) + '...' : fileName;
                fileLabel.style.color = '#ffd700';
            }
        });
    }

    // Filter tabs functionality
    const filterBtns = document.querySelectorAll('.filter-btn');
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            // Add filter animation
            const transactions = document.querySelectorAll('.transaction-item');
            transactions.forEach((transaction, index) => {
                transaction.style.opacity = '0';
                transaction.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    transaction.style.opacity = '';
                    transaction.style.transform = '';
                }, index * 100);
            });
        });
    });

    // Form validation enhancement
    const form = document.querySelector('.payment-form');
    if (form) {
        form.addEventListener('submit', function (e) {
            const submitBtn = this.querySelector('.submit-btn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;

            // Reset button after 3 seconds (in case of network issues)
            setTimeout(() => {
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Submit Payment';
                submitBtn.disabled = false;
            }, 3000);
        });
    }

    // Add smooth transitions for all interactive elements
    const interactiveElements = document.querySelectorAll('button, .nav-item, .action-card, .transaction-item');
    interactiveElements.forEach(el => {
        el.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
    });
});

// Handle file selection for payment form
function handleFileSelect(event) {
    const file = event.target.files[0];
    const fileNameDiv = document.getElementById('fileName');
    const uploadPlaceholder = document.getElementById('uploadPlaceholder');
    
    if (file) {
        const maxSize = 5 * 1024 * 1024; // 5MB
        const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
        
        if (!allowedTypes.includes(file.type)) {
            fileNameDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Invalid file type. Only JPG, PNG, and PDF are allowed.';
            fileNameDiv.style.background = '#ffebee';
            fileNameDiv.style.color = '#c62828';
            fileNameDiv.classList.add('show');
            event.target.value = '';
            return;
        }
        
        if (file.size > maxSize) {
            fileNameDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> File size must be less than 5MB.';
            fileNameDiv.style.background = '#ffebee';
            fileNameDiv.style.color = '#c62828';
            fileNameDiv.classList.add('show');
            event.target.value = '';
            return;
        }
        
        fileNameDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + file.name + ' (' + (file.size / 1024).toFixed(2) + ' KB)';
        fileNameDiv.style.background = '#e8f5e9';
        fileNameDiv.style.color = '#2e7d32';
        fileNameDiv.classList.add('show');
        uploadPlaceholder.style.display = 'none';
    }
}

// Form submission handler
document.addEventListener('DOMContentLoaded', function() {
    const paymentForm = document.getElementById('paymentForm');
    const submitBtn = document.getElementById('submitBtn');
    const resetBtn = document.getElementById('resetBtn');
    
    if (paymentForm && submitBtn) {
        paymentForm.addEventListener('submit', function(e) {
            // Validate form
            const amount = document.getElementById('amount').value;
            const paymentMethod = document.getElementById('payment_method').value;
            
            if (!amount || amount <= 0) {
                e.preventDefault();
                alert('Please enter a valid amount');
                return false;
            }
            
            if (!paymentMethod) {
                e.preventDefault();
                alert('Please select a payment method');
                return false;
            }
            
            // Add loading state to button
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Processing...</span>';
            
            // Reset button after 5 seconds if form doesn't submit
            setTimeout(() => {
                if (submitBtn.disabled) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> <span>Submit Payment</span>';
                }
            }, 5000);
        });
    }
    
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            // Clear file upload display
            const fileNameDiv = document.getElementById('fileName');
            const uploadPlaceholder = document.getElementById('uploadPlaceholder');
            const fileInput = document.getElementById('receipt');
            
            fileNameDiv.classList.remove('show');
            fileNameDiv.innerHTML = '';
            uploadPlaceholder.style.display = 'flex';
            
            if (fileInput) {
                fileInput.value = '';
            }
        });
    }
});