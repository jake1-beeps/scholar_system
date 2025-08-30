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
    $reportType = $_POST['report_type'] ?? '';
    $format = $_POST['format'] ?? '';
    $dateFrom = $_POST['date_from'] ?? '';
    $dateTo = $_POST['date_to'] ?? '';
    $scholarshipFilter = $_POST['scholarship_filter'] ?? '';
    $courseFilter = $_POST['course_filter'] ?? '';
    
    if (!$reportType || !$format) {
        echo json_encode(['success' => false, 'message' => 'Report type and format are required']);
        exit;
    }
    
    // Build base query based on report type
    $query = '';
    $params = [];
    
    switch ($reportType) {
        case 'applications':
            $query = "
                SELECT a.id, a.first_name, a.last_name, a.email, a.course, a.year_level, 
                       a.gpa, a.status, a.created_at, s.title as scholarship_title, 
                       s.amount, u.email as reviewed_by_email
                FROM applications a 
                JOIN scholarships s ON a.scholarship_id = s.id 
                LEFT JOIN users u ON a.reviewed_by = u.id
            ";
            break;
            
        case 'approved_scholars':
            $query = "
                SELECT a.id, a.first_name, a.last_name, a.email, a.course, a.year_level, 
                       a.gpa, a.updated_at as approved_date, s.title as scholarship_title, 
                       s.amount, u.email as reviewed_by_email
                FROM applications a 
                JOIN scholarships s ON a.scholarship_id = s.id 
                LEFT JOIN users u ON a.reviewed_by = u.id
                WHERE a.status = 'approved'
            ";
            break;
            
        case 'rejected_applications':
            $query = "
                SELECT a.id, a.first_name, a.last_name, a.email, a.course, a.year_level, 
                       a.gpa, a.updated_at as rejected_date, s.title as scholarship_title, 
                       s.amount, u.email as reviewed_by_email
                FROM applications a 
                JOIN scholarships s ON a.scholarship_id = s.id 
                LEFT JOIN users u ON a.reviewed_by = u.id
                WHERE a.status = 'rejected'
            ";
            break;
            
        case 'scholarship_summary':
            $query = "
                SELECT s.id, s.title, s.amount, s.deadline, s.slots, s.status,
                       COUNT(a.id) as total_applications,
                       COUNT(CASE WHEN a.status = 'approved' THEN 1 END) as approved_count,
                       COUNT(CASE WHEN a.status = 'rejected' THEN 1 END) as rejected_count,
                       COUNT(CASE WHEN a.status IN ('submitted', 'under_review') THEN 1 END) as pending_count
                FROM scholarships s 
                LEFT JOIN applications a ON s.id = a.scholarship_id
                GROUP BY s.id, s.title, s.amount, s.deadline, s.slots, s.status
            ";
            break;
            
        case 'user_statistics':
            $query = "
                SELECT u.id, u.email, u.first_name, u.last_name, u.user_role, u.created_at,
                       COUNT(a.id) as applications_count,
                       COUNT(CASE WHEN a.status = 'approved' THEN 1 END) as approved_count
                FROM users u 
                LEFT JOIN applications a ON u.id = a.user_id
                WHERE u.user_role = 'student'
                GROUP BY u.id, u.email, u.first_name, u.last_name, u.user_role, u.created_at
            ";
            break;
            
        case 'financial_report':
            $query = "
                SELECT s.title as scholarship_title, s.amount, 
                       COUNT(CASE WHEN a.status = 'approved' THEN 1 END) as approved_count,
                       (s.amount * COUNT(CASE WHEN a.status = 'approved' THEN 1 END)) as total_distributed,
                       COUNT(CASE WHEN a.status IN ('submitted', 'under_review') THEN 1 END) as pending_count,
                       (s.amount * COUNT(CASE WHEN a.status IN ('submitted', 'under_review') THEN 1 END)) as potential_commitment
                FROM scholarships s 
                LEFT JOIN applications a ON s.id = a.scholarship_id
                GROUP BY s.id, s.title, s.amount
            ";
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid report type']);
            exit;
    }
    
    // Add filters
    $whereConditions = [];
    
    if ($dateFrom) {
        $whereConditions[] = "a.created_at >= :date_from";
        $params['date_from'] = $dateFrom;
    }
    
    if ($dateTo) {
        $whereConditions[] = "a.created_at <= :date_to";
        $params['date_to'] = $dateTo . ' 23:59:59';
    }
    
    if ($scholarshipFilter) {
        $whereConditions[] = "s.id = :scholarship_id";
        $params['scholarship_id'] = $scholarshipFilter;
    }
    
    if ($courseFilter && in_array($reportType, ['applications', 'approved_scholars', 'rejected_applications'])) {
        $whereConditions[] = "a.course = :course";
        $params['course'] = $courseFilter;
    }
    
    // Add WHERE clause if we have conditions
    if (!empty($whereConditions)) {
        if (strpos($query, 'WHERE') !== false) {
            $query .= " AND " . implode(' AND ', $whereConditions);
        } else {
            $query .= " WHERE " . implode(' AND ', $whereConditions);
        }
    }
    
    // Add ORDER BY
    if ($reportType === 'applications' || $reportType === 'approved_scholars' || $reportType === 'rejected_applications') {
        $query .= " ORDER BY a.created_at DESC";
    } elseif ($reportType === 'scholarship_summary') {
        $query .= " ORDER BY total_applications DESC";
    } elseif ($reportType === 'user_statistics') {
        $query .= " ORDER BY applications_count DESC";
    } elseif ($reportType === 'financial_report') {
        $query .= " ORDER BY total_distributed DESC";
    }
    
    // Execute query
    $data = fetchAll($query, $params) ?? [];
    
    // Generate filename
    $fileName = $reportType . '_' . date('Y-m-d_H-i-s') . '.' . $format;
    
    // For now, we'll return the data and filename
    // In a real implementation, you would generate actual files here
    echo json_encode([
        'success' => true,
        'message' => 'Report generated successfully',
        'filename' => $fileName,
        'data' => $data,
        'total_records' => count($data)
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>