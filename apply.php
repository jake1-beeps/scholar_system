<?php
session_start();
$pageTitle = "Apply for Scholarship";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if scholarship ID is provided
$scholarship_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$scholarship_id) {
    header('Location: scholarships.php');
    exit;
}

require_once 'includes/config.php';
require_once 'includes/db.php';

// Get real scholarship data from database
$scholarship = fetchOne("
    SELECT id, title, description, amount, eligible_courses, min_gpa, requirements, deadline, slots, status
    FROM scholarships 
    WHERE id = :id AND status = 'active' AND deadline >= CURDATE()
", ['id' => $scholarship_id]);

if (!$scholarship) {
    header('Location: scholarships.php');
    exit;
}

include 'partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Apply for Scholarship</h1>
        <a href="scholarships.php" class="btn btn-outline">← Back to Scholarships</a>
    </div>

    <!-- Scholarship Info -->
    <div class="card" style="margin-bottom: 30px;">
        <div class="card-header">
            <h2><?php echo htmlspecialchars($scholarship['title']); ?></h2>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-8">
                    <p><strong>Description:</strong> <?php echo htmlspecialchars($scholarship['description']); ?></p>
                    <p><strong>Eligible Courses:</strong> <?php echo htmlspecialchars($scholarship['eligible_courses']); ?></p>
                    <p><strong>Minimum GPA:</strong> <?php echo $scholarship['min_gpa']; ?></p>
                    <?php if (!empty($scholarship['requirements'])): ?>
                        <p><strong>Additional Requirements:</strong> <?php echo htmlspecialchars($scholarship['requirements']); ?></p>
                    <?php endif; ?>
                    <p><strong>Available Slots:</strong> <?php echo $scholarship['slots']; ?></p>
                </div>
                <div class="col-md-4 text-right">
                    <div style="font-size: 2rem; color: #27ae60; font-weight: bold;">₱<?php echo number_format($scholarship['amount']); ?></div>
                    <p><strong>Deadline:</strong> <span style="color: #e74c3c;"><?php echo date('F j, Y', strtotime($scholarship['deadline'])); ?></span></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Application Form -->
    <div class="card">
        <div class="card-header">
            <h3>Application Form</h3>
            <p style="margin: 10px 0 0 0; color: #666;">Please fill out all required fields accurately</p>
        </div>
        <div class="card-body">
            <form id="applicationForm" class="needs-validation" novalidate enctype="multipart/form-data">
                <input type="hidden" name="scholarship_id" value="<?php echo $scholarship_id; ?>">
                
                <!-- Personal Information -->
                <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px;">Personal Information</h4>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" name="phone" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Complete Address *</label>
                    <textarea name="address" class="form-control" rows="3" required></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Date of Birth *</label>
                    <input type="date" name="date_of_birth" class="form-control" required>
                </div>

                <!-- Academic Information -->
                <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin: 40px 0 20px 0;">Academic Information</h4>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Current Course/Program *</label>
                            <select name="course" class="form-control form-select" required>
                                <option value="">Select Course</option>
                                <option value="Accounting">Accounting</option>
                                <option value="Education">Education</option>
                                <option value="Agriculture">Agriculture</option>
                                <option value="Criminology">Criminology</option>
                                <option value="Information Technology">Information Technology</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Year Level *</label>
                            <select name="year_level" class="form-control form-select" required>
                                <option value="">Select Year</option>
                                <option value="1st Year">1st Year</option>
                                <option value="2nd Year">2nd Year</option>
                                <option value="3rd Year">3rd Year</option>
                                <option value="4th Year">4th Year</option>
                                <option value="Graduate">Graduate</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Current GPA *</label>
                            <input type="number" name="gpa" class="form-control" min="0" max="4" step="0.01" placeholder="e.g., 3.75" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">School/University *</label>
                            <input type="text" name="school" class="form-control" required>
                        </div>
                    </div>
                </div>

                <!-- Financial Information -->
                <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin: 40px 0 20px 0;">Financial Information</h4>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Annual Family Income *</label>
                            <select name="family_income" class="form-control form-select" required>
                                <option value="">Select Income Range</option>
                                <option value="Below ₱20,000">Below ₱20,000</option>
                                <option value="₱20,000 - ₱40,000">₱20,000 - ₱40,000</option>
                                <option value="₱40,000 - ₱60,000">₱40,000 - ₱60,000</option>
                                <option value="₱60,000 - ₱80,000">₱60,000 - ₱80,000</option>
                                <option value="Above ₱80,000">Above ₱80,000</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label">Number of Family Members *</label>
                            <input type="number" name="family_members" class="form-control" min="1" required>
                        </div>
                    </div>
                </div>

                <!-- Document Upload -->
                <h4 style="border-bottom: 2px solid #eee; padding-bottom: 10px; margin: 40px 0 20px 0;">Required Documents</h4>
                
                <div class="form-group">
                    <label class="form-label">Recommendation Letter *</label>
                    <div class="file-upload">
                        <input type="file" name="recommendation" accept=".pdf,.jpg,.jpeg,.png" required>
                        <label class="file-upload-label">Click to upload recommendation letter (PDF, JPG, PNG)</label>
                    </div>
                    <small class="form-text">From a teacher, employer, or community leader. Maximum file size: 5MB</small>
                </div>

                <!-- Terms and Conditions -->
                <div class="form-group" style="margin-top: 40px;">
                    <label style="display: flex; align-items: flex-start; gap: 10px;">
                        <input type="checkbox" name="terms" style="margin-top: 4px;" required>
                        <span>I hereby certify that all information provided in this application is true and accurate to the best of my knowledge. I understand that any false information may result in disqualification from the scholarship program. *</span>
                    </label>
                </div>

                <div class="form-group">
                    <label style="display: flex; align-items: flex-start; gap: 10px;">
                        <input type="checkbox" name="consent" style="margin-top: 4px;" required>
                        <span>I consent to the collection, processing, and use of my personal data for the scholarship application review process. *</span>
                    </label>
                </div>

                <!-- Submit Button -->
                <div style="text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee;">
                    <button type="submit" class="btn btn-primary">Submit Application</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Character count for textareas
function setupCharacterCount(textareaName, countId, maxLength) {
    const textarea = document.querySelector(`textarea[name="${textareaName}"]`);
    const counter = document.getElementById(countId);
    
    textarea.addEventListener('input', function() {
        const remaining = maxLength - this.value.length;
        counter.textContent = remaining;
        counter.style.color = remaining < 100 ? '#e74c3c' : '#666';
    });
}

// Character count setup removed - no essays in form

// Form submission
document.getElementById('applicationForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    
    submitBtn.textContent = 'Submitting Application...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('api/submit_application.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        const app = new ScholarApp();
        if (result.success) {
            app.showAlert(result.message, 'success');
            setTimeout(() => {
                window.location.href = 'user/dashboard.php';
            }, 2000);
        } else {
            app.showAlert(result.message, 'danger');
        }
        
    } catch (error) {
        const app = new ScholarApp();
        app.showAlert('Failed to submit application. Please try again.', 'danger');
        console.error('Error:', error);
    } finally {
        submitBtn.textContent = 'Submit Application';
        submitBtn.disabled = false;
    }
});

// Form validation helper
function validateRequiredFields() {
    const form = document.getElementById('applicationForm');
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.style.borderColor = '#e74c3c';
            isValid = false;
        } else {
            field.style.borderColor = '#ddd';
        }
    });
    
    if (!isValid) {
        const app = new ScholarApp();
        app.showAlert('Please fill in all required fields', 'warning');
    }
    
    return isValid;
}
</script>

<?php include 'partials/footer.php'; ?>