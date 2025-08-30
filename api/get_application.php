<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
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

$applicationId = $_GET['id'] ?? null;

if (!$applicationId) {
    echo json_encode(['success' => false, 'message' => 'Application ID is required']);
    exit;
}

try {
    $userId = $_SESSION['user_id'];
    $userRole = $_SESSION['user_role'];
    
    // Build query based on user role
    if ($userRole === 'admin') {
        // Admin can see any application
        $sql = "
            SELECT a.*, s.title as scholarship_title, s.amount, u.email as user_email
            FROM applications a
            JOIN scholarships s ON a.scholarship_id = s.id
            JOIN users u ON a.user_id = u.id
            WHERE a.id = :id
        ";
        $params = ['id' => $applicationId];
    } else {
        // Students can only see their own applications
        $sql = "
            SELECT a.*, s.title as scholarship_title, s.amount
            FROM applications a
            JOIN scholarships s ON a.scholarship_id = s.id
            WHERE a.id = :id AND a.user_id = :user_id
        ";
        $params = ['id' => $applicationId, 'user_id' => $userId];
    }
    
    $application = fetchOne($sql, $params);
    
    if ($application) {
        echo json_encode(['success' => true, 'application' => $application]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Application not found']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>