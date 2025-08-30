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
    $applicationId = $_POST['application_id'] ?? null;
    $message = trim($_POST['message'] ?? '');
    
    if (!$applicationId || !$message) {
        echo json_encode(['success' => false, 'message' => 'Application ID and message are required']);
        exit;
    }
    
    // Get application details
    $application = fetchOne("
        SELECT a.user_id, a.first_name, a.last_name, s.title as scholarship_title
        FROM applications a
        JOIN scholarships s ON a.scholarship_id = s.id
        WHERE a.id = :id
    ", ['id' => $applicationId]);
    
    if (!$application) {
        echo json_encode(['success' => false, 'message' => 'Application not found']);
        exit;
    }
    
    // Create notification
    $result = executeQuery("
        INSERT INTO notifications (user_id, title, message, type, created_at)
        VALUES (:user_id, :title, :message, 'info', CURRENT_TIMESTAMP)
    ", [
        'user_id' => $application['user_id'],
        'title' => 'Message from Admin - ' . $application['scholarship_title'],
        'message' => $message
    ]);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Notification sent successfully to ' . $application['first_name'] . ' ' . $application['last_name']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send notification']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>