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
    $verified = isset($_POST['verified']) ? (bool)$_POST['verified'] : false;
    
    if (!$applicationId) {
        echo json_encode(['success' => false, 'message' => 'Application ID is required']);
        exit;
    }
    
    // Update document verification status
    $result = executeQuery("
        UPDATE applications 
        SET documents_verified = :verified,
            documents_verified_at = :verified_at,
            documents_verified_by = :verified_by
        WHERE id = :id
    ", [
        'verified' => $verified,
        'verified_at' => $verified ? date('Y-m-d H:i:s') : null,
        'verified_by' => $verified ? $_SESSION['user_id'] : null,
        'id' => $applicationId
    ]);
    
    if ($result && $result->rowCount() > 0) {
        // Get application details for notification
        $application = fetchOne("
            SELECT a.user_id, a.first_name, a.last_name, s.title as scholarship_title
            FROM applications a
            JOIN scholarships s ON a.scholarship_id = s.id
            WHERE a.id = :id
        ", ['id' => $applicationId]);
        
        if ($application) {
            $status = $verified ? 'verified' : 'pending verification';
            $message = "Your documents for {$application['scholarship_title']} have been {$status}.";
            $type = $verified ? 'success' : 'warning';
            
            // Create notification for student
            executeQuery("
                INSERT INTO notifications (user_id, title, message, type, created_at)
                VALUES (:user_id, 'Document Verification Update', :message, :type, CURRENT_TIMESTAMP)
            ", [
                'user_id' => $application['user_id'],
                'message' => $message,
                'type' => $type
            ]);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Document verification status updated successfully',
            'verified' => $verified
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update verification status']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>