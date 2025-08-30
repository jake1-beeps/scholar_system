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
    $action = $_POST['action'] ?? '';
    $applicationId = $_POST['application_id'] ?? null;
    
    if (!$action || !$applicationId) {
        echo json_encode(['success' => false, 'message' => 'Action and application ID are required']);
        exit;
    }
    
    // Validate action
    if (!in_array($action, ['approve', 'reject', 'review'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        exit;
    }
    
    // Map action to status
    $status = match($action) {
        'approve' => 'approved',
        'reject' => 'rejected',
        'review' => 'under_review'
    };
    
    // Update application status
    $result = executeQuery("
        UPDATE applications 
        SET status = :status, reviewed_by = :reviewed_by, reviewed_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
    ", [
        'status' => $status,
        'reviewed_by' => $_SESSION['user_id'],
        'id' => $applicationId
    ]);
    
    if ($result && $result->rowCount() > 0) {
        // Get application details for notification
        $application = fetchOne("
            SELECT a.*, s.title as scholarship_title, u.first_name, u.last_name
            FROM applications a
            JOIN scholarships s ON a.scholarship_id = s.id
            JOIN users u ON a.user_id = u.id
            WHERE a.id = :id
        ", ['id' => $applicationId]);
        
        if ($application) {
            // Create notification for the student
            $message = match($status) {
                'approved' => "Congratulations! Your application for {$application['scholarship_title']} has been approved.",
                'rejected' => "Your application for {$application['scholarship_title']} was not successful this time.",
                'under_review' => "Your application for {$application['scholarship_title']} is now under review."
            };
            
            $type = match($status) {
                'approved' => 'success',
                'rejected' => 'danger',
                'under_review' => 'info'
            };
            
            executeQuery("
                INSERT INTO notifications (user_id, title, message, type, created_at)
                VALUES (:user_id, :title, :message, :type, CURRENT_TIMESTAMP)
            ", [
                'user_id' => $application['user_id'],
                'title' => 'Application Status Update',
                'message' => $message,
                'type' => $type
            ]);
        }
        
        echo json_encode([
            'success' => true, 
            'message' => "Application {$action}d successfully",
            'status' => $status
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => "Failed to {$action} application"]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>