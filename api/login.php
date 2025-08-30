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
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rememberMe = isset($_POST['remember_me']) && $_POST['remember_me'] === 'on';

    // Validate required fields
    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Email and password are required']);
        exit;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        exit;
    }

    // Get user from database
    $sql = "SELECT id, first_name, last_name, email, password, role, status 
            FROM users WHERE email = :email";
    $user = fetchOne($sql, ['email' => $email]);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        exit;
    }
    
    if ($user['status'] !== 'active') {
        echo json_encode(['success' => false, 'message' => 'Account is not active']);
        exit;
    }
    
    if (!password_verify($password, $user['password'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
        exit;
    }
    
    // Set session variables
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
    
    // Update last login
    $updateSql = "UPDATE users SET last_login = NOW() WHERE id = :id";
    executeQuery($updateSql, ['id' => $user['id']]);
    
    // Set remember me cookie if requested
    if ($rememberMe) {
        $token = bin2hex(random_bytes(32));
        $hashedToken = password_hash($token, PASSWORD_DEFAULT);
        
        // Store token in database
        $tokenSql = "INSERT INTO remember_tokens (user_id, token, expires_at) 
                     VALUES (:user_id, :token, DATE_ADD(NOW(), INTERVAL 30 DAY))";
        executeQuery($tokenSql, [
            'user_id' => $user['id'],
            'token' => $hashedToken
        ]);
        
        // Set cookie
        setcookie('remember_token', $user['id'] . ':' . $token, time() + (30 * 24 * 60 * 60), '/');
    }
    
    $redirectUrl = $user['role'] === USER_ROLE_ADMIN ? 'admin/dashboard.php' : 'user/dashboard.php';
    
    echo json_encode([
        'success' => true, 
        'message' => 'Login successful',
        'redirect' => $redirectUrl
    ]);

} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'An error occurred during login. Please try again.'
    ]);
}
?>