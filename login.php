<?php
session_start();
$pageTitle = "Login";

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['user_role'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
    exit;
}

include 'partials/header.php';
?>

<div class="container" style="max-width: 500px; margin-top: 50px;">
    <div class="card">
        <div class="card-header text-center">
            <h2>Login to Your Account</h2>
        </div>
        <div class="card-body">
            <form id="loginForm" class="needs-validation" novalidate>
                <div class="form-group">
                    <label class="form-label" for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox" name="remember_me" style="margin: 0;">
                        Remember me
                    </label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 20px;">
                    Login
                </button>
            </form>

            <div class="text-center">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
                <p><a href="forgot-password.php">Forgot your password?</a></p>
            </div>
        </div>
    </div>
</div>

<script>
// Login form handling
document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    
    submitBtn.textContent = 'Logging in...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('api/login.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            window.location.href = result.redirect;
        } else {
            // Show error message
            const app = new ScholarApp();
            app.showAlert(result.message || 'Login failed. Please try again.', 'danger');
        }
    } catch (error) {
        const app = new ScholarApp();
        app.showAlert('Network error. Please try again.', 'danger');
    } finally {
        submitBtn.textContent = 'Login';
        submitBtn.disabled = false;
    }
});
</script>

<?php include 'partials/footer.php'; ?>