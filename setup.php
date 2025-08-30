<?php
// Simple database setup script
// Run this file once to create the database and tables

require_once 'includes/config.php';

try {
    // Connect to MySQL server (without selecting a database)
    $dsn = "mysql:host=" . DB_HOST . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    // Create database if it doesn't exist
    $pdo->exec("CREATE DATABASE IF NOT EXISTS " . DB_NAME . " CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✅ Database created or already exists<br>";
    
    // Select the database
    $pdo->exec("USE " . DB_NAME);
    
    // Read and execute the SQL file
    $sqlFile = __DIR__ . '/install/database.sql';
    if (file_exists($sqlFile)) {
        $sql = file_get_contents($sqlFile);
        
        // Remove the CREATE DATABASE and USE statements since we already handled them
        $sql = preg_replace('/CREATE DATABASE.*?;/i', '', $sql);
        $sql = preg_replace('/USE.*?;/i', '', $sql);
        
        // Split by semicolon and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^(--|\/\*|SELECT.*status)/i', $statement)) {
                try {
                    $pdo->exec($statement);
                } catch (PDOException $e) {
                    // Ignore "table already exists" errors
                    if (!strpos($e->getMessage(), 'already exists')) {
                        throw $e;
                    }
                }
            }
        }
        
        echo "✅ Database tables created successfully<br>";
        echo "✅ Sample data inserted<br>";
        echo "<br><strong>Setup Complete!</strong><br><br>";
        echo "You can now use the system with these test accounts:<br>";
        echo "• Admin: admin@system.com / admin123<br>";
        echo "• Student: student@test.com / student123<br>";
        echo "<br><a href='index.php'>Go to Home Page</a>";
        
    } else {
        echo "❌ SQL file not found: " . $sqlFile;
    }
    
} catch (PDOException $e) {
    echo "❌ Database setup failed: " . $e->getMessage();
    echo "<br><br>Please check your database configuration in includes/config.php";
}
?>