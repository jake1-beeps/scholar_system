<?php
session_start();
$pageTitle = "Application Status";

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

$userId = $_SESSION['user_id'];

// Get real applications for this user with status history
$userApplicationsWithStatus = fetchAll("
    SELECT a.id, a.status, a.created_at,
           s.title as scholarship_title, s.amount, s.description
    FROM applications a 
    JOIN scholarships s ON a.scholarship_id = s.id 
    WHERE a.user_id = :user_id 
    ORDER BY a.created_at DESC
", ['user_id' => $userId]) ?? [];

// Get statistics
$totalApplications = count($userApplicationsWithStatus);
$underReview = count(array_filter($userApplicationsWithStatus, fn($app) => in_array($app['status'], ['submitted', 'under_review'])));
$approved = count(array_filter($userApplicationsWithStatus, fn($app) => $app['status'] === 'approved'));
$rejected = count(array_filter($userApplicationsWithStatus, fn($app) => $app['status'] === 'rejected'));

include '../partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Application Status Tracking</h1>
        <div>
            <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
            <a href="../scholarships.php" class="btn btn-primary">Apply for More</a>
        </div>
    </div>

    <!-- Status Overview -->
    <div class="row" style="margin-bottom: 30px;">
        <div class="col-md-3">
            <div class="stat-card" style="--accent-color: #3498db;">
                <div class="stat-number"><?php echo $totalApplications; ?></div>
                <div class="stat-label">Total Applications</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="--accent-color: #f39c12;">
                <div class="stat-number"><?php echo $underReview; ?></div>
                <div class="stat-label">Under Review</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="--accent-color: #27ae60;">
                <div class="stat-number"><?php echo $approved; ?></div>
                <div class="stat-label">Approved</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="--accent-color: #e74c3c;">
                <div class="stat-number"><?php echo $rejected; ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>
    </div>

    <!-- Application Timeline -->
    <?php if (empty($userApplicationsWithStatus)): ?>
        <div class="card">
            <div class="card-body" style="padding: 60px; text-align: center; color: #666;">
                <h3>No Applications to Track</h3>
                <p style="margin: 20px 0;">You haven't submitted any scholarship applications yet.</p>
                <a href="../scholarships.php" class="btn btn-primary">Browse Available Scholarships</a>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($userApplicationsWithStatus as $index => $app): ?>
        <div class="col-md-12">
            <div class="card" style="margin-bottom: 30px;">
                <div class="card-header">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <h3><?php echo htmlspecialchars($app['scholarship_title']); ?></h3>
                        <div>
                            <?php
                            $badgeClass = match($app['status']) {
                                'submitted' => 'badge-info',
                                'under_review' => 'badge-warning',
                                'approved' => 'badge-success',
                                'rejected' => 'badge-danger',
                                default => 'badge-info'
                            };
                            $statusText = ucwords(str_replace('_', ' ', $app['status']));
                            ?>
                            <span class="badge <?php echo $badgeClass; ?>"><?php echo $statusText; ?></span>
                            <strong style="color: #27ae60; margin-left: 15px;">₱<?php echo number_format($app['amount']); ?></strong>
                        </div>
                    </div>
                    <p style="margin: 10px 0 0 0; color: #666;">Application ID: #<?php echo str_pad($app['id'], 3, '0', STR_PAD_LEFT); ?> | Applied: <?php echo date('M j, Y', strtotime($app['created_at'])); ?></p>
                </div>
                <div class="card-body">
                    <!-- Simple Status Timeline -->
                    <div style="position: relative; padding-left: 30px;">
                        <div style="position: absolute; left: 15px; top: 0; bottom: 0; width: 2px; background: #e0e0e0;"></div>
                        
                        <!-- Step 1 - Always completed -->
                        <div style="position: relative; margin-bottom: 30px;">
                            <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <span style="color: white; font-size: 0.8rem;">✓</span>
                            </div>
                            <div>
                                <strong>Application Submitted</strong>
                                <p style="color: #666; margin: 5px 0;"><?php echo date('M j, Y \a\t g:i A', strtotime($app['created_at'])); ?></p>
                                <p style="color: #666; margin: 0;">Your application has been successfully submitted and is in the review queue.</p>
                            </div>
                        </div>

                        <?php if ($app['status'] === 'submitted'): ?>
                            <!-- Status: Submitted - Document verification pending -->
                            <div style="position: relative;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #17a2b8; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">📄</span>
                                </div>
                                <div>
                                    <strong>Document Verification</strong>
                                    <p style="color: #666; margin: 5px 0;">In Progress</p>
                                    <p style="color: #17a2b8; margin: 0; font-weight: bold;">Your documents are currently being verified by our team.</p>
                                </div>
                            </div>
                        <?php elseif ($app['status'] === 'under_review'): ?>
                            <!-- Status: Under Review -->
                            <div style="position: relative; margin-bottom: 30px;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">✓</span>
                                </div>
                                <div>
                                    <strong>Document Verification</strong>
                                    <p style="color: #666; margin: 5px 0;">Completed</p>
                                    <p style="color: #666; margin: 0;">All submitted documents have been verified and approved.</p>
                                </div>
                            </div>
                            <div style="position: relative;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #f39c12; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">⏳</span>
                                </div>
                                <div>
                                    <strong>Under Review</strong>
                                    <p style="color: #666; margin: 5px 0;">In Progress</p>
                                    <p style="color: #f39c12; margin: 0; font-weight: bold;">Your application is currently being reviewed by the scholarship committee.</p>
                                </div>
                            </div>
                        <?php elseif ($app['status'] === 'approved'): ?>
                            <!-- Status: Approved -->
                            <div style="position: relative; margin-bottom: 30px;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">✓</span>
                                </div>
                                <div>
                                    <strong>Document Verification</strong>
                                    <p style="color: #666; margin: 5px 0;">Completed</p>
                                    <p style="color: #666; margin: 0;">All submitted documents have been verified and approved.</p>
                                </div>
                            </div>
                            <div style="position: relative; margin-bottom: 30px;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">✓</span>
                                </div>
                                <div>
                                    <strong>Review Completed</strong>
                                    <p style="color: #666; margin: 5px 0;">Completed</p>
                                    <p style="color: #666; margin: 0;">Your application has been reviewed by the scholarship committee.</p>
                                </div>
                            </div>
                            <div style="position: relative;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">✓</span>
                                </div>
                                <div>
                                    <strong>Application Approved</strong>
                                    <p style="color: #666; margin: 5px 0;">Completed</p>
                                    <p style="color: #27ae60; margin: 0; font-weight: bold;">🎉 Congratulations! Your scholarship application has been approved.</p>
                                </div>
                            </div>
                        <?php elseif ($app['status'] === 'rejected'): ?>
                            <!-- Status: Rejected -->
                            <div style="position: relative; margin-bottom: 30px;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">✓</span>
                                </div>
                                <div>
                                    <strong>Document Verification</strong>
                                    <p style="color: #666; margin: 5px 0;">Completed</p>
                                    <p style="color: #666; margin: 0;">All submitted documents have been verified.</p>
                                </div>
                            </div>
                            <div style="position: relative; margin-bottom: 30px;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #27ae60; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">✓</span>
                                </div>
                                <div>
                                    <strong>Review Completed</strong>
                                    <p style="color: #666; margin: 5px 0;">Completed</p>
                                    <p style="color: #666; margin: 0;">Your application has been reviewed by the scholarship committee.</p>
                                </div>
                            </div>
                            <div style="position: relative;">
                                <div style="position: absolute; left: -22px; top: 0; width: 20px; height: 20px; background: #dc3545; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <span style="color: white; font-size: 0.8rem;">✕</span>
                                </div>
                                <div>
                                    <strong>Application Decision</strong>
                                    <p style="color: #666; margin: 5px 0;">Completed</p>
                                    <p style="color: #dc3545; margin: 0; font-weight: bold;">Unfortunately, your application was not selected at this time.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                        <button class="btn btn-info" onclick="viewApplication(<?php echo $app['id']; ?>)">View Application</button>
                        <?php if ($app['status'] === 'approved'): ?>
                            <button class="btn btn-success" onclick="downloadCertificate(<?php echo $app['id']; ?>)" style="margin-left: 10px;">Download Certificate</button>
                        <?php elseif ($app['status'] === 'submitted'): ?>
                            <button class="btn btn-warning" onclick="editApplication(<?php echo $app['id']; ?>)" style="margin-left: 10px;">Edit Application</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function viewApplication(applicationId) {
    alert(`Viewing application details for ID: ${applicationId}`);
}

function editApplication(applicationId) {
    if (confirm('This will redirect you to edit your application. Continue?')) {
        window.location.href = `../apply.php?edit=${applicationId}`;
    }
}

function downloadCertificate(applicationId) {
    alert(`Downloading certificate for application ID: ${applicationId}`);
}

// Auto-refresh status every 2 minutes
setInterval(function() {
    console.log('Checking for application status updates...');
    // In real implementation, this would check for status updates
}, 120000); // 2 minutes

// Real-time notifications for status changes
document.addEventListener('DOMContentLoaded', function() {
    console.log('Application status page loaded');
    // In real implementation, this might establish WebSocket connection for real-time updates
});
</script>

<?php include '../partials/footer.php'; ?>