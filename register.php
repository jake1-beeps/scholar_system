<?php
session_start();
$pageTitle = "Register";

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['user_role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}

include 'partials/header.php';
?>

<div class="container" style="max-width: 600px; margin-top: 50px;">
    <div class="card">
        <div class="card-header text-center">
            <h2>Create Your Account</h2>
            <p style="margin: 10px 0 0 0; color: #666;">Join our scholarship community today</p>
        </div>
        <div class="card-body">
            <form id="registerForm" class="needs-validation" novalidate>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="first_name">First Name *</label>
                            <input type="text" id="first_name" name="first_name" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="last_name">Last Name *</label>
                            <input type="text" id="last_name" name="last_name" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="password">Password *</label>
                            <input type="password" id="password" name="password" class="form-control" minlength="8" required>
                            <small class="form-text">Minimum 8 characters</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="confirm_password">Confirm Password *</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone">Phone Number *</label>
                    <input type="tel" id="phone" name="phone" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="date_of_birth">Date of Birth *</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" required>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="course">Course/Program *</label>
                            <select id="course" name="course" class="form-control form-select" required>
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
                            <label class="form-label" for="year_level">Year Level *</label>
                            <select id="year_level" name="year_level" class="form-control form-select" required>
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

                <div class="form-group">
                    <label class="form-label" for="gpa">Current GPA *</label>
                    <input type="number" id="gpa" name="gpa" class="form-control" min="0" max="4" step="0.01" placeholder="e.g., 3.75" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address">Complete Address *</label>
                    <textarea id="address" name="address" class="form-control" rows="3" required></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="family_income">Annual Family Income *</label>
                            <select id="family_income" name="family_income" class="form-control form-select" required>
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
                            <label class="form-label" for="family_members">Number of Family Members *</label>
                            <input type="number" id="family_members" name="family_members" class="form-control" min="1" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label style="display: flex; align-items: flex-start; gap: 10px;">
                        <input type="checkbox" name="terms" style="margin-top: 4px;" required>
                        <span>I agree to the <a href="#" target="_blank">Terms of Service</a> and <a href="#" target="_blank">Privacy Policy</a> *</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 20px;">
                    Create Account
                </button>
            </form>

            <div class="text-center">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </div>
    </div>
</div>

<script>
// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    
    if (password !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

// Registration form handling
document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    
    // Check password confirmation
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (password !== confirmPassword) {
        const app = new ScholarApp();
        app.showAlert('Passwords do not match', 'danger');
        return;
    }
    
    submitBtn.textContent = 'Creating Account...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('api/register.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            const app = new ScholarApp();
            app.showAlert('Account created successfully! Please login.', 'success');
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 2000);
        } else {
            const app = new ScholarApp();
            app.showAlert(result.message || 'Registration failed. Please try again.', 'danger');
        }
    } catch (error) {
        const app = new ScholarApp();
        app.showAlert('Network error. Please try again.', 'danger');
    } finally {
        submitBtn.textContent = 'Create Account';
        submitBtn.disabled = false;
    }
});
</script>

<?php include 'partials/footer.php'; ?>