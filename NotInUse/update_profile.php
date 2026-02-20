<?php
session_start();
include 'conect.php';

// Check if student is logged in
if (!isset($_SESSION['student_id'])) {
    header('Location: users_login.php');
    exit();
}

$student_id = $_SESSION['student_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $date_of_birth = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    $address = trim($_POST['address']);
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);
    
    // Validate input
    if (empty($full_name) || empty($email)) {
        $error = 'Full name and email are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } elseif (!empty($new_password) && $new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } else {
        // Get current student data
        $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $current_student = $stmt->get_result()->fetch_assoc();
        
        // Verify current password if changing password
        if (!empty($new_password) && !password_verify($current_password, $current_student['password'])) {
            $error = 'Current password is incorrect';
        } else {
            // Handle profile picture upload
            $profile_picture = $current_student['profile_picture'];
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
                $file_type = $_FILES['profile_picture']['type'];
                $file_size = $_FILES['profile_picture']['size'];
                $max_size = 5 * 1024 * 1024; // 5MB
                
                if (!in_array($file_type, $allowed_types)) {
                    $error = 'Only JPG, PNG, and GIF files are allowed';
                } elseif ($file_size > $max_size) {
                    $error = 'File size must be less than 5MB';
                } else {
                    $upload_dir = 'uploads/profiles/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                    $file_name = 'student_' . $student_id . '_' . time() . '.' . $file_extension;
                    $file_path = $upload_dir . $file_name;
                    
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $file_path)) {
                        $profile_picture = $file_path;
                    } else {
                        $error = 'Failed to upload profile picture';
                    }
                }
            }
            
            // Update student data
            $update_fields = [];
            $update_values = [];
            $update_types = '';
            
            if (!empty($full_name)) {
                $update_fields[] = "full_name = ?";
                $update_values[] = $full_name;
                $update_types .= 's';
            }
            
            if (!empty($email)) {
                $update_fields[] = "email = ?";
                $update_values[] = $email;
                $update_types .= 's';
            }
            
            if (!empty($phone)) {
                $update_fields[] = "phone = ?";
                $update_values[] = $phone;
                $update_types .= 's';
            }
            
            if (!empty($date_of_birth)) {
                $update_fields[] = "date_of_birth = ?";
                $update_values[] = $date_of_birth;
                $update_types .= 's';
            }
            
            if (!empty($gender)) {
                $update_fields[] = "gender = ?";
                $update_values[] = $gender;
                $update_types .= 's';
            }
            
            if (!empty($address)) {
                $update_fields[] = "address = ?";
                $update_values[] = $address;
                $update_types .= 's';
            }
            
            if (!empty($profile_picture)) {
                $update_fields[] = "profile_picture = ?";
                $update_values[] = $profile_picture;
                $update_types .= 's';
            }
            
            if (!empty($new_password)) {
                $update_fields[] = "password = ?";
                $update_values[] = password_hash($new_password, PASSWORD_DEFAULT);
                $update_types .= 's';
            }
            
            if (!empty($update_fields)) {
                $update_values[] = $student_id;
                $update_types .= 'i';
                
                $update_query = "UPDATE students SET " . implode(', ', $update_fields) . ", updated_at = NOW() WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                
                // Bind parameters
                $update_stmt->bind_param($update_types, ...$update_values);
                
                if ($update_stmt->execute()) {
                    $success = 'Profile updated successfully!';
                } else {
                    $error = 'Failed to update profile. Please try again.';
                }
            }
        }
    }
}

// Get current student data for form pre-filling
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Profile | StudentPay System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
                        <?php if (!empty($student['profile_picture']) && file_exists($student['profile_picture'])): ?>
                            <img src="<?php echo htmlspecialchars($student['profile_picture']); ?>" alt="Profile">
                        <?php else: ?>
                            <i class="fas fa-user"></i>
                        <?php endif; ?>
                    </div>
                    <span><?php echo htmlspecialchars($student['full_name']); ?></span>
                </div>
            </div>
            <ul class="nav-menu">
                <li class="nav-item">
                    <i class="fas fa-wallet"></i>
                    <span>View Balance</span>
                </li>
                <li class="nav-item">
                    <i class="fas fa-history"></i>
                    <span>Track Transactions</span>
                </li>
                <li class="nav-item">
                    <i class="fas fa-credit-card"></i>
                    <span>Make Payment</span>
                </li>
                <li class="nav-item active">
                    <i class="fas fa-user-cog"></i>
                    <span>Update Profile</span>
                </li>
            </ul>
            <div class="sidebar-footer">
                <a href="dashboard.php" class="logout-btn">
                    <i class="fas fa-arrow-left"></i>
                    <span>Back to Dashboard</span>
                </a>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <div class="section active">
                <div class="section-header">
                    <h1><i class="fas fa-user-cog"></i> Update Profile</h1>
                    <p>Manage your personal information and preferences</p>
                </div>

                <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>

                <div class="profile-form-container">
                    <form method="POST" enctype="multipart/form-data" class="profile-form">
                        <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                        
                        <div class="profile-header">
                            <div class="avatar-upload">
                                <div class="current-avatar">
                                    <?php if (!empty($student['profile_picture']) && file_exists($student['profile_picture'])): ?>
                                        <img src="<?php echo htmlspecialchars($student['profile_picture']); ?>" alt="Profile">
                                    <?php else: ?>
                                        <i class="fas fa-user"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="upload-section">
                                    <label for="profile_picture">Change Avatar</label>
                                    <input type="file" id="profile_picture" name="profile_picture" accept="image/*">
                                    <button type="button" class="upload-btn" onclick="document.getElementById('profile_picture').click()">
                                        <i class="fas fa-camera"></i>
                                        Upload Photo
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="full_name">
                                    <i class="fas fa-user"></i>
                                    Full Name
                                </label>
                                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($student['full_name']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="phone">
                                    <i class="fas fa-phone"></i>
                                    Phone Number
                                </label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">
                                    <i class="fas fa-envelope"></i>
                                    Email Address
                                </label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required>
                            </div>

                            <div class="form-group">
                                <label for="date_of_birth">
                                    <i class="fas fa-calendar"></i>
                                    Date of Birth
                                </label>
                                <input type="date" id="date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($student['date_of_birth']); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="gender">
                                    <i class="fas fa-venus-mars"></i>
                                    Gender
                                </label>
                                <select id="gender" name="gender">
                                    <option value="">Select gender</option>
                                    <option value="male" <?php echo $student['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                                    <option value="female" <?php echo $student['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                                    <option value="other" <?php echo $student['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="address">
                                    <i class="fas fa-map-marker-alt"></i>
                                    Address
                                </label>
                                <textarea id="address" name="address" rows="3"><?php echo htmlspecialchars($student['address']); ?></textarea>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="current_password">
                                <i class="fas fa-lock"></i>
                                Current Password
                            </label>
                            <input type="password" id="current_password" name="current_password" placeholder="Enter current password to change password">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_password">
                                    <i class="fas fa-key"></i>
                                    New Password
                                </label>
                                <input type="password" id="new_password" name="new_password" placeholder="Enter new password (optional)">
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">
                                    <i class="fas fa-check"></i>
                                    Confirm New Password
                                </label>
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password">
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="update-btn">
                                <i class="fas fa-save"></i>
                                Update Profile
                            </button>
                            <a href="dashboard.php" class="cancel-btn">
                                <i class="fas fa-times"></i>
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Form validation and interactions
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('.profile-form');
            const inputs = form.querySelectorAll('input, textarea, select');
            const submitBtn = form.querySelector('.update-btn');
            
            // Add floating labels effect
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    if (!this.value) {
                        this.parentElement.classList.remove('focused');
                    }
                });
                
                // Real-time validation
                input.addEventListener('input', function() {
                    if (this.checkValidity()) {
                        this.style.borderColor = '#4caf50';
                    } else {
                        this.style.borderColor = '';
                    }
                });
            });
            
            // Password confirmation validation
            const newPassword = document.getElementById('new_password');
            const confirmPassword = document.getElementById('confirm_password');
            const currentPassword = document.getElementById('current_password');
            
            function validatePasswords() {
                if (newPassword.value && confirmPassword.value) {
                    if (newPassword.value === confirmPassword.value) {
                        confirmPassword.style.borderColor = '#4caf50';
                    } else {
                        confirmPassword.style.borderColor = '#ef4444';
                    }
                }
            }
            
            newPassword.addEventListener('input', validatePasswords);
            confirmPassword.addEventListener('input', validatePasswords);
            
            // Form submission
            form.addEventListener('submit', function(e) {
                // Check if password change requires current password
                if (newPassword.value && !currentPassword.value) {
                    e.preventDefault();
                    alert('Please enter your current password to change password');
                    currentPassword.focus();
                    return;
                }
                
                // Show loading state
                submitBtn.classList.add('loading');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
            });
            
            // File upload preview
            const fileInput = document.getElementById('profile_picture');
            const currentAvatar = document.querySelector('.current-avatar');
            
            fileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        currentAvatar.innerHTML = `<img src="${e.target.result}" alt="Preview">`;
                    };
                    reader.readAsDataURL(this.files[0]);
                }
            });
        });
    </script>

    <style>
        .profile-form-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .avatar-upload {
            display: flex;
            align-items: center;
            gap: 30px;
            justify-content: center;
        }
        
        .current-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border: 4px solid #fbbf24;
        }
        
        .current-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .current-avatar i {
            font-size: 3rem;
            color: #fff;
        }
        
        .upload-section {
            text-align: center;
        }
        
        .upload-btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #fff;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }
        
        .upload-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(251, 191, 36, 0.3);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            color: #fff;
            font-weight: 500;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .form-group label i {
            color: #fbbf24;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px 15px;
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            font-size: 1rem;
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #fbbf24;
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 0 0 3px rgba(251, 191, 36, 0.2);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .update-btn {
            padding: 15px 30px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: #fff;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .update-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(34, 197, 94, 0.3);
        }
        
        .cancel-btn {
            padding: 15px 30px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: transparent;
            color: #fff;
            border-radius: 10px;
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .cancel-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: #fbbf24;
        }
        
        .error-message {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            color: #fff;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideInDown 0.5s ease-out;
        }
        
        .update-btn.loading {
            pointer-events: none;
            opacity: 0.8;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .avatar-upload {
                flex-direction: column;
                gap: 20px;
            }
        }
    </style>
</body>
</html>
