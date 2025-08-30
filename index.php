<?php
session_start();
$pageTitle = "Welcome";

require_once 'includes/config.php';
require_once 'includes/db.php';

// Get real statistics from database
$totalStudents = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student'")['count'] ?? 0;
$activeScholarships = fetchOne("SELECT COUNT(*) as count FROM scholarships WHERE status = 'active' AND deadline >= CURDATE()")['count'] ?? 0;
$totalAwardsDistributed = fetchOne("SELECT COALESCE(SUM(s.amount), 0) as total FROM applications a JOIN scholarships s ON a.scholarship_id = s.id WHERE a.status = 'approved'")['total'] ?? 0;
$approvedApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE status = 'approved'")['count'] ?? 0;
$totalApplications = fetchOne("SELECT COUNT(*) as count FROM applications")['count'] ?? 0;
$successRate = $totalApplications > 0 ? round(($approvedApplications / $totalApplications) * 100) : 0;

// Get featured scholarships (2 most recent active ones)
$featuredScholarships = fetchAll("
    SELECT id, title, description, amount, eligible_courses, min_gpa, deadline, requirements
    FROM scholarships 
    WHERE status = 'active' AND deadline >= CURDATE()
    ORDER BY created_at DESC 
    LIMIT 2
") ?? [];

include 'partials/header.php';
?>

<section class="hero">
    <div class="container">
        <h1>Scholarship Management System</h1>
        <p>Empowering students to achieve their academic dreams through accessible scholarship opportunities</p>
        <div style="margin-top: 30px;">
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['user_role'] === 'admin'): ?>
                    <a href="admin/dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                <?php else: ?>
                    <a href="scholarships.php" class="btn btn-primary">Browse Scholarships</a>
                    <a href="user/dashboard.php" class="btn btn-outline">My Dashboard</a>
                <?php endif; ?>
            <?php else: ?>
                <a href="register.php" class="btn btn-primary">Get Started</a>
                <a href="scholarships.php" class="btn btn-outline">Browse Scholarships</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<div class="container">
    <!-- Features Section -->
    <section style="margin: 60px 0;">
        <h2 class="text-center mb-20">Why Choose Our Platform?</h2>
        <div class="row">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <div style="font-size: 3rem; color: #3498db; margin-bottom: 20px;">🎯</div>
                        <h3>Easy Application</h3>
                        <p>Simple and intuitive application process with document upload and progress tracking.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <div style="font-size: 3rem; color: #27ae60; margin-bottom: 20px;">📊</div>
                        <h3>Real-time Tracking</h3>
                        <p>Monitor your application status and receive updates throughout the review process.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <div style="font-size: 3rem; color: #e74c3c; margin-bottom: 20px;">🏆</div>
                        <h3>Multiple Opportunities</h3>
                        <p>Access a wide variety of scholarships tailored to different courses and backgrounds.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section style="margin: 60px 0;">
        <h2 class="text-center mb-20">Our Impact</h2>
        <div class="stats-grid">
            <div class="stat-card" style="--accent-color: #3498db;">
                <div class="stat-number"><?php echo $totalStudents > 0 ? $totalStudents . '+' : '0'; ?></div>
                <div class="stat-label">Students Registered</div>
            </div>
            <div class="stat-card" style="--accent-color: #27ae60;">
                <div class="stat-number"><?php echo $activeScholarships; ?></div>
                <div class="stat-label">Active Scholarships</div>
            </div>
            <div class="stat-card" style="--accent-color: #f39c12;">
                <div class="stat-number">₱<?php echo $totalAwardsDistributed > 0 ? number_format($totalAwardsDistributed) : '0'; ?></div>
                <div class="stat-label">Total Awards Distributed</div>
            </div>
            <div class="stat-card" style="--accent-color: #e74c3c;">
                <div class="stat-number"><?php echo $successRate; ?>%</div>
                <div class="stat-label">Success Rate</div>
            </div>
        </div>
    </section>

    <!-- Featured Scholarships -->
    <section style="margin: 60px 0;">
        <h2 class="text-center mb-20">Featured Scholarships</h2>
        <?php if (empty($featuredScholarships)): ?>
            <div class="text-center" style="padding: 40px; background: #f8f9fa; border-radius: 8px;">
                <h4>No Active Scholarships</h4>
                <p style="color: #666; margin: 15px 0;">There are currently no active scholarships available.</p>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin'): ?>
                    <a href="admin/scholarships.php" class="btn btn-primary">Create Your First Scholarship</a>
                <?php else: ?>
                    <p><small>Check back later for new opportunities!</small></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($featuredScholarships as $index => $scholarship): ?>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h3><?php echo htmlspecialchars($scholarship['title']); ?></h3>
                            </div>
                            <div class="card-body">
                                <p><strong>Amount:</strong> ₱<?php echo number_format($scholarship['amount']); ?></p>
                                <p><strong>Requirements:</strong> GPA <?php echo $scholarship['min_gpa']; ?>+, <?php echo htmlspecialchars($scholarship['eligible_courses']); ?></p>
                                <p><strong>Deadline:</strong> <?php echo date('F j, Y', strtotime($scholarship['deadline'])); ?></p>
                                <p><?php echo htmlspecialchars(substr($scholarship['description'], 0, 120)); ?><?php echo strlen($scholarship['description']) > 120 ? '...' : ''; ?></p>
                            </div>
                            <div class="card-footer">
                                <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student'): ?>
                                    <a href="apply.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-primary">Apply Now</a>
                                <?php elseif (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin'): ?>
                                    <a href="admin/scholarships.php" class="btn btn-primary">Manage</a>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-primary">Login to Apply</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($index === 1) break; // Ensure only 2 scholarships max ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="text-center mt-20">
            <a href="scholarships.php" class="btn btn-primary">View All Scholarships</a>
        </div>
    </section>

    <!-- How It Works -->
    <section style="margin: 60px 0; background: white; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <h2 class="text-center mb-20">How It Works</h2>
        <div class="row">
            <div class="col-md-4 text-center">
                <div style="width: 80px; height: 80px; background: #3498db; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: white; font-size: 2rem; font-weight: bold;">1</div>
                <h4>Create Account</h4>
                <p>Register with your academic and personal information to get started.</p>
            </div>
            <div class="col-md-4 text-center">
                <div style="width: 80px; height: 80px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: white; font-size: 2rem; font-weight: bold;">2</div>
                <h4>Find & Apply</h4>
                <p>Browse available scholarships and submit your applications with required documents.</p>
            </div>
            <div class="col-md-4 text-center">
                <div style="width: 80px; height: 80px; background: #f39c12; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: white; font-size: 2rem; font-weight: bold;">3</div>
                <h4>Track Progress</h4>
                <p>Monitor your application status and receive notifications about decisions.</p>
            </div>
        </div>
    </section>
</div>

<?php include 'partials/footer.php'; ?>