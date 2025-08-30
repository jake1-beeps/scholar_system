<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Start session
session_start();

// Include required files
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    // Get POST data
    $userData = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'phone' => trim($_POST['phone'] ?? ''),
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'course' => $_POST['course'] ?? '',
        'year_level' => $_POST['year_level'] ?? '',
        'gpa' => $_POST['gpa'] ?? '',
        'address' => trim($_POST['address'] ?? ''),
        'family_income' => $_POST['family_income'] ?? '',
        'family_members' => $_POST['family_members'] ?? ''
    ];

    // Validate required fields
    $requiredFields = ['first_name', 'last_name', 'email', 'password', 'phone', 'date_of_birth', 'course', 'year_level', 'gpa', 'address', 'family_income', 'family_members'];
    
    foreach ($requiredFields as $field) {
        if (empty($userData[$field])) {
            echo json_encode([
                'success' => false, 
                'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'
            ]);
            exit;
        }
    }

    // Validate email format
    if (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }

    // Check if email already exists
    $emailCheckSql = "SELECT id FROM users WHERE email = :email";
    if (fetchOne($emailCheckSql, ['email' => $userData['email']])) {
        echo json_encode(['success' => false, 'message' => 'Email already exists']);
        exit;
    }

    // Validate password strength
    if (strlen($userData['password']) < PASSWORD_MIN_LENGTH) {
        echo json_encode([
            'success' => false, 
            'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'
        ]);
        exit;
    }

    // Validate GPA
    $gpa = floatval($userData['gpa']);
    if ($gpa < 0 || $gpa > 4) {
        echo json_encode(['success' => false, 'message' => 'GPA must be between 0.0 and 4.0']);
        exit;
    }

    // Validate family members
    $familyMembers = intval($userData['family_members']);
    if ($familyMembers < 1) {
        echo json_encode(['success' => false, 'message' => 'Family members must be at least 1']);
        exit;
    }

    // Hash password
    $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);
    
    // Set default values
    $userData['role'] = USER_ROLE_STUDENT;
    $userData['status'] = 'active';
    $userData['created_at'] = date('Y-m-d H:i:s');
    $userData['gpa'] = $gpa;
    $userData['family_members'] = $familyMembers;

    // Insert user into database
    $userId = insert('users', $userData);
    
    if ($userId) {
        echo json_encode([
            'success' => true, 
            'message' => 'Registration successful! Please login to continue.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Registration failed. Please try again.']);
    }

} catch (Exception $e) {
    error_log("Registration error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred during registration. Please try again.'
    ]);
}
?>