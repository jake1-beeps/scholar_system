<?php
// Clean database script - removes all sample data for fresh start
require_once 'includes/config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "<h2>🧹 Cleaning Database...</h2>";
    
    // Delete all sample data but keep the admin account
    $pdo->exec("DELETE FROM application_documents");
    echo "✅ Cleared application documents<br>";
    
    $pdo->exec("DELETE FROM application_status_history");
    echo "✅ Cleared application status history<br>";
    
    $pdo->exec("DELETE FROM applications");
    echo "✅ Cleared all applications<br>";
    
    $pdo->exec("DELETE FROM notifications");
    echo "✅ Cleared notifications<br>";
    
    $pdo->exec("DELETE FROM remember_tokens");
    echo "✅ Cleared remember tokens<br>";
    
    // Keep admin but remove sample student
    $pdo->exec("DELETE FROM users WHERE email = 'student@test.com'");
    echo "✅ Removed sample student account<br>";
    
    echo "<br><strong>✨ Database Cleaned Successfully!</strong><br><br>";
    echo "Now you can:<br>";
    echo "• Register as a new user without seeing old applications<br>";
    echo "• Admin login still works: admin@system.com / admin123<br>";
    echo "<br><a href='index.php'>Go to Home Page</a> | <a href='register.php'>Register New Account</a>";
    
} catch (PDOException $e) {
    echo "❌ Error cleaning database: " . $e->getMessage();
}
?>