<?php
session_start();
$pageTitle = "Student Dashboard";

// Check if user is logged in and is student
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

$userId = $_SESSION['user_id'];

// Get real statistics for this user
$totalApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE user_id = :user_id", ['user_id' => $userId])['count'] ?? 0;
$approvedApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE user_id = :user_id AND status = 'approved'", ['user_id' => $userId])['count'] ?? 0;
$pendingApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE user_id = :user_id AND status IN ('submitted', 'under_review')", ['user_id' => $userId])['count'] ?? 0;
$totalAwards = fetchOne("SELECT COALESCE(SUM(s.amount), 0) as total FROM applications a JOIN scholarships s ON a.scholarship_id = s.id WHERE a.user_id = :user_id AND a.status = 'approved'", ['user_id' => $userId])['total'] ?? 0;

// Get user's applications
$userApplications = fetchAll("
    SELECT a.id, a.status, a.created_at,
           s.title as scholarship_title, s.amount, s.description
    FROM applications a 
    JOIN scholarships s ON a.scholarship_id = s.id 
    WHERE a.user_id = :user_id 
    ORDER BY a.created_at DESC 
    LIMIT 5
", ['user_id' => $userId]) ?? [];

// Get user profile info
$userProfile = fetchOne("SELECT first_name, last_name, email, phone, course, year_level, gpa, created_at FROM users WHERE id = :user_id", ['user_id' => $userId]);

// Get recent notifications for this user
$recentNotifications = fetchAll("
    SELECT title, message, type, created_at 
    FROM notifications 
    WHERE user_id = :user_id 
    ORDER BY created_at DESC 
    LIMIT 3
", ['user_id' => $userId]) ?? [];

// Get upcoming deadlines (scholarships closing soon that user hasn't applied to)
$upcomingDeadlines = fetchAll("
    SELECT s.id, s.title, s.deadline, s.amount,
           DATEDIFF(s.deadline, CURDATE()) as days_left
    FROM scholarships s
    LEFT JOIN applications a ON s.id = a.scholarship_id AND a.user_id = :user_id
    WHERE s.status = 'active' 
    AND s.deadline >= CURDATE() 
    AND s.deadline <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    AND a.id IS NULL
    ORDER BY s.deadline ASC
    LIMIT 3
", ['user_id' => $userId]) ?? [];

include '../partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Welcome, <?php echo $_SESSION['user_name'] ?? 'Student'; ?>!</h1>
        <div>
            <a href="../scholarships.php" class="btn btn-primary">Browse Scholarships</a>
            <a href="status.php" class="btn btn-success">Application Status</a>
        </div>
    </div>

    <!-- Dashboard Stats -->
    <div class="stats-grid">
        <div class="stat-card" style="--accent-color: #3498db;">
            <div class="stat-number" id="total-applications"><?php echo $totalApplications; ?></div>
            <div class="stat-label">Applications Submitted</div>
        </div>
        <div class="stat-card" style="--accent-color: #27ae60;">
            <div class="stat-number" id="approved-applications"><?php echo $approvedApplications; ?></div>
            <div class="stat-label">Approved</div>
        </div>
        <div class="stat-card" style="--accent-color: #f39c12;">
            <div class="stat-number" id="pending-applications"><?php echo $pendingApplications; ?></div>
            <div class="stat-label">Under Review</div>
        </div>
        <div class="stat-card" style="--accent-color: #e74c3c;">
            <div class="stat-number" id="total-awards">₱<?php echo number_format($totalAwards); ?></div>
            <div class="stat-label">Total Awards</div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Applications -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3>Your Applications</h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php if (empty($userApplications)): ?>
                        <div style="padding: 40px; text-align: center; color: #666;">
                            <h4>No Applications Yet</h4>
                            <p>You haven't applied for any scholarships yet. Browse available scholarships to get started!</p>
                            <a href="../scholarships.php" class="btn btn-primary">Browse Scholarships</a>
                        </div>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Scholarship</th>
                                    <th>Amount</th>
                                    <th>Applied Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($userApplications as $app): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($app['scholarship_title']); ?></strong><br>
                                            <small style="color: #666;"><?php echo htmlspecialchars(substr($app['description'], 0, 50)) . '...'; ?></small>
                                        </td>
                                        <td><strong style="color: #27ae60;">₱<?php echo number_format($app['amount']); ?></strong></td>
                                        <td><?php echo date('Y-m-d', strtotime($app['created_at'])); ?></td>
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
                                        <td>
                                            <button class="btn btn-info" style="padding: 5px 10px; font-size: 0.8rem;" onclick="viewApplication(<?php echo $app['id']; ?>)">View Details</button>
                                            <?php if ($app['status'] === 'approved'): ?>
                                                <button class="btn btn-success" style="padding: 5px 10px; font-size: 0.8rem;" onclick="downloadCertificate(<?php echo $app['id']; ?>)">Certificate</button>
                                            <?php elseif ($app['status'] === 'submitted'): ?>
                                                <button class="btn btn-warning" style="padding: 5px 10px; font-size: 0.8rem;" onclick="editApplication(<?php echo $app['id']; ?>)">Edit</button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
                <div class="card-footer text-center">
                    <a href="../scholarships.php" class="btn btn-primary">Apply for More Scholarships</a>
                </div>
            </div>
        </div>

        <!-- Profile & Quick Actions -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3>Profile Information</h3>
                </div>
                <div class="card-body">
                    <div style="text-center; margin-bottom: 20px;">
                        <div style="width: 80px; height: 80px; background: #3498db; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: white; font-size: 2rem;">
                            <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'S', 0, 1)); ?>
                        </div>
                        <h4><?php echo $_SESSION['user_name'] ?? 'Student Name'; ?></h4>
                        <p style="color: #666;"><?php echo htmlspecialchars($userProfile['course'] ?? 'Not specified'); ?> - <?php echo htmlspecialchars($userProfile['year_level'] ?? 'Not specified'); ?></p>
                        <p style="margin: 0;"><strong>GPA: <?php echo htmlspecialchars($userProfile['gpa'] ?? 'Not specified'); ?></strong></p>
                    </div>
                    <div style="border-top: 1px solid #eee; padding-top: 15px;">
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($userProfile['email'] ?? 'Not specified'); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($userProfile['phone'] ?? 'Not specified'); ?></p>
                        <p><strong>Member Since:</strong> <?php echo $userProfile['created_at'] ? date('M Y', strtotime($userProfile['created_at'])) : 'Unknown'; ?></p>
                    </div>
                </div>
                <div class="card-footer">
                    <button class="btn btn-outline" style="width: 100%;" onclick="editProfile()">Edit Profile</button>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3>Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <a href="../scholarships.php" class="btn btn-primary">
                            🔍 Browse Scholarships
                        </a>
                        <a href="status.php" class="btn btn-success">
                            📊 Application Status
                        </a>
                        <button class="btn btn-info" onclick="updateDocuments()">
                            📎 Update Documents
                        </button>
                        <button class="btn btn-warning" onclick="showNotifications()">
                            🔔 Notifications (2)
                        </button>
                    </div>
                </div>
            </div>

            <!-- Upcoming Deadlines -->
            <div class="card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3>Upcoming Deadlines</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($upcomingDeadlines)): ?>
                        <div style="text-align: center; color: #666; padding: 20px;">
                            <p>No upcoming deadlines</p>
                            <small>You're all caught up or have already applied to available scholarships!</small>
                        </div>
                    <?php else: ?>
                        <?php foreach ($upcomingDeadlines as $deadline): ?>
                            <?php
                            $daysLeft = $deadline['days_left'];
                            $isUrgent = $daysLeft <= 7;
                            $bgColor = $isUrgent ? '#f8d7da' : ($daysLeft <= 14 ? '#fff3cd' : '#d4edda');
                            $borderColor = $isUrgent ? '#dc3545' : ($daysLeft <= 14 ? '#ffc107' : '#28a745');
                            $textColor = $isUrgent ? '#721c24' : ($daysLeft <= 14 ? '#856404' : '#155724');
                            ?>
                            <div style="margin-bottom: 15px; padding: 10px; background: <?php echo $bgColor; ?>; border-radius: 4px; border-left: 4px solid <?php echo $borderColor; ?>;">
                                <strong><?php echo htmlspecialchars($deadline['title']); ?></strong><br>
                                <small>Deadline: <?php echo date('M j, Y', strtotime($deadline['deadline'])); ?></small><br>
                                <small>Amount: ₱<?php echo number_format($deadline['amount']); ?></small><br>
                                <small style="color: <?php echo $textColor; ?>;">
                                    <?php echo $daysLeft; ?> day<?php echo $daysLeft !== 1 ? 's' : ''; ?> remaining
                                    <?php echo $isUrgent ? ' - Apply soon!' : ''; ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div class="text-center" style="margin-top: 15px;">
                        <a href="../scholarships.php" class="btn btn-outline" style="font-size: 0.85rem;">View All Opportunities</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Notifications -->
    <div class="card" style="margin-top: 30px;">
        <div class="card-header">
            <h3>Recent Notifications</h3>
        </div>
        <div class="card-body">
            <?php if (empty($recentNotifications)): ?>
                <div style="padding: 20px; text-align: center; color: #666;">
                    <p>No recent notifications</p>
                    <small>You'll see updates about your applications here</small>
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <?php foreach ($recentNotifications as $notification): ?>
                        <?php
                        $bgColor = match($notification['type']) {
                            'success' => '#d4edda',
                            'info' => '#d1ecf1',
                            'warning' => '#fff3cd',
                            'danger' => '#f8d7da',
                            default => '#d1ecf1'
                        };
                        $iconColor = match($notification['type']) {
                            'success' => '#27ae60',
                            'info' => '#17a2b8',
                            'warning' => '#ffc107',
                            'danger' => '#dc3545',
                            default => '#17a2b8'
                        };
                        $icon = match($notification['type']) {
                            'success' => '✅',
                            'info' => 'ℹ️',
                            'warning' => '⚠️',
                            'danger' => '❌',
                            default => 'ℹ️'
                        };
                        ?>
                        <div style="display: flex; align-items: start; gap: 15px; padding: 15px; background: <?php echo $bgColor; ?>; border-radius: 8px;">
                            <div style="width: 40px; height: 40px; background: <?php echo $iconColor; ?>; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;"><?php echo $icon; ?></div>
                            <div style="flex: 1;">
                                <strong><?php echo htmlspecialchars($notification['title']); ?></strong><br>
                                <span style="color: #666;"><?php echo htmlspecialchars($notification['message']); ?></span><br>
                                <small style="color: #666;"><?php echo date('M j, Y g:i A', strtotime($notification['created_at'])); ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="text-center" style="margin-top: 20px;">
                <button class="btn btn-outline" onclick="showAllNotifications()">View All Notifications</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewApplication(applicationId) {
    fetch(`../api/get_application.php?id=${applicationId}`)
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                const app = result.application;
                const modalContent = `
                    <div style="max-width: 600px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 15px;">
                            <h2 style="margin: 0; color: #333;">${app.scholarship_title}</h2>
                            <button onclick="closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #999;">&times;</button>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div>
                                <h4 style="color: #666; margin-bottom: 10px;">Personal Information</h4>
                                <p><strong>Name:</strong> ${app.first_name} ${app.last_name}</p>
                                <p><strong>Email:</strong> ${app.email}</p>
                                <p><strong>Phone:</strong> ${app.phone}</p>
                                <p><strong>Address:</strong> ${app.address}</p>
                                <p><strong>Date of Birth:</strong> ${new Date(app.date_of_birth).toLocaleDateString()}</p>
                            </div>
                            <div>
                                <h4 style="color: #666; margin-bottom: 10px;">Academic Information</h4>
                                <p><strong>Course:</strong> ${app.course}</p>
                                <p><strong>Year Level:</strong> ${app.year_level}</p>
                                <p><strong>GPA:</strong> ${app.gpa}</p>
                                <p><strong>School:</strong> ${app.school}</p>
                                <p><strong>Status:</strong> <span style="padding: 4px 8px; border-radius: 4px; background: ${app.status === 'approved' ? '#d4edda' : app.status === 'rejected' ? '#f8d7da' : '#fff3cd'}; color: ${app.status === 'approved' ? '#155724' : app.status === 'rejected' ? '#721c24' : '#856404'};">${app.status.replace('_', ' ').replace(/\\b\\w/g, l => l.toUpperCase())}</span></p>
                            </div>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <h4 style="color: #666; margin-bottom: 10px;">Financial Information</h4>
                            <p><strong>Family Income:</strong> ${app.family_income}</p>
                            <p><strong>Family Members:</strong> ${app.family_members}</p>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <h4 style="color: #666; margin-bottom: 10px;">Essays</h4>
                            <div style="margin-bottom: 15px;">
                                <strong>Why are you applying?</strong>
                                <div style="background: #f8f9fa; padding: 10px; border-radius: 4px; margin-top: 5px; max-height: 150px; overflow-y: auto;">${app.essay_why}</div>
                            </div>
                            <div style="margin-bottom: 15px;">
                                <strong>Academic and career goals:</strong>
                                <div style="background: #f8f9fa; padding: 10px; border-radius: 4px; margin-top: 5px; max-height: 150px; overflow-y: auto;">${app.essay_goals}</div>
                            </div>
                            <div style="margin-bottom: 15px;">
                                <strong>Community contribution:</strong>
                                <div style="background: #f8f9fa; padding: 10px; border-radius: 4px; margin-top: 5px; max-height: 150px; overflow-y: auto;">${app.essay_community}</div>
                            </div>
                        </div>
                        <div style="text-align: center; padding-top: 15px; border-top: 1px solid #eee;">
                            <button onclick="closeModal()" class="btn btn-primary">Close</button>
                        </div>
                    </div>
                `;
                
                // Create modal overlay
                const overlay = document.createElement('div');
                overlay.id = 'applicationModal';
                overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; overflow-y: auto;';
                overlay.innerHTML = modalContent;
                document.body.appendChild(overlay);
                
                // Add click outside to close
                overlay.addEventListener('click', function(e) {
                    if (e.target === overlay) {
                        closeModal();
                    }
                });
            } else {
                alert(result.message);
            }
        })
        .catch(error => {
            console.error('Error loading application:', error);
            alert('Failed to load application details');
        });
}

function closeModal() {
    const modal = document.getElementById('applicationModal');
    if (modal) {
        modal.remove();
    }
}

function editApplication(applicationId) {
    if (confirm('This will redirect you to edit your application. Continue?')) {
        window.location.href = `../apply.php?edit=${applicationId}`;
    }
}

function downloadCertificate(applicationId) {
    fetch(`../api/download_certificate.php?id=${applicationId}`)
        .then(response => {
            if (response.ok) {
                return response.blob();
            }
            throw new Error('Failed to download certificate');
        })
        .then(blob => {
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `scholarship_certificate_${applicationId}.pdf`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to download certificate. Please try again.');
        });
}

function editProfile() {
    if (confirm('This will redirect you to edit your profile. Continue?')) {
        window.location.href = '../profile.php';
    }
}

function updateDocuments() {
    if (confirm('This will redirect you to update your documents. Continue?')) {
        window.location.href = '../documents.php';
    }
}

function showNotifications() {
    fetch('../api/get_notifications.php')
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                displayNotifications(result.notifications);
            } else {
                alert('Failed to load notifications');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load notifications');
        });
}

function showAllNotifications() {
    window.location.href = '../notifications.php';
}

function displayNotifications(notifications) {
    if (notifications.length === 0) {
        alert('No new notifications');
        return;
    }
    
    const notificationList = notifications.map(notif => `
        <div style="padding: 10px; border-bottom: 1px solid #eee; margin-bottom: 10px;">
            <strong>${notif.title}</strong><br>
            <span style="color: #666;">${notif.message}</span><br>
            <small style="color: #999;">${new Date(notif.created_at).toLocaleString()}</small>
        </div>
    `).join('');
    
    const modalContent = `
        <div style="max-width: 500px; margin: 50px auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 2px solid #eee; padding-bottom: 10px;">
                <h3 style="margin: 0;">Recent Notifications</h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #999;">&times;</button>
            </div>
            <div style="max-height: 400px; overflow-y: auto;">
                ${notificationList}
            </div>
            <div style="text-align: center; padding-top: 15px; border-top: 1px solid #eee;">
                <button onclick="closeModal()" class="btn btn-primary">Close</button>
                <button onclick="showAllNotifications()" class="btn btn-outline" style="margin-left: 10px;">View All</button>
            </div>
        </div>
    `;
    
    const overlay = document.createElement('div');
    overlay.id = 'notificationModal';
    overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; overflow-y: auto;';
    overlay.innerHTML = modalContent;
    document.body.appendChild(overlay);
    
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) {
            closeModal();
        }
    });
}

// Auto-refresh notifications every 5 minutes
setInterval(function() {
    // This would typically fetch new notifications from the server
    console.log('Checking for new notifications...');
}, 300000); // 5 minutes

// Check for new notifications on page load
document.addEventListener('DOMContentLoaded', function() {
    // This would typically check for unread notifications
    console.log('Dashboard loaded, checking for updates...');
});
</script>

<?php include '../partials/footer.php'; ?>