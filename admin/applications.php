<?php
session_start();
$pageTitle = "Manage Applications";

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

// Get real applications from database
$applications = fetchAll("
    SELECT a.id, a.first_name, a.last_name, a.email, a.phone, a.course, a.gpa, 
           a.family_income, a.status, a.created_at,
           s.title as scholarship_title, s.amount
    FROM applications a 
    JOIN scholarships s ON a.scholarship_id = s.id 
    ORDER BY a.created_at DESC
") ?? [];

// Get all scholarships for filter dropdown
$scholarshipsForFilter = fetchAll("SELECT id, title FROM scholarships ORDER BY title") ?? [];

include '../partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Manage Applications</h1>
        <div>
            <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
            <a href="reports.php" class="btn btn-success">Generate Report</a>
        </div>
    </div>

    <!-- Filters -->
    <div class="filters">
        <form class="filter-form">
            <div class="filter-row">
                <div class="filter-group">
                    <label class="form-label">Search Applicant</label>
                    <input type="text" name="search" class="form-control search-input" placeholder="Search by name or email...">
                </div>
                <div class="filter-group">
                    <label class="form-label">Scholarship</label>
                    <select name="scholarship" class="form-control form-select">
                        <option value="">All Scholarships</option>
                        <?php foreach ($scholarshipsForFilter as $scholarship): ?>
                            <option value="<?php echo htmlspecialchars($scholarship['title']); ?>"><?php echo htmlspecialchars($scholarship['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control form-select">
                        <option value="">All Status</option>
                        <option value="submitted">Submitted</option>
                        <option value="under_review">Under Review</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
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
                    <button type="button" class="btn btn-primary" onclick="applyFilters()" style="margin-top: 24px;">
                        Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Results Count -->
    <div class="result-count mb-20" style="color: #666; font-size: 0.9rem;">
        Showing <?php echo count($applications); ?> application<?php echo count($applications) !== 1 ? 's' : ''; ?>
    </div>

    <!-- Applications Table -->
    <div class="card">
        <div class="card-body" style="padding: 0;">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Applicant</th>
                        <th>Scholarship</th>
                        <th>Course</th>
                        <th>GPA</th>
                        <th>Income Range</th>
                        <th>Applied Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="applications-tbody">
                    <?php if (empty($applications)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                                <h4>No Applications Found</h4>
                                <p>No scholarship applications have been submitted yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($applications as $app): ?>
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
                            <tr class="filterable-item searchable-item" 
                                data-scholarship="<?php echo htmlspecialchars($app['scholarship_title']); ?>" 
                                data-status="<?php echo $app['status']; ?>" 
                                data-course="<?php echo htmlspecialchars($app['course']); ?>">
                                <td>#<?php echo str_pad($app['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></strong><br>
                                    <small><?php echo htmlspecialchars($app['email']); ?></small><br>
                                    <small><?php echo htmlspecialchars($app['phone'] ?? 'N/A'); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($app['scholarship_title']); ?></td>
                                <td><?php echo htmlspecialchars($app['course']); ?></td>
                                <td><strong><?php echo $app['gpa']; ?></strong></td>
                                <td><?php echo htmlspecialchars($app['family_income'] ?? 'Not specified'); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($app['created_at'])); ?></td>
                                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $statusText; ?></span></td>
                                <td>
                                    <button class="btn btn-info" style="padding: 5px 10px; font-size: 0.8rem;" onclick="viewApplication(<?php echo $app['id']; ?>)">View</button>
                                    <?php if ($app['status'] === 'submitted' || $app['status'] === 'under_review'): ?>
                                        <button class="btn btn-success" style="padding: 5px 10px; font-size: 0.8rem;" onclick="updateStatus(<?php echo $app['id']; ?>, 'approved')">Approve</button>
                                        <button class="btn btn-danger" style="padding: 5px 10px; font-size: 0.8rem;" onclick="updateStatus(<?php echo $app['id']; ?>, 'rejected')">Reject</button>
                                    <?php else: ?>
                                        <button class="btn btn-warning" style="padding: 5px 10px; font-size: 0.8rem;" onclick="sendNotification(<?php echo $app['id']; ?>)">Notify</button>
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

<!-- Application Details Modal -->
<div id="applicationModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);">
    <div style="background-color: white; margin: 2% auto; padding: 0; border-radius: 8px; width: 900px; max-width: 95%; max-height: 90%; overflow-y: auto;">
        <div class="card-header">
            <h3 id="applicationModalTitle">Application Details</h3>
            <button class="modal-close" style="float: right; background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
        </div>
        <div style="padding: 20px;" id="applicationModalContent">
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
        
        // Scholarship filter
        if (filterData.scholarship && shouldShow) {
            const itemScholarship = item.dataset.scholarship.toLowerCase();
            if (!itemScholarship.includes(filterData.scholarship.toLowerCase())) {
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
        
        // Course filter
        if (filterData.course && shouldShow) {
            const itemCourse = item.dataset.course;
            if (itemCourse !== filterData.course) {
                shouldShow = false;
            }
        }
        
        item.style.display = shouldShow ? 'table-row' : 'none';
        if (shouldShow) visibleCount++;
    });
    
    // Update results count
    const resultCount = document.querySelector('.result-count');
    resultCount.textContent = `Showing ${visibleCount} application${visibleCount !== 1 ? 's' : ''}`;
}

function viewApplication(applicationId) {
    // In real implementation, this would fetch application data via AJAX
    fetch(`../api/get_application.php?id=${applicationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const app = data.application;
                document.getElementById('applicationModalTitle').textContent = `Application - ${app.first_name} ${app.last_name}`;
                document.getElementById('applicationModalContent').innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h4>Personal Information</h4>
                            <p><strong>Name:</strong> ${app.first_name} ${app.last_name}</p>
                            <p><strong>Email:</strong> ${app.email}</p>
                            <p><strong>Phone:</strong> ${app.phone || 'Not provided'}</p>
                            <p><strong>Address:</strong> ${app.address || 'Not provided'}</p>
                        </div>
                        <div class="col-md-6">
                            <h4>Academic Information</h4>
                            <p><strong>Course:</strong> ${app.course}</p>
                            <p><strong>Year Level:</strong> ${app.year_level || 'Not specified'}</p>
                            <p><strong>GPA:</strong> ${app.gpa}</p>
                            <p><strong>Applied Date:</strong> ${new Date(app.created_at).toLocaleDateString()}</p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <h4>Financial Information</h4>
                            <p><strong>Family Income:</strong> ${app.family_income || 'Not specified'}</p>
                            <p><strong>Family Members:</strong> ${app.family_members || 'Not specified'}</p>
                        </div>
                        <div class="col-md-6">
                            <h4>Application Status</h4>
                            <p><strong>Scholarship:</strong> ${app.scholarship_title}</p>
                            <p><strong>Status:</strong> <span class="badge badge-${app.status === 'approved' ? 'success' : app.status === 'rejected' ? 'danger' : 'warning'}">${app.status.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}</span></p>
                        </div>
                    </div>
                    <div style="margin-top: 20px;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h4>Submitted Documents</h4>
                            <button class="btn btn-info" onclick="viewDocuments(${applicationId})">View All Documents</button>
                        </div>
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-top: 10px;">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Recommendation Letter:</strong> ${app.has_recommendation ? '<span style="color: #27ae60;">✓ Submitted</span>' : '<span style="color: #e74c3c;">✗ Missing</span>'}</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Documents Verified:</strong> ${app.documents_verified ? '<span style="color: #27ae60;">✓ Verified</span>' : '<span style="color: #f39c12;">⚠ Pending Verification</span>'}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div style="text-align: right; margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">
                        ${app.status === 'submitted' || app.status === 'under_review' ? `
                            <button class="btn btn-success" onclick="updateStatus(${applicationId}, 'approved')">Approve Application</button>
                            <button class="btn btn-danger" onclick="updateStatus(${applicationId}, 'rejected')">Reject Application</button>
                        ` : ''}
                        <button class="btn btn-warning" onclick="sendNotification(${applicationId})">Send Notification</button>
                    </div>
                `;
                document.getElementById('applicationModal').style.display = 'block';
            } else {
                alert('Failed to load application details');
            }
        })
        .catch(error => {
            console.error('Error loading application:', error);
            alert('Failed to load application details');
        });
}

function viewDocuments(applicationId) {
    fetch(`../api/get_application_documents.php?application_id=${applicationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const app = data.application;
                const docs = data.documents;
                const labels = data.document_labels;
                
                let documentsHtml = '';
                
                // Required documents
                ['recommendation'].forEach(docType => {
                    const docLabel = labels[docType];
                    const hasDoc = docs[docType] && docs[docType].length > 0;
                    
                    documentsHtml += `
                        <div style="border: 1px solid #ddd; border-radius: 8px; padding: 15px; margin-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <h5 style="margin: 0; color: #333;">${docLabel}</h5>
                                ${hasDoc ? '<span style="color: #27ae60; font-weight: bold;">✓ Submitted</span>' : '<span style="color: #e74c3c; font-weight: bold;">✗ Missing</span>'}
                            </div>
                            ${hasDoc ? `
                                <div style="margin-top: 10px;">
                                    ${docs[docType].map(doc => `
                                        <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px; background: #f8f9fa; border-radius: 4px; margin-bottom: 8px;">
                                            <span>
                                                <strong>${doc.original_filename}</strong><br>
                                                <small>Uploaded: ${new Date(doc.upload_date).toLocaleString()} | Size: ${(doc.file_size / 1024).toFixed(1)} KB</small>
                                            </span>
                                            <div>
                                                <button class="btn btn-info" style="padding: 4px 8px; font-size: 0.8rem; margin-left: 5px;" onclick="viewDocument(${doc.id})">View</button>
                                                <button class="btn btn-primary" style="padding: 4px 8px; font-size: 0.8rem; margin-left: 5px;" onclick="downloadDocument(${doc.id})">Download</button>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            ` : '<p style="color: #666; margin-top: 10px; font-style: italic;">This required document has not been submitted.</p>'}
                        </div>
                    `;
                });
                
                // Document verification section
                const verificationHtml = `
                    <div style="border: 2px solid #007bff; border-radius: 8px; padding: 20px; margin-top: 20px; background: #f8f9ff;">
                        <h4 style="color: #007bff; margin-bottom: 15px;">Document Verification</h4>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <p style="margin: 0;"><strong>Status:</strong> ${app.documents_verified ? '<span style="color: #27ae60;">✓ Documents Verified</span>' : '<span style="color: #f39c12;">⚠ Pending Verification</span>'}</p>
                                ${app.documents_verified ? `
                                    <p style="margin: 5px 0 0 0;"><small>Verified on ${new Date(app.documents_verified_at).toLocaleString()} by ${app.verified_by_first_name} ${app.verified_by_last_name}</small></p>
                                ` : ''}
                            </div>
                            <div>
                                <button class="btn ${app.documents_verified ? 'btn-warning' : 'btn-success'}" onclick="toggleDocumentVerification(${applicationId}, ${!app.documents_verified})">
                                    ${app.documents_verified ? 'Mark as Unverified' : 'Mark as Verified'}
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                
                // Create modal
                const modalContent = `
                    <div style="max-width: 900px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 15px;">
                            <h2 style="margin: 0; color: #333;">Documents - ${app.first_name} ${app.last_name}</h2>
                            <button onclick="closeDocumentModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #999;">&times;</button>
                        </div>
                        <div style="margin-bottom: 20px;">
                            <p><strong>Scholarship:</strong> ${app.scholarship_title}</p>
                            <p><strong>Total Documents:</strong> ${data.total_documents}</p>
                        </div>
                        ${documentsHtml}
                        ${verificationHtml}
                    </div>
                `;
                
                const overlay = document.createElement('div');
                overlay.id = 'documentModal';
                overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1001; overflow-y: auto;';
                overlay.innerHTML = modalContent;
                document.body.appendChild(overlay);
                
                overlay.addEventListener('click', function(e) {
                    if (e.target === overlay) {
                        closeDocumentModal();
                    }
                });
            } else {
                alert(data.message || 'Failed to load documents');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load documents');
        });
}

function viewDocument(documentId) {
    window.open(`../api/download_document.php?id=${documentId}`, '_blank');
}

function downloadDocument(documentId) {
    window.location.href = `../api/download_document.php?id=${documentId}`;
}

function toggleDocumentVerification(applicationId, verified) {
    const action = verified ? 'verify' : 'unverify';
    if (confirm(`Are you sure you want to ${action} the documents for this application?`)) {
        const formData = new FormData();
        formData.append('application_id', applicationId);
        formData.append('verified', verified ? '1' : '0');
        
        fetch('../api/verify_documents.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                const app = new ScholarApp();
                app.showAlert(result.message, 'success');
                
                // Close and reopen document modal to refresh data
                closeDocumentModal();
                setTimeout(() => viewDocuments(applicationId), 500);
            } else {
                const app = new ScholarApp();
                app.showAlert(result.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            const app = new ScholarApp();
            app.showAlert('Failed to update verification status', 'danger');
        });
    }
}

function closeDocumentModal() {
    const modal = document.getElementById('documentModal');
    if (modal) {
        modal.remove();
    }
}

async function updateStatus(applicationId, status) {
    const action = status === 'approved' ? 'approve' : status === 'rejected' ? 'reject' : 'review';
    
    if (confirm(`Are you sure you want to ${action} this application?`)) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('application_id', applicationId);
        
        try {
            const response = await fetch('../api/quick_action.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            const app = new ScholarApp();
            
            if (result.success) {
                app.showAlert(result.message, 'success');
                
                // Update UI in table
                const tableRows = document.querySelectorAll('tbody tr');
                tableRows.forEach(row => {
                    const viewButton = row.querySelector('button[onclick*="' + applicationId + '"]');
                    if (viewButton) {
                        const statusCell = row.querySelector('.badge');
                        if (statusCell) {
                            const badgeClass = status === 'approved' ? 'badge-success' : 
                                               status === 'rejected' ? 'badge-danger' : 'badge-warning';
                            statusCell.className = `badge ${badgeClass}`;
                            statusCell.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                        }
                        
                        // Update action buttons
                        const actionCell = viewButton.closest('td');
                        if (status === 'approved' || status === 'rejected') {
                            // Remove approve/reject buttons, keep only view and notify
                            const approveBtn = actionCell.querySelector('button[onclick*="approved"]');
                            const rejectBtn = actionCell.querySelector('button[onclick*="rejected"]');
                            if (approveBtn) approveBtn.remove();
                            if (rejectBtn) rejectBtn.remove();
                        }
                    }
                });
                
                // Close modal if open
                const modal = document.getElementById('applicationModal');
                if (modal && modal.style.display === 'block') {
                    modal.style.display = 'none';
                }
                
                // Close document modal if open
                closeDocumentModal();
                
            } else {
                app.showAlert(result.message || `Failed to ${action} application`, 'danger');
            }
            
        } catch (error) {
            console.error('Error:', error);
            const app = new ScholarApp();
            app.showAlert(`Failed to ${action} application`, 'danger');
        }
    }
}

async function sendNotification(applicationId) {
    const message = prompt('Enter notification message:');
    if (message && message.trim()) {
        const formData = new FormData();
        formData.append('application_id', applicationId);
        formData.append('message', message.trim());
        
        try {
            const response = await fetch('../api/send_notification.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            const app = new ScholarApp();
            
            if (result.success) {
                app.showAlert('Notification sent successfully!', 'success');
            } else {
                app.showAlert(result.message || 'Failed to send notification', 'danger');
            }
            
        } catch (error) {
            console.error('Error:', error);
            const app = new ScholarApp();
            app.showAlert('Failed to send notification', 'danger');
        }
    }
}

function viewDocument(filename) {
    alert(`Would open document: ${filename}`);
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
    document.querySelector('.result-count').textContent = `Showing ${totalItems} applications`;
});
</script>

<?php include '../partials/footer.php'; ?>