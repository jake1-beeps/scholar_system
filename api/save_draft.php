<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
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
    $userId = $_SESSION['user_id'];
    $scholarshipId = (int)($_POST['scholarship_id'] ?? 0);
    
    if (!$scholarshipId) {
        echo json_encode(['success' => false, 'message' => 'Scholarship ID is required']);
        exit;
    }
    
    // Convert form data to JSON
    $draftData = json_encode($_POST);
    
    // Check if draft already exists
    $existingDraft = fetchOne("
        SELECT id FROM application_drafts 
        WHERE user_id = :user_id AND scholarship_id = :scholarship_id
    ", ['user_id' => $userId, 'scholarship_id' => $scholarshipId]);
    
    if ($existingDraft) {
        // Update existing draft
        $result = executeQuery("
            UPDATE application_drafts 
            SET draft_data = :draft_data, updated_at = CURRENT_TIMESTAMP
            WHERE user_id = :user_id AND scholarship_id = :scholarship_id
        ", [
            'user_id' => $userId,
            'scholarship_id' => $scholarshipId,
            'draft_data' => $draftData
        ]);
    } else {
        // Create new draft
        $result = executeQuery("
            INSERT INTO application_drafts (user_id, scholarship_id, draft_data, created_at, updated_at)
            VALUES (:user_id, :scholarship_id, :draft_data, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ", [
            'user_id' => $userId,
            'scholarship_id' => $scholarshipId,
            'draft_data' => $draftData
        ]);
    }
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Draft saved successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save draft']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>