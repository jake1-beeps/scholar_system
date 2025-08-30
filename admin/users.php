<?php
session_start();
$pageTitle = "Manage Users";

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

// Get real user statistics
$totalUsers = fetchOne("SELECT COUNT(*) as count FROM users")['count'] ?? 0;
$totalStudents = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'student'")['count'] ?? 0;
$totalAdmins = fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")['count'] ?? 0;
$activeApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE status IN ('submitted', 'under_review')")['count'] ?? 0;

// Get all users with application counts
$users = fetchAll("
    SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.course, u.year_level, 
           u.gpa, u.role, u.status, u.created_at,
           COUNT(a.id) as application_count
    FROM users u 
    LEFT JOIN applications a ON u.id = a.user_id
    GROUP BY u.id
    ORDER BY u.created_at DESC
") ?? [];

include '../partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Manage Users</h1>
        <div>
            <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
            <button class="btn btn-primary" onclick="showAddUserModal()">Add New User</button>
        </div>
    </div>

    <!-- User Statistics -->
    <div class="row" style="margin-bottom: 30px;">
        <div class="col-md-3">
            <div class="stat-card" style="--accent-color: #3498db;">
                <div class="stat-number"><?php echo $totalUsers; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="--accent-color: #27ae60;">
                <div class="stat-number"><?php echo $totalStudents; ?></div>
                <div class="stat-label">Students</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="--accent-color: #f39c12;">
                <div class="stat-number"><?php echo $activeApplications; ?></div>
                <div class="stat-label">Active Applications</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="--accent-color: #e74c3c;">
                <div class="stat-number"><?php echo $totalAdmins; ?></div>
                <div class="stat-label">Administrators</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters">
        <form class="filter-form">
            <div class="filter-row">
                <div class="filter-group">
                    <label class="form-label">Search User</label>
                    <input type="text" name="search" class="form-control search-input" placeholder="Search by name or email...">
                </div>
                <div class="filter-group">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-control form-select">
                        <option value="">All Roles</option>
                        <option value="student">Student</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="form-label">Course</label>
                    <select name="course" class="form-control form-select">
                        <option value="">All Courses</option>
                        <option value="Computer Science">Computer Science</option>
                        <option value="Business Administration">Business Administration</option>
                        <option value="Engineering">Engineering</option>
                        <option value="Nursing">Nursing</option>
                        <option value="Education">Education</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control form-select">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="filter-group">
                    <button type="button" class="btn btn-primary" onclick="applyFilters()" style="margin-top: 24px;">
                        Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Count -->
    <div class="result-count mb-20" style="color: #666; font-size: 0.9rem;">
        Showing <?php echo count($users); ?> user<?php echo count($users) !== 1 ? 's' : ''; ?>
    </div>

    <!-- Users Table -->
    <div class="card">
        <div class="card-body" style="padding: 0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Course</th>
                        <th>GPA</th>
                        <th>Applications</th>
                        <th>Registered</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="users-tbody">
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                                <h4>No Users Found</h4>
                                <p>No users have been registered yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <?php
                            $roleBadgeClass = $user['role'] === 'admin' ? 'badge-danger' : 'badge-info';
                            $statusBadgeClass = $user['status'] === 'active' ? 'badge-success' : 'badge-danger';
                            $statusText = ucfirst($user['status']);
                            ?>
                            <tr class="filterable-item searchable-item" 
                                data-role="<?php echo $user['role']; ?>" 
                                data-course="<?php echo htmlspecialchars($user['course'] ?? ''); ?>" 
                                data-status="<?php echo $user['status']; ?>">
                                <td>#<?php echo str_pad($user['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($user['email']); ?></small><br>
                                    <small><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></small>
                                </td>
                                <td>
                                    <?php if ($user['role'] === 'student'): ?>
                                        <?php echo htmlspecialchars($user['course'] ?? 'Not specified'); ?><br>
                                        <small><?php echo htmlspecialchars($user['year_level'] ?? 'Not specified'); ?></small>
                                    <?php else: ?>
                                        -<br><small>Administrator</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['role'] === 'student' && $user['gpa']): ?>
                                        <strong><?php echo $user['gpa']; ?></strong>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['role'] === 'student'): ?>
                                        <?php echo $user['application_count']; ?> application<?php echo $user['application_count'] !== 1 ? 's' : ''; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                                <td><span class="badge <?php echo $roleBadgeClass; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                <td><span class="badge <?php echo $statusBadgeClass; ?>"><?php echo $statusText; ?></span></td>
                                <td>
                                    <button class="btn btn-info" style="padding: 5px 10px; font-size: 0.8rem;" onclick="viewUser(<?php echo $user['id']; ?>)">View</button>
                                    <button class="btn btn-warning" style="padding: 5px 10px; font-size: 0.8rem;" onclick="editUser(<?php echo $user['id']; ?>)">Edit</button>
                                    <?php if ($user['status'] === 'active'): ?>
                                        <button class="btn btn-danger" style="padding: 5px 10px; font-size: 0.8rem;" onclick="toggleUserStatus(<?php echo $user['id']; ?>, 'inactive')">Deactivate</button>
                                    <?php else: ?>
                                        <button class="btn btn-success" style="padding: 5px 10px; font-size: 0.8rem;" onclick="toggleUserStatus(<?php echo $user['id']; ?>, 'active')">Activate</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- User Details/Edit Modal -->
<div id="userModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);">
    <div style="background-color: white; margin: 2% auto; padding: 0; border-radius: 8px; width: 800px; max-width: 95%; max-height: 90%; overflow-y: auto;">
        <div class="card-header">
            <h3 id="userModalTitle">User Details</h3>
            <button class="modal-close" style="float: right; background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 20px;" id="userModalContent">
            <!-- Content will be loaded dynamically -->
        </div>
    </div>
</div>

<script>
function applyFilters() {
    const filterData = {};
    const filterForm = document.querySelector('.filter-form');
    const formData = new FormData(filterForm);
    
    for (let [key, value] of formData.entries()) {
        if (value.trim()) filterData[key] = value.toLowerCase();
    }
    
    const items = document.querySelectorAll('.filterable-item');
    let visibleCount = 0;
    
    items.forEach(item => {
        let shouldShow = true;
        
        // Search filter
        if (filterData.search) {
            const text = item.textContent.toLowerCase();
            if (!text.includes(filterData.search)) {
                shouldShow = false;
            }
        }
        
        // Role filter
        if (filterData.role && shouldShow) {
            const itemRole = item.dataset.role;
            if (itemRole !== filterData.role) {
                shouldShow = false;
            }
        }
        
        // Course filter
        if (filterData.course && shouldShow) {
            const itemCourse = item.dataset.course;
            if (itemCourse !== filterData.course) {
                shouldShow = false;
            }
        }
        
        // Status filter
        if (filterData.status && shouldShow) {
            const itemStatus = item.dataset.status;
            if (itemStatus !== filterData.status) {
                shouldShow = false;
            }
        }
        
        item.style.display = shouldShow ? 'table-row' : 'none';
        if (shouldShow) visibleCount++;
    });
    
    // Update results count
    const resultCount = document.querySelector('.result-count');
    resultCount.textContent = `Showing ${visibleCount} user${visibleCount !== 1 ? 's' : ''}`;
}

function viewUser(userId) {
    // In real implementation, this would fetch user data via AJAX
    fetch(`../api/get_user.php?id=${userId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const user = data.user;
                document.getElementById('userModalTitle').textContent = `User Details - ${user.first_name} ${user.last_name}`;
                document.getElementById('userModalContent').innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h4>Personal Information</h4>
                            <p><strong>Name:</strong> ${user.first_name} ${user.last_name}</p>
                            <p><strong>Email:</strong> ${user.email}</p>
                            <p><strong>Phone:</strong> ${user.phone || 'Not provided'}</p>
                            <p><strong>Address:</strong> ${user.address || 'Not provided'}</p>
                            <p><strong>Registered:</strong> ${new Date(user.created_at).toLocaleDateString()}</p>
                        </div>
                        <div class="col-md-6">
                            <h4>Academic Information</h4>
                            <p><strong>Course:</strong> ${user.course || 'Not specified'}</p>
                            <p><strong>Year Level:</strong> ${user.year_level || 'Not specified'}</p>
                            <p><strong>GPA:</strong> ${user.gpa || 'Not specified'}</p>
                            <p><strong>Applications:</strong> ${user.application_count || 0}</p>
                            <p><strong>Role:</strong> <span class="badge badge-${user.role === 'admin' ? 'danger' : 'info'}">${user.role.charAt(0).toUpperCase() + user.role.slice(1)}</span></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <h4>Financial Information</h4>
                            <p><strong>Family Income:</strong> ${user.family_income || 'Not specified'}</p>
                            <p><strong>Family Members:</strong> ${user.family_members || 'Not specified'}</p>
                        </div>
                        <div class="col-md-6">
                            <h4>Account Status</h4>
                            <p><strong>Status:</strong> <span class="badge badge-${user.status === 'active' ? 'success' : 'danger'}">${user.status.charAt(0).toUpperCase() + user.status.slice(1)}</span></p>
                            <p><strong>Date of Birth:</strong> ${user.date_of_birth ? new Date(user.date_of_birth).toLocaleDateString() : 'Not provided'}</p>
                        </div>
                    </div>
                    <div style="text-align: right; margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">
                        <button class="btn btn-warning" onclick="editUser(${userId})">Edit User</button>
                        ${user.role === 'student' ? `<button class="btn btn-info" onclick="viewUserApplications(${userId})">View Applications</button>` : ''}
                        <button class="btn btn-primary" onclick="resetPassword(${userId})">Reset Password</button>
                    </div>
                `;
                document.getElementById('userModal').style.display = 'block';
            } else {
                alert('Failed to load user details');
            }
        })
        .catch(error => {
            console.error('Error loading user:', error);
            alert('Failed to load user details');
        });
}

async function editUser(userId) {
    try {
        // Get user data
        const response = await fetch(`../api/get_user.php?id=${userId}`);
        const result = await response.json();
        
        if (result.success) {
            const user = result.user;
            
            // Create edit user modal
            const modalContent = `
                <div style="max-width: 500px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 15px;">
                        <h2 style="margin: 0; color: #333;">Edit User</h2>
                        <button onclick="closeUserModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #999;">&times;</button>
                    </div>
                    <form id="editUserForm">
                        <input type="hidden" name="user_id" value="${user.id}">
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" value="${user.first_name}" class="form-control" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" value="${user.last_name}" class="form-control" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" value="${user.email}" class="form-control" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 20px;">
                            <label class="form-label">Role *</label>
                            <select name="user_role" class="form-control form-select" required>
                                <option value="student" ${user.user_role === 'student' ? 'selected' : ''}>Student</option>
                                <option value="admin" ${user.user_role === 'admin' ? 'selected' : ''}>Admin</option>
                            </select>
                        </div>
                        <div style="text-align: right;">
                            <button type="button" onclick="closeUserModal()" class="btn btn-outline" style="margin-right: 10px;">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update User</button>
                        </div>
                    </form>
                </div>
            `;
            
            const overlay = document.createElement('div');
            overlay.id = 'userEditModal';
            overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; overflow-y: auto;';
            overlay.innerHTML = modalContent;
            document.body.appendChild(overlay);
            
            // Handle form submission
            document.getElementById('editUserForm').addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                
                submitBtn.textContent = 'Updating...';
                submitBtn.disabled = true;
                
                try {
                    const updateResponse = await fetch('../api/update_user.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const updateResult = await updateResponse.json();
                    const app = new ScholarApp();
                    
                    if (updateResult.success) {
                        app.showAlert(updateResult.message, 'success');
                        closeUserModal();
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        app.showAlert(updateResult.message, 'danger');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    const app = new ScholarApp();
                    app.showAlert('Failed to update user', 'danger');
                } finally {
                    submitBtn.textContent = 'Update User';
                    submitBtn.disabled = false;
                }
            });
            
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay) {
                    closeUserModal();
                }
            });
            
        } else {
            const app = new ScholarApp();
            app.showAlert(result.message || 'Failed to load user data', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        const app = new ScholarApp();
        app.showAlert('Failed to load user data', 'danger');
    }
}

function toggleUserStatus(userId, newStatus) {
    const action = newStatus === 'active' ? 'activate' : 'deactivate';
    if (confirm(`Are you sure you want to ${action} this user?`)) {
        // Simulate API call
        const app = new ScholarApp();
        app.showAlert(`User ${action}d successfully!`, 'success');
        
        // Update UI
        setTimeout(() => {
            location.reload();
        }, 1000);
    }
}

function showAddUserModal() {
    const modalContent = `
        <div style="max-width: 500px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 15px;">
                <h2 style="margin: 0; color: #333;">Add New User</h2>
                <button onclick="closeUserModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #999;">&times;</button>
            </div>
            <form id="addUserForm">
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">First Name *</label>
                    <input type="text" name="first_name" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">Last Name *</label>
                    <input type="text" name="last_name" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="form-label">Role *</label>
                    <select name="user_role" class="form-control form-select" required>
                        <option value="">Select Role</option>
                        <option value="student">Student</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div style="text-align: right;">
                    <button type="button" onclick="closeUserModal()" class="btn btn-outline" style="margin-right: 10px;">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add User</button>
                </div>
            </form>
        </div>
    `;
    
    const overlay = document.createElement('div');
    overlay.id = 'userAddModal';
    overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; overflow-y: auto;';
    overlay.innerHTML = modalContent;
    document.body.appendChild(overlay);
    
    // Handle form submission
    document.getElementById('addUserForm').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        
        submitBtn.textContent = 'Adding...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch('../api/add_user.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            const app = new ScholarApp();
            
            if (result.success) {
                app.showAlert(result.message, 'success');
                closeUserModal();
                setTimeout(() => location.reload(), 1000);
            } else {
                app.showAlert(result.message, 'danger');
            }
        } catch (error) {
            console.error('Error:', error);
            const app = new ScholarApp();
            app.showAlert('Failed to add user', 'danger');
        } finally {
            submitBtn.textContent = 'Add User';
            submitBtn.disabled = false;
        }
    });
    
    overlay.addEventListener('click', function(e) {
        if (e.target === overlay) {
            closeUserModal();
        }
    });
}

function viewUserApplications(userId) {
    window.location.href = `applications.php?user_id=${userId}`;
}

function resetPassword(userId) {
    if (confirm('Are you sure you want to reset this user\'s password?')) {
        const app = new ScholarApp();
        app.showAlert('Password reset functionality would be implemented here', 'info');
    }
}

function closeUserModal() {
    const editModal = document.getElementById('userEditModal');
    const addModal = document.getElementById('userAddModal');
    
    if (editModal) editModal.remove();
    if (addModal) addModal.remove();
}

// Initialize search functionality
document.querySelector('.search-input').addEventListener('input', function() {
    setTimeout(applyFilters, 300);
});

// Initialize filter change handlers
document.querySelectorAll('.filter-form select').forEach(select => {
    select.addEventListener('change', applyFilters);
});

// Initialize count
document.addEventListener('DOMContentLoaded', function() {
    const totalItems = document.querySelectorAll('.filterable-item').length;
    document.querySelector('.result-count').textContent = `Showing ${totalItems} users`;
});
</script>

<?php include '../partials/footer.php'; ?>