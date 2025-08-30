<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    echo "❌ Please <a href='login.php'>login</a> first";
    exit;
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];

echo "<h2>👤 Your Account Information</h2>";
echo "<strong>User ID:</strong> " . $userId . "<br>";
echo "<strong>Name:</strong> " . $userName . "<br>";
echo "<strong>Email:</strong> " . $_SESSION['user_email'] . "<br><br>";

// Check applications for this specific user
$sql = "SELECT a.id, s.title, a.status, a.created_at 
        FROM applications a 
        JOIN scholarships s ON a.scholarship_id = s.id 
        WHERE a.user_id = :user_id 
        ORDER BY a.created_at DESC";

$applications = fetchAll($sql, ['user_id' => $userId]);

echo "<h3>📋 Your Applications:</h3>";

if (empty($applications)) {
    echo "✅ <strong>No applications found - You're a clean new user!</strong><br>";
    echo "<a href='scholarships.php'>Browse Scholarships to Apply</a>";
} else {
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Scholarship</th><th>Status</th><th>Applied Date</th></tr>";
    foreach ($applications as $app) {
        echo "<tr>";
        echo "<td>" . $app['id'] . "</td>";
        echo "<td>" . $app['title'] . "</td>";
        echo "<td>" . $app['status'] . "</td>";
        echo "<td>" . $app['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "<br><br><a href='index.php'>← Back to Home</a>";
?>