<?php
session_start();
$pageTitle = "Manage Scholarships";

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

// Get real scholarships from database with application counts
$scholarships = fetchAll("
    SELECT s.id, s.title, s.description, s.amount, s.eligible_courses, s.min_gpa, 
           s.deadline, s.slots, s.status, s.created_at,
           COUNT(a.id) as application_count
    FROM scholarships s 
    LEFT JOIN applications a ON s.id = a.scholarship_id
    GROUP BY s.id
    ORDER BY s.created_at DESC
") ?? [];

include '../partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Manage Scholarships</h1>
        <div>
            <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
            <button class="btn btn-primary" onclick="showAddModal()">Add New Scholarship</button>
        </div>
    </div>

    <!-- Scholarships Table -->
    <div class="card">
        <div class="card-header">
            <h3>All Scholarships</h3>
        </div>
        <div class="card-body" style="padding: 0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Amount</th>
                        <th>Course</th>
                        <th>GPA Required</th>
                        <th>Deadline</th>
                        <th>Slots</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($scholarships)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                                <h4>No Scholarships Available</h4>
                                <p>No scholarships have been created yet. Click "Add New Scholarship" to create your first scholarship.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($scholarships as $scholarship): ?>
                            <?php
                            // Determine deadline status
                            $deadline = new DateTime($scholarship['deadline']);
                            $today = new DateTime();
                            $isExpired = $today > $deadline;
                            
                            // Get approved applications count for slots calculation
                            $approvedCount = fetchOne("SELECT COUNT(*) as count FROM applications WHERE scholarship_id = :id AND status = 'approved'", ['id' => $scholarship['id']])['count'] ?? 0;
                            
                            // Determine status badge
                            $badgeClass = match($scholarship['status']) {
                                'active' => ($isExpired ? 'badge-warning' : 'badge-success'),
                                'inactive' => 'badge-secondary',
                                'expired' => 'badge-warning',
                                default => 'badge-info'
                            };
                            $statusText = $isExpired && $scholarship['status'] === 'active' ? 'Expired' : ucfirst($scholarship['status']);
                            ?>
                            <tr>
                                <td><?php echo $scholarship['id']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($scholarship['title']); ?></strong><br>
                                    <small style="color: #666;"><?php echo htmlspecialchars(substr($scholarship['description'], 0, 50)); ?>...</small>
                                </td>
                                <td><strong>₱<?php echo number_format($scholarship['amount']); ?></strong></td>
                                <td><?php echo htmlspecialchars($scholarship['eligible_courses']); ?></td>
                                <td><?php echo $scholarship['min_gpa']; ?></td>
                                <td><?php echo date('Y-m-d', strtotime($scholarship['deadline'])); ?></td>
                                <td><?php echo $scholarship['slots']; ?> / <?php echo $approvedCount; ?></td>
                                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $statusText; ?></span></td>
                                <td>
                                    <button class="btn btn-primary" style="padding: 5px 10px; font-size: 0.8rem;" onclick="editScholarship(<?php echo $scholarship['id']; ?>)">Edit</button>
                                    <button class="btn btn-info" style="padding: 5px 10px; font-size: 0.8rem;" onclick="viewApplications(<?php echo $scholarship['id']; ?>)">Applications (<?php echo $scholarship['application_count']; ?>)</button>
                                    <?php if ($scholarship['status'] === 'active'): ?>
                                        <button class="btn btn-danger" style="padding: 5px 10px; font-size: 0.8rem;" onclick="toggleStatus(<?php echo $scholarship['id']; ?>, 'inactive')">Deactivate</button>
                                    <?php else: ?>
                                        <button class="btn btn-success" style="padding: 5px 10px; font-size: 0.8rem;" onclick="toggleStatus(<?php echo $scholarship['id']; ?>, 'active')">Activate</button>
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

<!-- Add/Edit Scholarship Modal -->
<div id="scholarshipModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);">
    <div style="background-color: white; margin: 2% auto; padding: 0; border-radius: 8px; width: 800px; max-width: 95%; max-height: 90%; overflow-y: auto;">
        <div class="card-header">
            <h3 id="modalTitle">Add New Scholarship</h3>
            <button class="modal-close" style="float: right; background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 20px;">
            <form id="scholarshipForm" class="needs-validation" novalidate>
                <input type="hidden" id="scholarshipId" name="scholarship_id">
                
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label class="form-label">Scholarship Title *</label>
                            <input type="text" name="title" id="scholarshipTitle" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">Award Amount *</label>
                            <input type="number" name="amount" id="scholarshipAmount" class="form-control" min="100" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Description *</label>
                    <textarea name="description" id="scholarshipDescription" class="form-control" rows="4" required></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Eligible Courses *</label>
                            <select name="courses[]" id="scholarshipCourses" class="form-control form-select" multiple required>
                                <option value="Accounting">Accounting</option>
                                <option value="Education">Education</option>
                                <option value="Agriculture">Agriculture</option>
                                <option value="Criminology">Criminology</option>
                                <option value="Information Technology">Information Technology</option>
                                <option value="All Courses">All Courses</option>
                            </select>
                            <small class="form-text">Hold Ctrl to select multiple courses</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Minimum GPA Required *</label>
                            <input type="number" name="min_gpa" id="scholarshipGPA" class="form-control" min="0" max="4" step="0.1" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">Application Deadline *</label>
                            <input type="date" name="deadline" id="scholarshipDeadline" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">Available Slots *</label>
                            <input type="number" name="slots" id="scholarshipSlots" class="form-control" min="1" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label class="form-label">Status *</label>
                            <select name="status" id="scholarshipStatus" class="form-control form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="expired">Expired</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Requirements (Optional)</label>
                    <textarea name="requirements" id="scholarshipRequirements" class="form-control" rows="3" placeholder="List any additional requirements..."></textarea>
                </div>

                <div style="text-align: right; margin-top: 20px;">
                    <button type="button" class="btn btn-outline modal-close">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Scholarship</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let isEditMode = false;

function showAddModal() {
    isEditMode = false;
    document.getElementById('modalTitle').textContent = 'Add New Scholarship';
    document.getElementById('scholarshipForm').reset();
    document.getElementById('scholarshipId').value = '';
    document.getElementById('scholarshipModal').style.display = 'block';
}

function editScholarship(id) {
    isEditMode = true;
    document.getElementById('modalTitle').textContent = 'Edit Scholarship';
    document.getElementById('scholarshipId').value = id;
    
    // In real implementation, this would make an AJAX call to fetch scholarship data
    // For now, we'll simulate the API call
    fetch(`../api/get_scholarship.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const scholarship = data.scholarship;
                document.getElementById('scholarshipTitle').value = scholarship.title;
                document.getElementById('scholarshipAmount').value = scholarship.amount;
                document.getElementById('scholarshipDescription').value = scholarship.description;
                document.getElementById('scholarshipGPA').value = scholarship.min_gpa;
                document.getElementById('scholarshipDeadline').value = scholarship.deadline;
                document.getElementById('scholarshipSlots').value = scholarship.slots;
                document.getElementById('scholarshipStatus').value = scholarship.status;
                document.getElementById('scholarshipRequirements').value = scholarship.requirements || '';
                
                // Handle multiple course selection
                const courseSelect = document.getElementById('scholarshipCourses');
                const courses = scholarship.eligible_courses.split(', ');
                Array.from(courseSelect.options).forEach(option => {
                    option.selected = courses.includes(option.value);
                });
            }
        })
        .catch(error => {
            console.error('Error loading scholarship data:', error);
            const app = new ScholarApp();
            app.showAlert('Failed to load scholarship data', 'danger');
        });
    
    document.getElementById('scholarshipModal').style.display = 'block';
}

function viewApplications(scholarshipId) {
    window.location.href = `applications.php?scholarship_id=${scholarshipId}`;
}

function toggleStatus(scholarshipId, newStatus) {
    const action = newStatus === 'active' ? 'activate' : (newStatus === 'inactive' ? 'deactivate' : 'mark as expired');
    if (confirm(`Are you sure you want to ${action} this scholarship?`)) {
        const formData = new FormData();
        formData.append('scholarship_id', scholarshipId);
        formData.append('status', newStatus);
        
        fetch('../api/toggle_scholarship_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            const app = new ScholarApp();
            if (result.success) {
                app.showAlert(result.message, 'success');
                setTimeout(() => {
                    location.reload();
                }, 1000);
            } else {
                app.showAlert(result.message, 'danger');
            }
        })
        .catch(error => {
            const app = new ScholarApp();
            app.showAlert('Failed to update scholarship status', 'danger');
            console.error('Error:', error);
        });
    }
}

// Handle form submission
document.getElementById('scholarshipForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    
    submitBtn.textContent = isEditMode ? 'Updating...' : 'Creating...';
    submitBtn.disabled = true;
    
    try {
        // Debug: Log form data being sent
        console.log('Form data being sent:');
        for (let [key, value] of formData.entries()) {
            console.log(key + ': ' + value);
        }
        
        const response = await fetch('../api/save_scholarship.php', {
            method: 'POST',
            body: formData
        });
        
        console.log('Response status:', response.status);
        const result = await response.json();
        console.log('Response data:', result);
        
        const app = new ScholarApp();
        if (result.success) {
            app.showAlert(result.message, 'success');
            
            // Close modal and reload page
            document.getElementById('scholarshipModal').style.display = 'none';
            setTimeout(() => {
                location.reload();
            }, 1000);
        } else {
            app.showAlert(result.message, 'danger');
        }
        
    } catch (error) {
        const app = new ScholarApp();
        app.showAlert('Failed to save scholarship. Please try again.', 'danger');
        console.error('Error:', error);
    } finally {
        submitBtn.textContent = 'Save Scholarship';
        submitBtn.disabled = false;
    }
});

// Modal close functionality
document.querySelectorAll('.modal-close').forEach(closeBtn => {
    closeBtn.addEventListener('click', function() {
        document.getElementById('scholarshipModal').style.display = 'none';
    });
});

// Close modal when clicking outside
document.getElementById('scholarshipModal').addEventListener('click', function(e) {
    if (e.target === this) {
        this.style.display = 'none';
    }
});
</script>

<?php include '../partials/footer.php'; ?>