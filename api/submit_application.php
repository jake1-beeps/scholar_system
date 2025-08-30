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
    
    // Get form data
    $scholarshipId = (int)($_POST['scholarship_id'] ?? 0);
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $dateOfBirth = $_POST['date_of_birth'] ?? '';
    $course = trim($_POST['course'] ?? '');
    $yearLevel = trim($_POST['year_level'] ?? '');
    $gpa = (float)($_POST['gpa'] ?? 0);
    $school = trim($_POST['school'] ?? '');
    $familyIncome = trim($_POST['family_income'] ?? '');
    $familyMembers = (int)($_POST['family_members'] ?? 0);
    // Validate required fields
    if (!$scholarshipId || empty($firstName) || empty($lastName) || empty($email) || 
        empty($phone) || empty($address) || empty($dateOfBirth) || empty($course) || 
        empty($yearLevel) || $gpa <= 0 || empty($school) || empty($familyIncome) || 
        $familyMembers <= 0) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit;
    }
    
    // Validate scholarship exists and is active
    $scholarship = fetchOne("
        SELECT id, title, min_gpa, deadline, status 
        FROM scholarships 
        WHERE id = :id AND status = 'active' AND deadline >= CURDATE()
    ", ['id' => $scholarshipId]);
    
    if (!$scholarship) {
        echo json_encode(['success' => false, 'message' => 'Scholarship not found or no longer available']);
        exit;
    }
    
    // Check if user already applied for this scholarship
    $existingApplication = fetchOne("
        SELECT id FROM applications 
        WHERE user_id = :user_id AND scholarship_id = :scholarship_id
    ", ['user_id' => $userId, 'scholarship_id' => $scholarshipId]);
    
    if ($existingApplication) {
        echo json_encode(['success' => false, 'message' => 'You have already applied for this scholarship']);
        exit;
    }
    
    // Check GPA requirement
    if ($gpa < $scholarship['min_gpa']) {
        echo json_encode(['success' => false, 'message' => "Your GPA ({$gpa}) does not meet the minimum requirement ({$scholarship['min_gpa']})"]);
        exit;
    }
    
    // Insert application
    $result = executeQuery("
        INSERT INTO applications (
            user_id, scholarship_id, first_name, last_name, email, phone, address, 
            date_of_birth, course, year_level, gpa, school, family_income, 
            family_members, status, created_at, updated_at
        ) VALUES (
            :user_id, :scholarship_id, :first_name, :last_name, :email, :phone, :address,
            :date_of_birth, :course, :year_level, :gpa, :school, :family_income,
            :family_members, 'submitted', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
        )
    ", [
        'user_id' => $userId,
        'scholarship_id' => $scholarshipId,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
        'date_of_birth' => $dateOfBirth,
        'course' => $course,
        'year_level' => $yearLevel,
        'gpa' => $gpa,
        'school' => $school,
        'family_income' => $familyIncome,
        'family_members' => $familyMembers
    ]);
    
    if ($result) {
        $applicationId = getDB()->lastInsertId();
        
        // Handle document uploads
        $uploadedDocs = [];
        $requiredDocs = ['recommendation'];
        $allDocs = $requiredDocs;
        
        foreach ($allDocs as $docType) {
            if (isset($_FILES[$docType]) && $_FILES[$docType]['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES[$docType];
                
                // Validate file
                $allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
                $maxSize = 5 * 1024 * 1024; // 5MB
                
                if (!in_array($file['type'], $allowedTypes)) {
                    continue; // Skip invalid file types
                }
                
                if ($file['size'] > $maxSize) {
                    continue; // Skip files that are too large
                }
                
                // Generate secure filename
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $storedFilename = $applicationId . '_' . $docType . '_' . time() . '.' . $extension;
                $uploadPath = '../uploads/documents/' . $storedFilename;
                
                if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                    // Store in database
                    executeQuery("
                        INSERT INTO application_documents 
                        (application_id, document_type, original_filename, stored_filename, file_size, file_type)
                        VALUES (:app_id, :doc_type, :original, :stored, :size, :type)
                    ", [
                        'app_id' => $applicationId,
                        'doc_type' => $docType,
                        'original' => $file['name'],
                        'stored' => $storedFilename,
                        'size' => $file['size'],
                        'type' => $file['type']
                    ]);
                    
                    $uploadedDocs[] = $docType;
                }
            }
        }
        
        // Check if required document was uploaded
        if (!in_array('recommendation', $uploadedDocs)) {
            echo json_encode(['success' => false, 'message' => 'Recommendation letter is required and must be uploaded']);
            exit;
        }
        
        // Update application with document flags
        $docFlags = [
            'has_recommendation' => in_array('recommendation', $uploadedDocs)
        ];
        
        executeQuery("
            UPDATE applications SET 
                has_recommendation = :has_recommendation
            WHERE id = :id
        ", array_merge($docFlags, ['id' => $applicationId]));
        
        // Create notification for admin
        executeQuery("
            INSERT INTO notifications (user_id, title, message, type, created_at)
            VALUES (
                (SELECT id FROM users WHERE user_role = 'admin' LIMIT 1),
                'New Application Submitted',
                CONCAT(:name, ' has submitted an application for ', :scholarship_title, ' with ', :doc_count, ' documents'),
                'info',
                CURRENT_TIMESTAMP
            )
        ", [
            'name' => $firstName . ' ' . $lastName,
            'scholarship_title' => $scholarship['title'],
            'doc_count' => count($uploadedDocs)
        ]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Application submitted successfully with ' . count($uploadedDocs) . ' documents! You will receive updates via email.',
            'application_id' => $applicationId,
            'uploaded_documents' => $uploadedDocs
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit application. Please try again.']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>