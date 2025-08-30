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

$scholarshipId = $_POST['scholarship_id'] ?? null;
$newStatus = $_POST['status'] ?? null;

if (!$scholarshipId || !$newStatus) {
    echo json_encode(['success' => false, 'message' => 'Scholarship ID and status are required']);
    exit;
}

// Validate status
if (!in_array($newStatus, ['active', 'inactive', 'expired'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $result = executeQuery("
        UPDATE scholarships 
        SET status = :status, updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
    ", [
        'id' => $scholarshipId,
        'status' => $newStatus
    ]);

    if ($result && $result->rowCount() > 0) {
        $actionText = $newStatus === 'active' ? 'activated' : ($newStatus === 'inactive' ? 'deactivated' : 'marked as expired');
        echo json_encode(['success' => true, 'message' => "Scholarship {$actionText} successfully"]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update scholarship status']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>