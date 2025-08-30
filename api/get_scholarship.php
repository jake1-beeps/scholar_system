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

$scholarshipId = $_GET['id'] ?? null;

if (!$scholarshipId) {
    echo json_encode(['success' => false, 'message' => 'Scholarship ID is required']);
    exit;
}

try {
    $scholarship = fetchOne("
        SELECT id, title, description, amount, eligible_courses, min_gpa, deadline, slots, status, requirements
        FROM scholarships 
        WHERE id = :id
    ", ['id' => $scholarshipId]);

    if ($scholarship) {
        echo json_encode(['success' => true, 'scholarship' => $scholarship]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Scholarship not found']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>