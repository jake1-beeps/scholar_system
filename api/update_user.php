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
    $userId = $_POST['user_id'] ?? null;
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $userRole = $_POST['user_role'] ?? '';
    
    if (!$userId || !$firstName || !$lastName || !$email || !$userRole) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit;
    }
    
    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }
    
    // Validate user role
    if (!in_array($userRole, ['admin', 'student'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid user role']);
        exit;
    }
    
    // Check if email is already taken by another user
    $existingUser = fetchOne("SELECT id FROM users WHERE email = :email AND id != :id", [
        'email' => $email,
        'id' => $userId
    ]);
    
    if ($existingUser) {
        echo json_encode(['success' => false, 'message' => 'Email is already taken by another user']);
        exit;
    }
    
    // Update user
    $result = executeQuery("
        UPDATE users 
        SET first_name = :first_name, last_name = :last_name, email = :email, 
            user_role = :user_role, updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
    ", [
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'user_role' => $userRole,
        'id' => $userId
    ]);
    
    if ($result && $result->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update user or no changes made']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>