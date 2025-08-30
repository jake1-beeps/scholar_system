<?php
session_start();
header('Content-Type: application/json');

require_once '../includes/config.php';
require_once '../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$scholarshipId = $_GET['id'] ?? null;

if (!$scholarshipId) {
    echo json_encode(['success' => false, 'message' => 'Scholarship ID is required']);
    exit;
}

try {
    $scholarship = fetchOne("
        SELECT id, title, description, amount, eligible_courses, min_gpa, requirements, deadline, slots, status
        FROM scholarships 
        WHERE id = :id AND status = 'active' AND deadline >= CURDATE()
    ", ['id' => $scholarshipId]);

    if ($scholarship) {
        echo json_encode(['success' => true, 'scholarship' => $scholarship]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Scholarship not found or no longer available']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>