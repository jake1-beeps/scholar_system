<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $userRole = $_POST['user_role'] ?? '';
    
    if (!$firstName || !$lastName || !$email || !$password || !$userRole) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    // Validate password length
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters long']);
        exit;
    }
    
    // Validate user role
    if (!in_array($userRole, ['admin', 'student'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid user role']);
        exit;
    }
    
    // Check if email already exists
    $existingUser = fetchOne("SELECT id FROM users WHERE email = :email", ['email' => $email]);
    
    if ($existingUser) {
        echo json_encode(['success' => false, 'message' => 'Email is already registered']);
        exit;
    }
    
    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Insert new user
    $result = executeQuery("
        INSERT INTO users (first_name, last_name, email, password, user_role, created_at, updated_at)
        VALUES (:first_name, :last_name, :email, :password, :user_role, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    ", [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'password' => $hashedPassword,
        'user_role' => $userRole
    ]);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'User created successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to create user']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>