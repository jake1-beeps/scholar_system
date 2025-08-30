<?php
// Remove all example/sample data from the database
require_once 'includes/config.php';

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "<h2>🗑️ Removing All Example Data...</h2>";
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Remove all application-related data
        $pdo->exec("DELETE FROM application_documents");
        echo "✅ Removed example application documents<br>";
        
        $pdo->exec("DELETE FROM application_status_history");
        echo "✅ Removed example application status history<br>";
        
        $pdo->exec("DELETE FROM applications");
        echo "✅ Removed all example applications<br>";
        
        // Remove all notifications
        $pdo->exec("DELETE FROM notifications");
        echo "✅ Removed example notifications<br>";
        
        // Remove sample announcements
        $pdo->exec("DELETE FROM announcements");
        echo "✅ Removed example announcements<br>";
        
        // Remove remember tokens
        $pdo->exec("DELETE FROM remember_tokens");
        echo "✅ Cleared remember tokens<br>";
        
        // Remove password reset tokens
        $pdo->exec("DELETE FROM password_resets");
        echo "✅ Cleared password reset tokens<br>";
        
        // Remove all sample scholarships
        $pdo->exec("DELETE FROM scholarships");
        echo "✅ Removed all example scholarships<br>";
        
        // Remove sample student accounts (keep only admin)
        $pdo->exec("DELETE FROM users WHERE role = 'student'");
        echo "✅ Removed example student accounts<br>";
        
        // Reset auto-increment counters for clean IDs
        $pdo->exec("ALTER TABLE users AUTO_INCREMENT = 2"); // Admin is ID 1
        $pdo->exec("ALTER TABLE scholarships AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE applications AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE notifications AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE announcements AUTO_INCREMENT = 1");
        echo "✅ Reset ID counters<br>";
        
        // Commit transaction
        $pdo->commit();
        
        echo "<br><strong>🎉 All Example Data Removed Successfully!</strong><br><br>";
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h3>✨ Clean System Ready!</h3>";
        echo "<p><strong>What's Left:</strong></p>";
        echo "<ul>";
        echo "<li>✅ Admin account: <code>admin@system.com</code> / <code>admin123</code></li>";
        echo "<li>✅ Empty scholarships table (ready for you to add real ones)</li>";
        echo "<li>✅ Empty applications table (ready for real student applications)</li>";
        echo "<li>✅ All database tables and structure intact</li>";
        echo "</ul>";
        echo "</div>";
        
        echo "<div style='background: #d1ecf1; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h3>🚀 Next Steps:</h3>";
        echo "<ol>";
        echo "<li><strong>Login as Admin:</strong> <a href='login.php'>admin@system.com / admin123</a></li>";
        echo "<li><strong>Create Real Scholarships:</strong> Use Admin Dashboard → Manage Scholarships</li>";
        echo "<li><strong>Students Can Register:</strong> <a href='register.php'>Register new accounts</a></li>";
        echo "<li><strong>Accept Real Applications:</strong> Students can now apply for your scholarships</li>";
        echo "</ol>";
        echo "</div>";
        
        echo "<div style='text-align: center; margin: 30px 0;'>";
        echo "<a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 0 10px;'>🏠 Home Page</a>";
        echo "<a href='login.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 0 10px;'>🔐 Admin Login</a>";
        echo "<a href='register.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 0 10px;'>👤 Student Register</a>";
        echo "</div>";
        
    } catch (Exception $e) {
        $pdo->rollback();
        throw $e;
    }
    
} catch (PDOException $e) {
    echo "❌ Error removing example data: " . $e->getMessage();
    echo "<br><br>Please make sure:";
    echo "<ul>";
    echo "<li>XAMPP/MySQL is running</li>";
    echo "<li>Database exists (run setup.php first if needed)</li>";
    echo "<li>Database credentials are correct in includes/config.php</li>";
    echo "</ul>";
}
?>

<style>
body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    max-width: 800px;
    margin: 0 auto;
    padding: 20px;
    line-height: 1.6;
}
code {
    background: #f8f9fa;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: 'Courier New', monospace;
}
</style>