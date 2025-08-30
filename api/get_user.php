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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$userId = $_GET['id'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'User ID is required']);
    exit;
}

try {
    $user = fetchOne("
        SELECT id, email, first_name, last_name, user_role, created_at, updated_at
        FROM users 
        WHERE id = :id
    ", ['id' => $userId]);
    
    if ($user) {
        // Get user statistics
        $stats = fetchOne("
            SELECT 
                COUNT(a.id) as applications_count,
                COUNT(CASE WHEN a.status = 'approved' THEN 1 END) as approved_count,
                COUNT(CASE WHEN a.status = 'rejected' THEN 1 END) as rejected_count,
                COUNT(CASE WHEN a.status IN ('submitted', 'under_review') THEN 1 END) as pending_count
            FROM applications a
            WHERE a.user_id = :user_id
        ", ['user_id' => $userId]);
        
        $user['stats'] = $stats;
        
        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>