<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'scholar_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'Scholar Management System');
define('APP_URL', 'http://localhost/scholar');
define('APP_ENV', 'development'); // development, production

// Security Configuration
define('JWT_SECRET', 'your-secret-key-here');
define('SESSION_LIFETIME', 3600); // 1 hour
define('PASSWORD_MIN_LENGTH', 8);

// File Upload Configuration
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_FILE_TYPES', ['pdf', 'jpg', 'jpeg', 'png']);

// Email Configuration (for notifications)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-email-password');
define('FROM_EMAIL', 'noreply@scholarshipmanagement.com');
define('FROM_NAME', 'Scholarship Management System');

// Pagination Configuration
define('ITEMS_PER_PAGE', 10);

// Status Constants
define('APPLICATION_STATUS_SUBMITTED', 'submitted');
define('APPLICATION_STATUS_UNDER_REVIEW', 'under_review');
define('APPLICATION_STATUS_APPROVED', 'approved');
define('APPLICATION_STATUS_REJECTED', 'rejected');

define('SCHOLARSHIP_STATUS_ACTIVE', 'active');
define('SCHOLARSHIP_STATUS_INACTIVE', 'inactive');
define('SCHOLARSHIP_STATUS_EXPIRED', 'expired');

define('USER_ROLE_STUDENT', 'student');
define('USER_ROLE_ADMIN', 'admin');

// Error Reporting (adjust based on environment)
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Timezone
date_default_timezone_set('America/New_York');
?>