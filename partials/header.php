<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' : ''; ?>Scholar Management System</title>
    <link rel="stylesheet" href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? '../assets/css/styles.css' : 'assets/css/styles.css'; ?>">
</head>
<body>
<?php
// Start session and include auth if not already included
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
    <nav class="navbar">
        <div class="nav-container">
            <a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? '../index.php' : 'index.php'; ?>" class="nav-brand">🎓 Scholar System</a>
            <ul class="nav-menu">
                <li><a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? '../index.php' : 'index.php'; ?>">Home</a></li>
                <li><a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? '../scholarships.php' : 'scholarships.php'; ?>">Scholarships</a></li>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <li><a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false) ? 'dashboard.php' : 'admin/dashboard.php'; ?>">Admin Dashboard</a></li>
                    <?php else: ?>
                        <li><a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? 'dashboard.php' : 'user/dashboard.php'; ?>">My Dashboard</a></li>
                        <li><a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? 'status.php' : 'user/status.php'; ?>">Application Status</a></li>
                    <?php endif; ?>
                    <li><a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? '../logout.php' : 'logout.php'; ?>">Logout</a></li>
                <?php else: ?>
                    <li><a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? '../login.php' : 'login.php'; ?>">Login</a></li>
                    <li><a href="<?php echo (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/user/') !== false) ? '../register.php' : 'register.php'; ?>">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <main class="main-content">