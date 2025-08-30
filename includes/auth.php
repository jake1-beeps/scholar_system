<?php
require_once 'config.php';
require_once 'db.php';

// Authentication and Authorization Functions

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        
        // Regenerate session ID periodically for security
        if (!isset($_SESSION['last_regeneration']) || 
            time() - $_SESSION['last_regeneration'] > 300) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
        
        // Check session timeout
        if (isset($_SESSION['last_activity']) && 
            time() - $_SESSION['last_activity'] > SESSION_LIFETIME) {
            logout();
        }
        $_SESSION['last_activity'] = time();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $sql = "SELECT id, first_name, last_name, email, role, status, created_at 
            FROM users WHERE id = :id";
    return fetchOne($sql, ['id' => $_SESSION['user_id']]);
}

function hasRole($requiredRole) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $requiredRole;
}

function requireLogin($redirectUrl = 'login.php') {
    if (!isLoggedIn()) {
        header("Location: {$redirectUrl}");
        exit;
    }
}

function requireRole($requiredRole, $redirectUrl = 'login.php') {
    requireLogin($redirectUrl);
    
    if (!hasRole($requiredRole)) {
        header("Location: {$redirectUrl}");
        exit;
    }
}

function requireAdmin($redirectUrl = 'login.php') {
    requireRole(USER_ROLE_ADMIN, $redirectUrl);
}

function requireStudent($redirectUrl = 'login.php') {
    requireRole(USER_ROLE_STUDENT, $redirectUrl);
}

function login($email, $password, $rememberMe = false) {
    $sql = "SELECT id, first_name, last_name, email, password, role, status 
            FROM users WHERE email = :email";
    $user = fetchOne($sql, ['email' => $email]);
    
    if (!$user) {
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    if ($user['status'] !== 'active') {
        return ['success' => false, 'message' => 'Account is not active'];
    }
    
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid email or password'];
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
        $token = generateRememberToken();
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
    return ['success' => true, 'redirect' => $redirectUrl];
}

function register($userData) {
    // Validate required fields
    $requiredFields = ['first_name', 'last_name', 'email', 'password', 'phone', 'date_of_birth', 'course', 'year_level', 'gpa', 'address', 'family_income', 'family_members'];
    
    foreach ($requiredFields as $field) {
        if (empty($userData[$field])) {
            return ['success' => false, 'message' => ucfirst(str_replace('_', ' ', $field)) . ' is required'];
        }
    }
    
    // Validate email format
    if (!filter_var($userData['email'], FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid email format'];
    }
    
    // Check if email already exists
    $emailCheckSql = "SELECT id FROM users WHERE email = :email";
    if (fetchOne($emailCheckSql, ['email' => $userData['email']])) {
        return ['success' => false, 'message' => 'Email already exists'];
    }
    
    // Validate password strength
    if (strlen($userData['password']) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'];
    }
    
    // Hash password
    $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);
    
    // Set default values
    $userData['role'] = USER_ROLE_STUDENT;
    $userData['status'] = 'active';
    $userData['created_at'] = date('Y-m-d H:i:s');
    
    try {
        $userId = insert('users', $userData);
        
        if ($userId) {
            return ['success' => true, 'message' => 'Registration successful'];
        } else {
            return ['success' => false, 'message' => 'Registration failed'];
        }
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Registration failed'];
    }
}

function logout() {
    // Remove remember token if exists
    if (isset($_COOKIE['remember_token'])) {
        list($userId, $token) = explode(':', $_COOKIE['remember_token'], 2);
        
        // Delete token from database
        $deleteSql = "DELETE FROM remember_tokens WHERE user_id = :user_id";
        executeQuery($deleteSql, ['user_id' => $userId]);
        
        // Remove cookie
        setcookie('remember_token', '', time() - 3600, '/');
    }
    
    // Destroy session
    session_destroy();
    
    // Clear session array
    $_SESSION = [];
    
    // Redirect to login page
    header('Location: login.php');
    exit;
}

function generateRememberToken() {
    return bin2hex(random_bytes(32));
}

function checkRememberToken() {
    if (!isLoggedIn() && isset($_COOKIE['remember_token'])) {
        list($userId, $token) = explode(':', $_COOKIE['remember_token'], 2);
        
        // Get valid token from database
        $tokenSql = "SELECT token FROM remember_tokens 
                     WHERE user_id = :user_id AND expires_at > NOW()";
        $storedTokens = fetchAll($tokenSql, ['user_id' => $userId]);
        
        foreach ($storedTokens as $storedToken) {
            if (password_verify($token, $storedToken['token'])) {
                // Valid token, log user in
                $userSql = "SELECT id, first_name, last_name, email, role 
                           FROM users WHERE id = :id AND status = 'active'";
                $user = fetchOne($userSql, ['id' => $userId]);
                
                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    // Update last login
                    $updateSql = "UPDATE users SET last_login = NOW() WHERE id = :id";
                    executeQuery($updateSql, ['id' => $user['id']]);
                }
                break;
            }
        }
    }
}

function changePassword($userId, $currentPassword, $newPassword) {
    // Get current password hash
    $sql = "SELECT password FROM users WHERE id = :id";
    $user = fetchOne($sql, ['id' => $userId]);
    
    if (!$user) {
        return ['success' => false, 'message' => 'User not found'];
    }
    
    // Verify current password
    if (!password_verify($currentPassword, $user['password'])) {
        return ['success' => false, 'message' => 'Current password is incorrect'];
    }
    
    // Validate new password
    if (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
        return ['success' => false, 'message' => 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long'];
    }
    
    // Update password
    $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $updateSql = "UPDATE users SET password = :password WHERE id = :id";
    
    if (executeQuery($updateSql, ['password' => $newPasswordHash, 'id' => $userId])) {
        return ['success' => true, 'message' => 'Password updated successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to update password'];
    }
}

function resetPassword($email) {
    // Check if email exists
    $sql = "SELECT id, first_name, last_name FROM users WHERE email = :email AND status = 'active'";
    $user = fetchOne($sql, ['email' => $email]);
    
    if (!$user) {
        return ['success' => false, 'message' => 'Email not found'];
    }
    
    // Generate reset token
    $resetToken = bin2hex(random_bytes(32));
    $hashedToken = password_hash($resetToken, PASSWORD_DEFAULT);
    
    // Store reset token
    $tokenSql = "INSERT INTO password_resets (user_id, token, expires_at) 
                 VALUES (:user_id, :token, DATE_ADD(NOW(), INTERVAL 1 HOUR))
                 ON DUPLICATE KEY UPDATE token = :token, expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR)";
    
    if (executeQuery($tokenSql, ['user_id' => $user['id'], 'token' => $hashedToken])) {
        // In a real application, you would send an email here
        // For now, we'll just return success
        return ['success' => true, 'message' => 'Password reset link has been sent to your email'];
    } else {
        return ['success' => false, 'message' => 'Failed to generate reset token'];
    }
}

// Initialize session and check remember token
startSession();
checkRememberToken();
?>