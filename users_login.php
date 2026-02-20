<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Payment Portal | Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSS FILE -->
    <link rel="stylesheet" href="css/users.css">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">

    <!-- Font Awesome (for eye icon) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <form id="ab" action="LOGIN.php" method="post">

        <!-- LOGO SECTION -->
        <div class="logo-section">
            <div class="student-avatar">
                <i class="fas fa-user-graduate"></i>
            </div>
            <h2>StudentPay Portal</h2>
        </div>

        <h1>Welcome Back</h1>

        <?php
        // Display error message if present
        if (isset($_GET['error'])) {
            echo '<div style="background: #ffebee; color: #c62828; padding: 12px; border-radius: 6px; margin-bottom: 20px; border-left: 4px solid #c62828;">
                <i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_GET['error']) . '
            </div>';
        }
        ?>

        <label for="username">Username</label>
        <input type="text" id="username" placeholder="Enter Your Username" required name="username">

        <label for="email">Email Address</label>
        <input type="email" id="email" placeholder="Enter Your Email" required name="email">

        <label for="student_id">Student ID</label>
        <input type="text" id="student_id" placeholder="Enter Your Student ID" required name="student_id">

        <button type="submit">Login</button>

        <div class="admin-access">
            <span>Are you an administrator?</span>
            <a href="admin_login.php" class="admin-btn">
                <i class="fas fa-user-shield"></i>
                Admin Login
            </a>
        </div>

    </form>

    <!-- FORM INTERACTIONS SCRIPT -->
    <script>
        // Enhanced form interactions
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('ab');
            const inputs = form.querySelectorAll('input');
            const button = form.querySelector('button[type="submit"]');
            const adminBtn = form.querySelector('.admin-btn');
            
            // Add floating labels effect and real-time validation
            inputs.forEach(input => {
                const label = input.previousElementSibling;
                if (label && label.tagName === 'LABEL') {
                    // Focus effects
                    input.addEventListener('focus', () => {
                        label.style.color = '#2c5282';
                        label.style.transform = 'translateY(-2px)';
                        input.parentElement.style.transform = 'scale(1.02)';
                    });
                    
                    input.addEventListener('blur', () => {
                        if (!input.value) {
                            label.style.color = '#4a5568';
                            label.style.transform = '';
                        }
                        input.parentElement.style.transform = '';
                    });

                    // Real-time validation
                    input.addEventListener('input', function() {
                        if (this.checkValidity()) {
                            this.style.borderColor = '#48bb78';
                            this.style.boxShadow = '0 0 0 3px rgba(72, 187, 120, 0.1)';
                        } else {
                            this.style.borderColor = '';
                            this.style.boxShadow = '';
                        }
                    });
                }

                // Add typing animation
                input.addEventListener('keypress', function() {
                    this.style.transform = 'scale(1.01)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 100);
                });
            });

            // Form submission with loading state
            form.addEventListener('submit', function(e) {
                // Validate all inputs
                let isValid = true;
                inputs.forEach(input => {
                    if (!input.checkValidity() || !input.value) {
                        isValid = false;
                        input.style.borderColor = '#e53e3e';
                        input.style.boxShadow = '0 0 0 3px rgba(229, 62, 62, 0.1)';
                        
                        setTimeout(() => {
                            input.style.borderColor = '';
                            input.style.boxShadow = '';
                        }, 3000);
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    // Shake animation for form
                    form.style.animation = 'shake 0.5s';
                    setTimeout(() => {
                        form.style.animation = '';
                    }, 500);
                    return false;
                }

                // Add loading state
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';
                button.disabled = true;
                button.style.background = 'linear-gradient(45deg, #718096, #4a5568)';
                
                // Reset button after 5 seconds if form doesn't submit
                setTimeout(() => {
                    if (button.disabled) {
                        button.disabled = false;
                        button.innerHTML = 'Login';
                        button.style.background = '';
                    }
                }, 5000);
            });

            // Admin button hover effects
            adminBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px) scale(1.05)';
            });
            
            adminBtn.addEventListener('mouseleave', function() {
                this.style.transform = '';
            });

            // Add entrance animations
            inputs.forEach((input, index) => {
                input.style.opacity = '0';
                input.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    input.style.transition = 'all 0.5s ease';
                    input.style.opacity = '1';
                    input.style.transform = 'translateY(0)';
                }, 100 * (index + 1));
            });
        });

        // Shake animation for validation errors
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                20%, 40%, 60%, 80% { transform: translateX(5px); }
            }
        `;
        document.head.appendChild(style);
    </script>

</body>
</html>
