<?php
session_start();
$pageTitle = "Admin Dashboard";

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

// Get real statistics from database
$totalUsers = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student'")['count'] ?? 0;
$activeScholarships = fetchOne("SELECT COUNT(*) as count FROM scholarships WHERE status = 'active' AND deadline >= CURDATE()")['count'] ?? 0;
$pendingApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE status IN ('submitted', 'under_review')")['count'] ?? 0;
$approvedToday = fetchOne("SELECT COUNT(*) as count FROM applications WHERE status = 'approved' AND DATE(updated_at) = CURDATE()")['count'] ?? 0;

// Get recent applications
$recentApplications = fetchAll("
    SELECT a.id, a.first_name, a.last_name, a.email, a.gpa, a.course, a.status, a.created_at,
           s.title as scholarship_title
    FROM applications a 
    JOIN scholarships s ON a.scholarship_id = s.id 
    ORDER BY a.created_at DESC 
    LIMIT 5
") ?? [];

include '../partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Admin Dashboard</h1>
        <div>
            <a href="scholarships.php" class="btn btn-primary">Manage Scholarships</a>
            <a href="applications.php" class="btn btn-success">View Applications</a>
        </div>
    </div>

    <!-- Dashboard Stats -->
    <div class="stats-grid">
        <div class="stat-card" style="--accent-color: #3498db;">
            <div class="stat-number" id="total-users"><?php echo $totalUsers; ?></div>
            <div class="stat-label">Registered Students</div>
        </div>
        <div class="stat-card" style="--accent-color: #27ae60;">
            <div class="stat-number" id="active-scholarships"><?php echo $activeScholarships; ?></div>
            <div class="stat-label">Active Scholarships</div>
        </div>
        <div class="stat-card" style="--accent-color: #f39c12;">
            <div class="stat-number" id="pending-applications"><?php echo $pendingApplications; ?></div>
            <div class="stat-label">Pending Applications</div>
        </div>
        <div class="stat-card" style="--accent-color: #e74c3c;">
            <div class="stat-number" id="approved-today"><?php echo $approvedToday; ?></div>
            <div class="stat-label">Approved Today</div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Applications -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3>Recent Applications</h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($recentApplications)): ?>
                        <div style="padding: 40px; text-align: center; color: #666;">
                            <h4>No Applications Yet</h4>
                            <p>Applications will appear here once students start applying for scholarships.</p>
                            <a href="scholarships.php" class="btn btn-primary">Create Scholarships First</a>
                        </div>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Applicant</th>
                                    <th>Scholarship</th>
                                    <th>Course</th>
                                    <th>GPA</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentApplications as $app): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></strong><br>
                                            <small><?php echo htmlspecialchars($app['email']); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($app['scholarship_title']); ?></td>
                                        <td><?php echo htmlspecialchars($app['course']); ?></td>
                                        <td><?php echo htmlspecialchars($app['gpa']); ?></td>
                                        <td>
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
                                        </td>
                                        <td><?php echo date('Y-m-d', strtotime($app['created_at'])); ?></td>
                                        <td>
                                            <?php if ($app['status'] === 'approved'): ?>
                                                <button class="btn btn-primary" style="padding: 5px 10px; font-size: 0.8rem;" onclick="viewApplication(<?php echo $app['id']; ?>)">View</button>
                                            <?php else: ?>
                                                <button class="btn btn-success" style="padding: 5px 10px; font-size: 0.8rem;" onclick="updateStatus(<?php echo $app['id']; ?>, 'approved')">Approve</button>
                                                <button class="btn btn-danger" style="padding: 5px 10px; font-size: 0.8rem;" onclick="updateStatus(<?php echo $app['id']; ?>, 'rejected')">Reject</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                <div class="card-footer text-center">
                    <a href="applications.php" class="btn btn-primary">View All Applications</a>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <a href="scholarships.php" class="btn btn-primary">
                            📚 Manage Scholarships
                        </a>
                        <a href="applications.php" class="btn btn-success">
                            📝 Review Applications
                        </a>
                        <a href="users.php" class="btn btn-info">
                            👥 Manage Users
                        </a>
                        <a href="reports.php" class="btn btn-warning">
                            📊 Generate Reports
                        </a>
                        <button class="btn btn-outline" onclick="showAnnouncementModal()">
                            📢 Post Announcement
                        </button>
                    </div>
                </div>
            </div>

            <!-- System Status -->
            <div class="card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3>System Status</h3>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 15px;">
                        <strong>Server Status:</strong>
                        <span class="badge badge-success">Online</span>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <strong>Database:</strong>
                        <span class="badge badge-success">Connected</span>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <strong>Last Backup:</strong>
                        <span style="color: #666;">2024-01-15 03:00 AM</span>
                    </div>
                    <div>
                        <strong>Disk Usage:</strong>
                        <div style="background: #f0f0f0; border-radius: 10px; height: 20px; margin-top: 5px;">
                            <div style="background: #27ae60; width: 65%; height: 100%; border-radius: 10px;"></div>
                        </div>
                        <small style="color: #666;">65% used</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Application Status Chart -->
    <div class="card" style="margin-top: 30px;">
        <div class="card-header">
            <h3>Application Status Overview</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 text-center">
                    <div style="font-size: 2rem; color: #3498db; margin-bottom: 10px;">📋</div>
                    <div class="stat-number" style="font-size: 1.5rem;">156</div>
                    <div class="stat-label">Total Applications</div>
                </div>
                <div class="col-md-3 text-center">
                    <div style="font-size: 2rem; color: #f39c12; margin-bottom: 10px;">⏳</div>
                    <div class="stat-number" style="font-size: 1.5rem;">38</div>
                    <div class="stat-label">Under Review</div>
                </div>
                <div class="col-md-3 text-center">
                    <div style="font-size: 2rem; color: #27ae60; margin-bottom: 10px;">✅</div>
                    <div class="stat-number" style="font-size: 1.5rem;">89</div>
                    <div class="stat-label">Approved</div>
                </div>
                <div class="col-md-3 text-center">
                    <div style="font-size: 2rem; color: #e74c3c; margin-bottom: 10px;">❌</div>
                    <div class="stat-number" style="font-size: 1.5rem;">29</div>
                    <div class="stat-label">Rejected</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Announcement Modal -->
<div id="announcementModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);">
    <div style="background-color: white; margin: 10% auto; padding: 0; border-radius: 8px; width: 500px; max-width: 90%;">
        <div class="card-header">
            <h3>Post Announcement</h3>
            <button class="modal-close" style="float: right; background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 20px;">
            <form id="announcementForm">
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Message *</label>
                    <textarea name="message" class="form-control" rows="4" required></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-control form-select">
                        <option value="normal">Normal</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>
                <div style="text-align: right; margin-top: 20px;">
                    <button type="button" class="btn btn-outline modal-close">Cancel</button>
                    <button type="submit" class="btn btn-primary">Post Announcement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Update application status
function updateStatus(applicationId, status) {
    if (confirm(`Are you sure you want to ${status} this application?`)) {
        // Simulate API call
        const app = new ScholarApp();
        app.showAlert(`Application ${status} successfully!`, 'success');
        
        // Update UI
        const row = document.querySelector(`tr[data-application-id="${applicationId}"]`);
        if (row) {
            const statusCell = row.querySelector('.badge');
            statusCell.className = `badge badge-${status === 'approved' ? 'success' : 'danger'}`;
            statusCell.textContent = status.charAt(0).toUpperCase() + status.slice(1);
        }
    }
}

// View application details
function viewApplication(applicationId) {
    // This would typically open a detailed view
    alert(`Viewing application details for ID: ${applicationId}`);
}

// Show announcement modal
function showAnnouncementModal() {
    document.getElementById('announcementModal').style.display = 'block';
}

// Handle announcement form submission
document.getElementById('announcementForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    
    submitBtn.textContent = 'Posting...';
    submitBtn.disabled = true;
    
    try {
        // Simulate API call
        await new Promise(resolve => setTimeout(resolve, 1000));
        
        const app = new ScholarApp();
        app.showAlert('Announcement posted successfully!', 'success');
        
        // Close modal and reset form
        document.getElementById('announcementModal').style.display = 'none';
        this.reset();
    } catch (error) {
        const app = new ScholarApp();
        app.showAlert('Failed to post announcement', 'danger');
    } finally {
        submitBtn.textContent = 'Post Announcement';
        submitBtn.disabled = false;
    }
});

// Auto-refresh stats every 30 seconds
setInterval(function() {
    // This would typically fetch updated stats from the server
    console.log('Refreshing dashboard stats...');
}, 30000);
</script>

<?php include '../partials/footer.php'; ?>