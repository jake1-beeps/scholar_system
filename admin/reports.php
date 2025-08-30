<?php
session_start();
$pageTitle = "Reports & Analytics";

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

require_once '../includes/config.php';
require_once '../includes/db.php';

// Get real analytics data
$last30Days = date('Y-m-d', strtotime('-30 days'));
$newApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE created_at >= :date", ['date' => $last30Days])['count'] ?? 0;
$approvedApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE status = 'approved' AND updated_at >= :date", ['date' => $last30Days])['count'] ?? 0;
$rejectedApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE status = 'rejected' AND updated_at >= :date", ['date' => $last30Days])['count'] ?? 0;
$pendingApplications = fetchOne("SELECT COUNT(*) as count FROM applications WHERE status IN ('submitted', 'under_review')")['count'] ?? 0;

// Get popular scholarships
$popularScholarships = fetchAll("
    SELECT s.title, COUNT(a.id) as application_count
    FROM scholarships s 
    LEFT JOIN applications a ON s.id = a.scholarship_id
    GROUP BY s.id, s.title
    ORDER BY application_count DESC
    LIMIT 3
") ?? [];

// Get course distribution
$courseDistribution = fetchAll("
    SELECT course, COUNT(*) as count,
           ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM applications)), 1) as percentage
    FROM applications 
    WHERE course IS NOT NULL
    GROUP BY course
    ORDER BY count DESC
    LIMIT 5
") ?? [];

// Get financial data
$totalAwards = fetchOne("SELECT COALESCE(SUM(s.amount), 0) as total FROM applications a JOIN scholarships s ON a.scholarship_id = s.id WHERE a.status = 'approved'")['total'] ?? 0;
$thisMonthAwards = fetchOne("SELECT COALESCE(SUM(s.amount), 0) as total FROM applications a JOIN scholarships s ON a.scholarship_id = s.id WHERE a.status = 'approved' AND a.updated_at >= :date", ['date' => date('Y-m-01')])['total'] ?? 0;
$pendingCommitments = fetchOne("SELECT COALESCE(SUM(s.amount), 0) as total FROM applications a JOIN scholarships s ON a.scholarship_id = s.id WHERE a.status IN ('submitted', 'under_review')")['total'] ?? 0;
$totalApprovedCount = fetchOne("SELECT COUNT(*) as count FROM applications WHERE status = 'approved'")['count'] ?? 0;
$averageAward = $totalApprovedCount > 0 ? round($totalAwards / $totalApprovedCount) : 0;

// Get all scholarships for filter dropdown
$allScholarships = fetchAll("SELECT id, title FROM scholarships ORDER BY title") ?? [];

include '../partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1>Reports & Analytics</h1>
        <div>
            <a href="dashboard.php" class="btn btn-outline">← Back to Dashboard</a>
        </div>
    </div>

    <!-- Report Generation -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h3>Generate Reports</h3>
                </div>
                <div class="card-body">
                    <form id="reportForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Report Type *</label>
                                    <select name="report_type" class="form-control form-select" required>
                                        <option value="">Select Report Type</option>
                                        <option value="applications">All Applications</option>
                                        <option value="approved_scholars">Approved Scholars</option>
                                        <option value="rejected_applications">Rejected Applications</option>
                                        <option value="scholarship_summary">Scholarship Summary</option>
                                        <option value="user_statistics">User Statistics</option>
                                        <option value="financial_report">Financial Report</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Export Format *</label>
                                    <select name="format" class="form-control form-select" required>
                                        <option value="pdf">PDF</option>
                                        <option value="excel">Excel (XLSX)</option>
                                        <option value="csv">CSV</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Date From</label>
                                    <input type="date" name="date_from" class="form-control">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Date To</label>
                                    <input type="date" name="date_to" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Filter by Scholarship (Optional)</label>
                            <select name="scholarship_filter" class="form-control form-select">
                                <option value="">All Scholarships</option>
                                <?php foreach ($allScholarships as $scholarship): ?>
                                    <option value="<?php echo $scholarship['id']; ?>"><?php echo htmlspecialchars($scholarship['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Filter by Course (Optional)</label>
                            <select name="course_filter" class="form-control form-select">
                                <option value="">All Courses</option>
                                <option value="Accounting">Accounting</option>
                                <option value="Education">Education</option>
                                <option value="Agriculture">Agriculture</option>
                                <option value="Criminology">Criminology</option>
                                <option value="Information Technology">Information Technology</option>
                            </select>
                        </div>

                        <div style="text-align: right; margin-top: 20px;">
                            <button type="submit" class="btn btn-primary">Generate Report</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Quick Reports -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h3>Quick Reports</h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <button class="btn btn-outline" onclick="generateQuickReport('pending_applications')">
                            📋 Pending Applications
                        </button>
                        <button class="btn btn-outline" onclick="generateQuickReport('recent_approvals')">
                            ✅ Recent Approvals (Last 7 days)
                        </button>
                        <button class="btn btn-outline" onclick="generateQuickReport('scholarship_stats')">
                            📊 Scholarship Statistics
                        </button>
                        <button class="btn btn-outline" onclick="generateQuickReport('monthly_summary')">
                            📅 Monthly Summary
                        </button>
                        <button class="btn btn-outline" onclick="generateQuickReport('user_registrations')">
                            👥 New User Registrations
                        </button>
                    </div>
                </div>
            </div>

            <!-- Recent Reports -->
            <div class="card" style="margin-top: 20px;">
                <div class="card-header">
                    <h3>Recent Reports</h3>
                </div>
                <div class="card-body">
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <div style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                            <strong>All Applications</strong><br>
                            <small style="color: #666;">Generated on 2024-01-15</small><br>
                            <a href="#" onclick="downloadReport('applications_2024-01-15.pdf')" style="font-size: 0.85rem;">Download PDF</a>
                        </div>
                        <div style="border-bottom: 1px solid #eee; padding-bottom: 10px;">
                            <strong>Approved Scholars</strong><br>
                            <small style="color: #666;">Generated on 2024-01-14</small><br>
                            <a href="#" onclick="downloadReport('approved_2024-01-14.xlsx')" style="font-size: 0.85rem;">Download Excel</a>
                        </div>
                        <div>
                            <strong>Monthly Summary</strong><br>
                            <small style="color: #666;">Generated on 2024-01-13</small><br>
                            <a href="#" onclick="downloadReport('monthly_2024-01-13.pdf')" style="font-size: 0.85rem;">Download PDF</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Analytics Dashboard -->
    <div class="card" style="margin-top: 30px;">
        <div class="card-header">
            <h3>Analytics Overview</h3>
        </div>
        <div class="card-body">
            <div class="row">
                <!-- Application Trends -->
                <div class="col-md-6">
                    <h4>Application Trends (Last 30 Days)</h4>
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                        <div class="row">
                            <div class="col text-center">
                                <div style="font-size: 1.5rem; font-weight: bold; color: #3498db;"><?php echo $newApplications; ?></div>
                                <div style="font-size: 0.85rem; color: #666;">New Applications</div>
                            </div>
                            <div class="col text-center">
                                <div style="font-size: 1.5rem; font-weight: bold; color: #27ae60;"><?php echo $approvedApplications; ?></div>
                                <div style="font-size: 0.85rem; color: #666;">Approved</div>
                            </div>
                            <div class="col text-center">
                                <div style="font-size: 1.5rem; font-weight: bold; color: #e74c3c;"><?php echo $rejectedApplications; ?></div>
                                <div style="font-size: 0.85rem; color: #666;">Rejected</div>
                            </div>
                            <div class="col text-center">
                                <div style="font-size: 1.5rem; font-weight: bold; color: #f39c12;"><?php echo $pendingApplications; ?></div>
                                <div style="font-size: 0.85rem; color: #666;">Pending</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Popular Scholarships -->
                <div class="col-md-6">
                    <h4>Most Popular Scholarships</h4>
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                        <?php if (empty($popularScholarships)): ?>
                            <div style="text-align: center; color: #666;">
                                <p>No scholarship data available</p>
                            </div>
                        <?php else: ?>
                            <?php 
                            $maxApplications = max(array_column($popularScholarships, 'application_count'));
                            $colors = ['#3498db', '#27ae60', '#f39c12'];
                            ?>
                            <?php foreach ($popularScholarships as $index => $scholarship): ?>
                                <div style="margin-bottom: 15px;">
                                    <div style="display: flex; justify-content: space-between;">
                                        <span><?php echo htmlspecialchars($scholarship['title']); ?></span>
                                        <strong><?php echo $scholarship['application_count']; ?> applications</strong>
                                    </div>
                                    <div style="background: #e0e0e0; height: 8px; border-radius: 4px; margin-top: 5px;">
                                        <?php 
                                        $percentage = $maxApplications > 0 ? ($scholarship['application_count'] / $maxApplications) * 100 : 0;
                                        $color = $colors[$index % count($colors)];
                                        ?>
                                        <div style="background: <?php echo $color; ?>; width: <?php echo $percentage; ?>%; height: 100%; border-radius: 4px;"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="row" style="margin-top: 30px;">
                <!-- Course Distribution -->
                <div class="col-md-6">
                    <h4>Applications by Course</h4>
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                        <?php if (empty($courseDistribution)): ?>
                            <div style="text-align: center; color: #666;">
                                <p>No course data available</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($courseDistribution as $course): ?>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                    <span><?php echo htmlspecialchars($course['course']); ?></span>
                                    <span><?php echo $course['percentage']; ?>%</span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Financial Summary -->
                <div class="col-md-6">
                    <h4>Financial Summary</h4>
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 8px;">
                        <div style="margin-bottom: 15px;">
                            <strong>Total Awards Distributed:</strong>
                            <div style="font-size: 1.5rem; color: #27ae60; font-weight: bold;">₱<?php echo number_format($totalAwards); ?></div>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong>This Month:</strong>
                            <div style="font-size: 1.2rem; color: #3498db; font-weight: bold;">₱<?php echo number_format($thisMonthAwards); ?></div>
                        </div>
                        <div style="margin-bottom: 15px;">
                            <strong>Pending Commitments:</strong>
                            <div style="font-size: 1rem; color: #f39c12; font-weight: bold;">₱<?php echo number_format($pendingCommitments); ?></div>
                        </div>
                        <div>
                            <strong>Average Award Amount:</strong>
                            <div style="font-size: 1rem; font-weight: bold;">₱<?php echo number_format($averageAward); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Handle report form submission
document.getElementById('reportForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    
    submitBtn.textContent = 'Generating...';
    submitBtn.disabled = true;
    
    try {
        const response = await fetch('../api/generate_report.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            const app = new ScholarApp();
            app.showAlert(`Report generated successfully! Found ${result.total_records} records. Downloading ${result.filename}...`, 'success');
            
            // Create and download the report data as CSV for now
            if (formData.get('format') === 'csv') {
                downloadCSV(result.data, result.filename);
            } else {
                // For PDF/Excel, show success message
                app.showAlert(`${result.filename} would be downloaded in a real implementation`, 'info');
            }
        } else {
            const app = new ScholarApp();
            app.showAlert(result.message || 'Failed to generate report', 'danger');
        }
        
    } catch (error) {
        console.error('Error:', error);
        const app = new ScholarApp();
        app.showAlert('Failed to generate report', 'danger');
    } finally {
        submitBtn.textContent = 'Generate Report';
        submitBtn.disabled = false;
    }
});

async function generateQuickReport(reportType) {
    const app = new ScholarApp();
    app.showAlert(`Generating ${reportType.replace('_', ' ')} report...`, 'info');
    
    try {
        const response = await fetch(`../api/quick_report.php?type=${reportType}`);
        const result = await response.json();
        
        if (result.success) {
            app.showAlert(`Quick report generated! Found ${result.total_records} records. ${result.filename} would be downloaded in a real implementation.`, 'success');
        } else {
            app.showAlert(result.message || 'Failed to generate quick report', 'danger');
        }
    } catch (error) {
        console.error('Error:', error);
        app.showAlert('Failed to generate quick report', 'danger');
    }
}

function downloadCSV(data, filename) {
    if (!data || data.length === 0) {
        alert('No data available to download');
        return;
    }
    
    // Convert data to CSV
    const headers = Object.keys(data[0]);
    const csvContent = [
        headers.join(','),
        ...data.map(row => headers.map(header => {
            const value = row[header] || '';
            return `"${String(value).replace(/"/g, '""')}"`;
        }).join(','))
    ].join('\n');
    
    // Create and download file
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);
}

function downloadReport(fileName) {
    alert(`Report download would start: ${fileName}`);
}

// Set default dates
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date();
    const thirtyDaysAgo = new Date(today.getTime() - (30 * 24 * 60 * 60 * 1000));
    
    document.querySelector('input[name="date_to"]').value = today.toISOString().split('T')[0];
    document.querySelector('input[name="date_from"]').value = thirtyDaysAgo.toISOString().split('T')[0];
});
</script>

<?php include '../partials/footer.php'; ?>