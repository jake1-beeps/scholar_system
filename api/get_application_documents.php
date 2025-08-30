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

$applicationId = $_GET['application_id'] ?? null;

if (!$applicationId) {
    echo json_encode(['success' => false, 'message' => 'Application ID is required']);
    exit;
}

try {
    // Get application info
    $application = fetchOne("
        SELECT a.id, a.first_name, a.last_name, a.email, 
               a.has_recommendation,
               a.documents_verified, a.documents_verified_at, a.documents_verified_by,
               s.title as scholarship_title,
               v.first_name as verified_by_first_name, v.last_name as verified_by_last_name
        FROM applications a 
        JOIN scholarships s ON a.scholarship_id = s.id
        LEFT JOIN users v ON a.documents_verified_by = v.id
        WHERE a.id = :id
    ", ['id' => $applicationId]);
    
    if (!$application) {
        echo json_encode(['success' => false, 'message' => 'Application not found']);
        exit;
    }
    
    // Get all documents for this application
    $documents = fetchAll("
        SELECT id, document_type, original_filename, stored_filename, file_size, file_type, upload_date
        FROM application_documents 
        WHERE application_id = :app_id
        ORDER BY document_type, upload_date DESC
    ", ['app_id' => $applicationId]) ?? [];
    
    // Group documents by type
    $groupedDocuments = [];
    foreach ($documents as $doc) {
        $groupedDocuments[$doc['document_type']][] = $doc;
    }
    
    // Document type labels
    $docLabels = [
        'recommendation' => 'Recommendation Letter'
    ];
    
    echo json_encode([
        'success' => true,
        'application' => $application,
        'documents' => $groupedDocuments,
        'document_labels' => $docLabels,
        'total_documents' => count($documents)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>