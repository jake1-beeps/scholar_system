<?php
// Ultra-simple cleanup script
require_once 'includes/config.php';

$pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);

// Remove all example data in one go
$pdo->exec("DELETE FROM applications");
$pdo->exec("DELETE FROM scholarships");
$pdo->exec("DELETE FROM notifications");
$pdo->exec("DELETE FROM users WHERE email = 'student@test.com'");

echo "✅ DONE! All examples removed.<br>";
echo "<a href='index.php'>Go to Home Page</a>";
?>