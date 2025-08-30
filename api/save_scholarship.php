<?php
session_start();
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors directly, send them in JSON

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
    // Get form data
    $scholarshipId = $_POST['scholarship_id'] ?? null;
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $amount = (int)($_POST['amount'] ?? 0);
    $courses = $_POST['courses'] ?? [];
    $minGpa = (float)($_POST['min_gpa'] ?? 0);
    $deadline = $_POST['deadline'] ?? '';
    $slots = (int)($_POST['slots'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    $requirements = trim($_POST['requirements'] ?? '');

    // Debug: Log received data
    error_log("Scholarship data received: " . print_r($_POST, true));

    // Validate required fields with more specific error messages
    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Title is required']);
        exit;
    }
    if (empty($description)) {
        echo json_encode(['success' => false, 'message' => 'Description is required']);
        exit;
    }
    if ($amount <= 0) {
        echo json_encode(['success' => false, 'message' => 'Amount must be greater than 0']);
        exit;
    }
    if (empty($courses)) {
        echo json_encode(['success' => false, 'message' => 'At least one course must be selected']);
        exit;
    }
    if ($minGpa <= 0) {
        echo json_encode(['success' => false, 'message' => 'Minimum GPA must be greater than 0']);
        exit;
    }
    if (empty($deadline)) {
        echo json_encode(['success' => false, 'message' => 'Deadline is required']);
        exit;
    }
    if ($slots <= 0) {
        echo json_encode(['success' => false, 'message' => 'Slots must be greater than 0']);
        exit;
    }

    // Convert courses array to string
    $eligibleCourses = is_array($courses) ? implode(', ', $courses) : $courses;

    // Validate deadline is in the future
    if (strtotime($deadline) <= time()) {
        echo json_encode(['success' => false, 'message' => 'Deadline must be in the future']);
        exit;
    }

    if ($scholarshipId) {
        // Update existing scholarship
        error_log("Updating scholarship ID: " . $scholarshipId);
        $result = executeQuery("
            UPDATE scholarships 
            SET title = :title, description = :description, amount = :amount, 
                eligible_courses = :eligible_courses, min_gpa = :min_gpa, 
                deadline = :deadline, slots = :slots, status = :status, 
                requirements = :requirements, updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ", [
            'id' => $scholarshipId,
            'title' => $title,
            'description' => $description,
            'amount' => $amount,
            'eligible_courses' => $eligibleCourses,
            'min_gpa' => $minGpa,
            'deadline' => $deadline,
            'slots' => $slots,
            'status' => $status,
            'requirements' => $requirements
        ]);

        if ($result && $result->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Scholarship updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update scholarship - no rows affected']);
        }
    } else {
        // Create new scholarship
        error_log("Creating new scholarship");
        $result = executeQuery("
            INSERT INTO scholarships (title, description, amount, eligible_courses, min_gpa, deadline, slots, status, requirements, created_by, created_at, updated_at)
            VALUES (:title, :description, :amount, :eligible_courses, :min_gpa, :deadline, :slots, :status, :requirements, :created_by, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ", [
            'title' => $title,
            'description' => $description,
            'amount' => $amount,
            'eligible_courses' => $eligibleCourses,
            'min_gpa' => $minGpa,
            'deadline' => $deadline,
            'slots' => $slots,
            'status' => $status,
            'requirements' => $requirements,
            'created_by' => $_SESSION['user_id']
        ]);

        if ($result) {
            $scholarshipId = getDB()->lastInsertId();
            echo json_encode(['success' => true, 'message' => 'Scholarship created successfully', 'id' => $scholarshipId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create scholarship']);
        }
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>