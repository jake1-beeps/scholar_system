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

try {
    $reportType = $_GET['type'] ?? '';
    
    if (!$reportType) {
        echo json_encode(['success' => false, 'message' => 'Report type is required']);
        exit;
    }
    
    $data = [];
    $fileName = '';
    
    switch ($reportType) {
        case 'pending_applications':
            $data = fetchAll("
                SELECT a.id, a.first_name, a.last_name, a.email, a.course, a.status, 
                       a.created_at, s.title as scholarship_title, s.amount
                FROM applications a 
                JOIN scholarships s ON a.scholarship_id = s.id 
                WHERE a.status IN ('submitted', 'under_review')
                ORDER BY a.created_at DESC
            ") ?? [];
            $fileName = 'pending_applications_' . date('Y-m-d_H-i-s') . '.pdf';
            break;
            
        case 'recent_approvals':
            $sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));
            $data = fetchAll("
                SELECT a.id, a.first_name, a.last_name, a.email, a.course, 
                       a.updated_at as approved_date, s.title as scholarship_title, s.amount
                FROM applications a 
                JOIN scholarships s ON a.scholarship_id = s.id 
                WHERE a.status = 'approved' AND a.updated_at >= :date
                ORDER BY a.updated_at DESC
            ", ['date' => $sevenDaysAgo]) ?? [];
            $fileName = 'recent_approvals_' . date('Y-m-d_H-i-s') . '.pdf';
            break;
            
        case 'scholarship_stats':
            $data = fetchAll("
                SELECT s.title, s.amount, s.slots, s.deadline,
                       COUNT(a.id) as total_applications,
                       COUNT(CASE WHEN a.status = 'approved' THEN 1 END) as approved,
                       COUNT(CASE WHEN a.status = 'rejected' THEN 1 END) as rejected,
                       COUNT(CASE WHEN a.status IN ('submitted', 'under_review') THEN 1 END) as pending
                FROM scholarships s 
                LEFT JOIN applications a ON s.id = a.scholarship_id
                GROUP BY s.id, s.title, s.amount, s.slots, s.deadline
                ORDER BY total_applications DESC
            ") ?? [];
            $fileName = 'scholarship_stats_' . date('Y-m-d_H-i-s') . '.pdf';
            break;
            
        case 'monthly_summary':
            $firstDayOfMonth = date('Y-m-01');
            $data = [
                'applications' => fetchAll("
                    SELECT DATE(created_at) as date, COUNT(*) as count
                    FROM applications 
                    WHERE created_at >= :date
                    GROUP BY DATE(created_at)
                    ORDER BY date
                ", ['date' => $firstDayOfMonth]) ?? [],
                
                'approvals' => fetchAll("
                    SELECT DATE(updated_at) as date, COUNT(*) as count
                    FROM applications 
                    WHERE status = 'approved' AND updated_at >= :date
                    GROUP BY DATE(updated_at)
                    ORDER BY date
                ", ['date' => $firstDayOfMonth]) ?? [],
                
                'summary' => fetchOne("
                    SELECT 
                        COUNT(*) as total_applications,
                        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved,
                        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected,
                        COUNT(CASE WHEN status IN ('submitted', 'under_review') THEN 1 END) as pending
                    FROM applications 
                    WHERE created_at >= :date
                ", ['date' => $firstDayOfMonth])
            ];
            $fileName = 'monthly_summary_' . date('Y-m-d_H-i-s') . '.pdf';
            break;
            
        case 'user_registrations':
            $thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
            $data = fetchAll("
                SELECT u.id, u.email, u.first_name, u.last_name, u.created_at,
                       COUNT(a.id) as applications_count
                FROM users u 
                LEFT JOIN applications a ON u.id = a.user_id
                WHERE u.user_role = 'student' AND u.created_at >= :date
                GROUP BY u.id, u.email, u.first_name, u.last_name, u.created_at
                ORDER BY u.created_at DESC
            ", ['date' => $thirtyDaysAgo]) ?? [];
            $fileName = 'user_registrations_' . date('Y-m-d_H-i-s') . '.pdf';
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid report type']);
            exit;
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Quick report generated successfully',
        'filename' => $fileName,
        'data' => $data,
        'total_records' => is_array($data) ? (isset($data[0]) ? count($data) : 1) : 0
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>