<?php
session_start();
$pageTitle = "Browse Scholarships";

require_once 'includes/config.php';
require_once 'includes/db.php';

// Get real scholarships from database
$scholarships = fetchAll("
    SELECT id, title, description, amount, eligible_courses, min_gpa, requirements, deadline, slots, status
    FROM scholarships 
    WHERE status = 'active' AND deadline >= CURDATE()
    ORDER BY deadline ASC
") ?? [];

include 'partials/header.php';
?>

<div class="container" style="margin-top: 30px;">
    <h1 class="mb-20">Available Scholarships</h1>
    
    <!-- Filters Section -->
    <div class="filters">
        <form class="filter-form">
            <div class="filter-row">
                <div class="filter-group">
                    <label class="form-label">Search Keywords</label>
                    <input type="text" name="search" class="form-control search-input" placeholder="Search scholarships...">
                </div>
                <div class="filter-group">
                    <label class="form-label">Course/Program</label>
                    <select name="course" class="form-control form-select">
                        <option value="">All Courses</option>
                        <option value="Accounting">Accounting</option>
                        <option value="Education">Education</option>
                        <option value="Agriculture">Agriculture</option>
                        <option value="Criminology">Criminology</option>
                        <option value="Information Technology">Information Technology</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="form-label">Minimum GPA</label>
                    <select name="gpa" class="form-control form-select">
                        <option value="">Any GPA</option>
                        <option value="2.0">2.0 and above</option>
                        <option value="2.5">2.5 and above</option>
                        <option value="3.0">3.0 and above</option>
                        <option value="3.5">3.5 and above</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="form-label">Award Amount</label>
                    <select name="amount" class="form-control form-select">
                        <option value="">Any Amount</option>
                        <option value="1000-2999">₱1,000 - ₱2,999</option>
                        <option value="3000-4999">₱3,000 - ₱4,999</option>
                        <option value="5000+">₱5,000+</option>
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
        Showing <?php echo count($scholarships); ?> scholarship<?php echo count($scholarships) !== 1 ? 's' : ''; ?>
    </div>

    <!-- Scholarships Grid -->
    <div class="row" id="scholarships-grid">
        <?php if (empty($scholarships)): ?>
            <!-- No scholarships available -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body" style="padding: 60px; text-align: center; color: #666;">
                        <h3>No Active Scholarships</h3>
                        <p style="margin: 20px 0;">There are currently no active scholarships available. Please check back later for new opportunities.</p>
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin'): ?>
                            <a href="admin/scholarships.php" class="btn btn-primary">Add New Scholarships</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($scholarships as $scholarship): ?>
                <?php
                // Calculate days until deadline
                $deadline = new DateTime($scholarship['deadline']);
                $today = new DateTime();
                $daysLeft = $today->diff($deadline)->days;
                $isExpiringSoon = $daysLeft <= 7;
                
                // Generate keywords for filtering
                $keywords = strtolower($scholarship['title'] . ' ' . $scholarship['description'] . ' ' . $scholarship['eligible_courses']);
                
                // Determine deadline color
                $deadlineColor = $isExpiringSoon ? '#e74c3c' : ($daysLeft <= 30 ? '#f39c12' : '#27ae60');
                ?>
                <div class="col-md-6 filterable-item searchable-item" 
                     data-course="<?php echo htmlspecialchars($scholarship['eligible_courses']); ?>" 
                     data-gpa="<?php echo $scholarship['min_gpa']; ?>" 
                     data-amount="<?php echo $scholarship['amount']; ?>"
                     data-keywords="<?php echo htmlspecialchars($keywords); ?>">
                    <div class="card">
                        <div class="card-header">
                            <h3><?php echo htmlspecialchars($scholarship['title']); ?></h3>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px;">
                                <?php if ($isExpiringSoon): ?>
                                    <span class="badge badge-warning">Expires Soon</span>
                                <?php else: ?>
                                    <span class="badge badge-success">Active</span>
                                <?php endif; ?>
                                <strong style="color: #27ae60;">₱<?php echo number_format($scholarship['amount']); ?></strong>
                            </div>
                        </div>
                        <div class="card-body">
                            <p><strong>Eligible Courses:</strong> <?php echo htmlspecialchars($scholarship['eligible_courses']); ?></p>
                            <p><strong>GPA Requirement:</strong> <?php echo $scholarship['min_gpa']; ?> or higher</p>
                            <p><strong>Deadline:</strong> <span style="color: <?php echo $deadlineColor; ?>;"><?php echo date('F j, Y', strtotime($scholarship['deadline'])); ?></span></p>
                            <p><?php echo htmlspecialchars(substr($scholarship['description'], 0, 150)); ?><?php echo strlen($scholarship['description']) > 150 ? '...' : ''; ?></p>
                            <p><strong>Available Slots:</strong> <?php echo $scholarship['slots']; ?></p>
                            
                            <?php if (!empty($scholarship['requirements'])): ?>
                                <p><strong>Requirements:</strong> <small><?php echo htmlspecialchars(substr($scholarship['requirements'], 0, 100)); ?><?php echo strlen($scholarship['requirements']) > 100 ? '...' : ''; ?></small></p>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer">
                            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'student'): ?>
                                <?php
                                // Check if user already applied (simplified - in real app, query database)
                                $hasApplied = false; // This would be a database query
                                ?>
                                <?php if ($hasApplied): ?>
                                    <button class="btn btn-outline" disabled>Already Applied</button>
                                <?php else: ?>
                                    <a href="apply.php?id=<?php echo $scholarship['id']; ?>" class="btn btn-primary">Apply Now</a>
                                <?php endif; ?>
                                <button class="btn btn-outline" onclick="showDetails(<?php echo $scholarship['id']; ?>)">View Details</button>
                            <?php elseif (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin'): ?>
                                <a href="admin/scholarships.php" class="btn btn-primary">Manage</a>
                                <button class="btn btn-outline" onclick="showDetails(<?php echo $scholarship['id']; ?>)">View Details</button>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-primary">Login to Apply</a>
                                <button class="btn btn-outline" onclick="showDetails(<?php echo $scholarship['id']; ?>)">View Details</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- No Results Message -->
    <div id="no-results" class="text-center" style="display: none; padding: 40px;">
        <h3>No scholarships found</h3>
        <p>Try adjusting your filters or search terms to find more opportunities.</p>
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
            const keywords = item.dataset.keywords || '';
            const title = item.querySelector('h3').textContent.toLowerCase();
            const description = item.querySelector('.card-body').textContent.toLowerCase();
            const searchText = (keywords + ' ' + title + ' ' + description).toLowerCase();
            
            if (!searchText.includes(filterData.search)) {
                shouldShow = false;
            }
        }
        
        // Course filter
        if (filterData.course && shouldShow) {
            const itemCourses = item.dataset.course.toLowerCase();
            if (!itemCourses.includes(filterData.course.toLowerCase()) && itemCourses !== 'any') {
                shouldShow = false;
            }
        }
        
        // GPA filter
        if (filterData.gpa && shouldShow) {
            const itemGPA = parseFloat(item.dataset.gpa);
            const filterGPA = parseFloat(filterData.gpa);
            if (itemGPA < filterGPA) {
                shouldShow = false;
            }
        }
        
        // Amount filter
        if (filterData.amount && shouldShow) {
            const itemAmount = parseInt(item.dataset.amount);
            const amountRange = filterData.amount;
            
            if (amountRange === '1000-2999' && (itemAmount < 1000 || itemAmount > 2999)) {
                shouldShow = false;
            } else if (amountRange === '3000-4999' && (itemAmount < 3000 || itemAmount > 4999)) {
                shouldShow = false;
            } else if (amountRange === '5000+' && itemAmount < 5000) {
                shouldShow = false;
            }
        }
        
        item.style.display = shouldShow ? 'block' : 'none';
        if (shouldShow) visibleCount++;
    });
    
    // Update results count
    const resultCount = document.querySelector('.result-count');
    const noResults = document.getElementById('no-results');
    
    if (visibleCount === 0) {
        resultCount.textContent = 'No scholarships found';
        noResults.style.display = 'block';
    } else {
        resultCount.textContent = `Showing ${visibleCount} scholarship${visibleCount !== 1 ? 's' : ''}`;
        noResults.style.display = 'none';
    }
}

function showDetails(scholarshipId) {
    fetch(`api/get_scholarship_details.php?id=${scholarshipId}`)
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                const s = result.scholarship;
                const modalContent = `
                    <div style="max-width: 700px; margin: 20px auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #eee; padding-bottom: 15px;">
                            <h2 style="margin: 0; color: #333;">${s.title}</h2>
                            <button onclick="closeScholarshipModal()" style="background: none; border: none; font-size: 24px; cursor: pointer; color: #999;">&times;</button>
                        </div>
                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                            <div>
                                <div style="margin-bottom: 20px;">
                                    <h4 style="color: #666; margin-bottom: 10px;">Description</h4>
                                    <p style="line-height: 1.6;">${s.description}</p>
                                </div>
                                <div style="margin-bottom: 20px;">
                                    <h4 style="color: #666; margin-bottom: 10px;">Requirements</h4>
                                    <ul style="line-height: 1.6;">
                                        <li>Minimum GPA: <strong>${s.min_gpa}</strong></li>
                                        <li>Eligible Courses: <strong>${s.eligible_courses}</strong></li>
                                        ${s.requirements ? `<li>${s.requirements}</li>` : ''}
                                    </ul>
                                </div>
                                <div style="margin-bottom: 20px;">
                                    <h4 style="color: #666; margin-bottom: 10px;">How to Apply</h4>
                                    <ol style="line-height: 1.6;">
                                        <li>Create an account or log in</li>
                                        <li>Fill out the application form completely</li>
                                        <li>Upload required documents</li>
                                        <li>Submit before the deadline</li>
                                    </ol>
                                </div>
                            </div>
                            <div>
                                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                                    <div style="text-align: center; margin-bottom: 15px;">
                                        <div style="font-size: 2rem; color: #27ae60; font-weight: bold;">₱${parseInt(s.amount).toLocaleString()}</div>
                                        <div style="color: #666; font-size: 0.9rem;">Scholarship Amount</div>
                                    </div>
                                    <div style="border-top: 1px solid #dee2e6; padding-top: 15px;">
                                        <p style="margin: 0; margin-bottom: 10px;"><strong>Deadline:</strong><br>${new Date(s.deadline).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric'})}</p>
                                        <p style="margin: 0; margin-bottom: 10px;"><strong>Available Slots:</strong><br>${s.slots}</p>
                                        <p style="margin: 0;"><strong>Status:</strong><br><span style="padding: 4px 8px; border-radius: 4px; background: ${s.status === 'active' ? '#d4edda' : '#f8d7da'}; color: ${s.status === 'active' ? '#155724' : '#721c24'};">${s.status.charAt(0).toUpperCase() + s.status.slice(1)}</span></p>
                                    </div>
                                </div>
                                <div style="text-align: center;">
                                    ${window.userRole === 'student' ? `<a href="apply.php?id=${s.id}" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;">Apply Now</a>` : ''}
                                    ${!window.userRole ? `<a href="login.php" class="btn btn-primary" style="width: 100%; margin-bottom: 10px;">Login to Apply</a>` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                
                const overlay = document.createElement('div');
                overlay.id = 'scholarshipDetailModal';
                overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 1000; overflow-y: auto;';
                overlay.innerHTML = modalContent;
                document.body.appendChild(overlay);
                
                overlay.addEventListener('click', function(e) {
                    if (e.target === overlay) {
                        closeScholarshipModal();
                    }
                });
            } else {
                alert(result.message || 'Failed to load scholarship details');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to load scholarship details');
        });
}

function closeScholarshipModal() {
    const modal = document.getElementById('scholarshipDetailModal');
    if (modal) {
        modal.remove();
    }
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
    document.querySelector('.result-count').textContent = `Showing ${totalItems} scholarships`;
});
</script>

<?php include 'partials/footer.php'; ?>