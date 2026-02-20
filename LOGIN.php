<?php
session_start();

// Get form inputs
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$student_id = isset($_POST['student_id']) ? trim($_POST['student_id']) : '';
$username = isset($_POST['username']) ? trim($_POST['username']) : '';

// Validate inputs
if (empty($email) || empty($student_id) || empty($username)) {
    header("location: users_login.php?error=All fields are required");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "studentpay");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Query student by username, email, and student_id
$stmt = $conn->prepare("SELECT id, student_id, username, email, full_name FROM students WHERE username = ? AND email = ? AND student_id = ?");
$stmt->bind_param("sss", $username, $email, $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $student = $result->fetch_assoc();
    
    // All credentials match - authenticate the student
    // Set session variables
    $_SESSION['student_id'] = $student['id'];
    $_SESSION['student_username'] = $student['username'];
    $_SESSION['student_email'] = $student['email'];
    $_SESSION['student_full_name'] = $student['full_name'];
    $_SESSION['student_sid'] = $student['student_id'];
    
    // Redirect to dashboard
    header("location: dashboard.php");
    exit();
} else {
    header("location: users_login.php?error=Invalid Username, Email, or Student ID");
    exit();
}

$conn->close();
?>

















