<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(401);
    echo 'Unauthorized access';
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

$documentId = $_GET['id'] ?? null;

if (!$documentId) {
    http_response_code(400);
    echo 'Document ID is required';
    exit;
}

try {
    // Get document info
    $document = fetchOne("
        SELECT ad.id, ad.application_id, ad.document_type, ad.original_filename, ad.stored_filename, 
               ad.file_size, ad.file_type,
               a.first_name, a.last_name, s.title as scholarship_title
        FROM application_documents ad
        JOIN applications a ON ad.application_id = a.id
        JOIN scholarships s ON a.scholarship_id = s.id
        WHERE ad.id = :id
    ", ['id' => $documentId]);
    
    if (!$document) {
        http_response_code(404);
        echo 'Document not found';
        exit;
    }
    
    $filePath = '../uploads/documents/' . $document['stored_filename'];
    
    if (!file_exists($filePath)) {
        http_response_code(404);
        echo 'File not found on server';
        exit;
    }
    
    // Set appropriate headers
    header('Content-Type: ' . $document['file_type']);
    header('Content-Length: ' . $document['file_size']);
    header('Content-Disposition: inline; filename="' . $document['original_filename'] . '"');
    header('Cache-Control: private, max-age=3600');
    
    // Output file
    readfile($filePath);
    
} catch (Exception $e) {
    http_response_code(500);
    echo 'Server error: ' . $e->getMessage();
}
?>