<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'industry') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Fetch industry user data
$stmt = $conn->prepare("SELECT * FROM industry WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$industry = $result->fetch_assoc();
$stmt->close();

// Handle job post submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'create') {
    $job_title = trim($_POST['job_title']);
    $job_type = trim($_POST['job_type']);
    $location = trim($_POST['location']);
    $salary_range = trim($_POST['salary_range']);
    $job_description = trim($_POST['job_description']);
    $requirements = trim($_POST['requirements']);
    $responsibilities = trim($_POST['responsibilities']);
    $benefits = trim($_POST['benefits']);
    $application_deadline = $_POST['application_deadline'];
    $positions_available = intval($_POST['positions_available']);
    
    $insert_sql = "INSERT INTO job_posts (industry_id, job_title, job_type, location, salary_range, 
                   job_description, requirements, responsibilities, benefits, application_deadline, 
                   positions_available, status, created_at) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
    
    if ($stmt = $conn->prepare($insert_sql)) {
        $stmt->bind_param("isssssssssi", $user_id, $job_title, $job_type, $location, $salary_range, 
                         $job_description, $requirements, $responsibilities, $benefits, 
                         $application_deadline, $positions_available);
        
        if ($stmt->execute()) {
            $success = "Job posted successfully! It is now <strong>pending admin approval</strong> before going live.";
        } else {
            $error = "Error posting job: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle job deletion
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $job_id = intval($_POST['job_id']);
    $delete_sql = "DELETE FROM job_posts WHERE id = ? AND industry_id = ?";
    
    if ($stmt = $conn->prepare($delete_sql)) {
        $stmt->bind_param("ii", $job_id, $user_id);
        if ($stmt->execute()) {
            $success = "Job deleted successfully!";
        }
        $stmt->close();
    }
}

// Handle job status toggle
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'toggle_status') {
    $job_id = intval($_POST['job_id']);

    // Fetch the current status from DB — never trust the client for this
    $cur_stmt = $conn->prepare("SELECT status FROM job_posts WHERE id = ? AND industry_id = ?");
    $cur_stmt->bind_param("ii", $job_id, $user_id);
    $cur_stmt->execute();
    $cur_result = $cur_stmt->get_result()->fetch_assoc();
    $cur_stmt->close();

    if ($cur_result) {
        $current_status = $cur_result['status'];

        if ($current_status === 'approved') {
            // Closing an approved job
            $new_status = 'closed';
            $toggle_msg = "Job posting closed successfully.";
        } elseif ($current_status === 'rejected') {
            // Reopening a rejected job must go back to pending for admin re-approval
            $new_status = 'pending';
            $toggle_msg = "Job posting resubmitted for admin approval.";
        } elseif ($current_status === 'closed') {
            // Reopening a closed job also needs re-approval
            $new_status = 'pending';
            $toggle_msg = "Job posting resubmitted for admin approval.";
        }
        // 'pending' jobs have no toggle action exposed in the UI, so no else needed

        if (isset($new_status)) {
            $update_sql = "UPDATE job_posts SET status = ? WHERE id = ? AND industry_id = ?";
            if ($stmt = $conn->prepare($update_sql)) {
                $stmt->bind_param("sii", $new_status, $job_id, $user_id);
                $stmt->execute();
                $stmt->close();
                $success = $toggle_msg;
            }
        }
    }
}

// Fetch all job posts for this industry
$jobs_sql = "SELECT jp.*, 
             (SELECT COUNT(*) FROM applications WHERE job_id = jp.id) as application_count
             FROM job_posts jp 
             WHERE jp.industry_id = ? 
             ORDER BY jp.created_at DESC";
$stmt = $conn->prepare($jobs_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$jobs_result = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post Jobs - CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        html, body { height: auto !important; overflow-y: auto !important; }
        .form-label { font-weight: 600; color: #374151; }
    </style>
</head>
<body class="dashboard-body">

    <?php $current_page = 'jobs'; $is_complete = true; include '_industry_sidebar.php'; ?>

    <main class="dashboard-main">

        <header class="top-bar">
            <h2><i class="fas fa-briefcase me-2"></i>Post Jobs</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($industry['company_name'] ?? 'Partner'); ?></strong></span>
            </div>
        </header>

        <section class="content-wrapper">

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card-panel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="card-heading" style="border:none;padding:0;margin:0;">All Job Postings</div>
                    <button class="btn-primary-caps" data-bs-toggle="modal" data-bs-target="#createJobModal">
                        <i class="fas fa-plus me-1"></i> Post New Job
                    </button>
                </div>

                <?php if ($jobs_result->num_rows > 0): ?>
                    <?php while ($job = $jobs_result->fetch_assoc()): ?>
                    <div class="job-card">
                        <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
                            <div class="flex-grow-1">
                                <div class="job-title mb-1"><?php echo htmlspecialchars($job['job_title']); ?></div>
                                <div class="mb-2">
                                    <span class="meta-chip"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($job['location']); ?></span>
                                    <span class="meta-chip"><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($job['job_type']); ?></span>
                                    <span class="meta-chip"><i class="fas fa-money-bill me-1"></i><?php echo htmlspecialchars($job['salary_range']); ?></span>
                                    <span class="meta-chip"><i class="fas fa-calendar me-1"></i>Deadline: <?php echo date('M d, Y', strtotime($job['application_deadline'])); ?></span>
                                </div>
                                <p class="text-muted small mb-2"><?php echo nl2br(htmlspecialchars(substr($job['job_description'], 0, 180))); ?>...</p>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="pill pill-<?php echo $job['status'] === 'approved' ? 'approved' : ($job['status'] === 'rejected' ? 'rejected' : 'pending'); ?>">
                                        <?php echo ucfirst($job['status']); ?>
                                    </span>
                                    <span class="text-muted small"><i class="fas fa-users me-1"></i><?php echo $job['application_count']; ?> Applications</span>
                                    <span class="text-muted small"><i class="fas fa-bullseye me-1"></i><?php echo $job['positions_available']; ?> Positions</span>
                                </div>
                            </div>
                            <div class="d-flex flex-column gap-2" style="min-width:120px;">
                                <a href="view-applications.php?job_id=<?php echo $job['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-users me-1"></i>Applications
                                </a>
                                <?php if ($job['status'] === 'approved' || $job['status'] === 'rejected' || $job['status'] === 'closed'): ?>
                                <form method="POST">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-warning w-100">
                                        <?php if ($job['status'] === 'approved'): ?>
                                            Close
                                        <?php elseif ($job['status'] === 'rejected'): ?>
                                            Resubmit for Approval
                                        <?php else: ?>
                                            Reopen
                                        <?php endif; ?>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" onsubmit="return confirm('Delete this job posting?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="job_id" value="<?php echo $job['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger w-100">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state" style="text-align:center;padding:3rem 1rem;color:#9ca3af;">
                        <i class="fas fa-briefcase" style="font-size:3rem;margin-bottom:1rem;display:block;"></i>
                        <h5>No Job Postings Yet</h5>
                        <p>Start attracting talented alumni by posting your first job!</p>
                        <button class="btn-primary-caps mt-2" data-bs-toggle="modal" data-bs-target="#createJobModal">
                            <i class="fas fa-plus me-1"></i> Post Your First Job
                        </button>
                    </div>
                <?php endif; ?>
            </div>

        </section>
    </main>

    <!-- Create Job Modal -->
<div class="modal fade" id="createJobModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <form method="POST" class="modal-content">
                <div class="modal-header" style="background:var(--primary);color:white;">
                    <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Create New Job Post</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                
                <div class="modal-body">
                    <input type="hidden" name="action" value="create">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label fw-bold">Job Title *</label>
                            <input type="text" name="job_title" class="form-control" placeholder="e.g., Software Developer" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Positions Available *</label>
                            <input type="number" name="positions_available" class="form-control" value="1" min="1" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Job Type *</label>
                            <select name="job_type" class="form-select" required>
                                <option value="">Select Type</option>
                                <option>Contractual</option><option>Probitionary</option><option>Regular</option><option>On-Call</option><option>Project-Based</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Location *</label>
                            <input type="text" name="location" class="form-control" placeholder="e.g., Manila, Philippines" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-bold">Salary Range *</label>
                            <input type="text" name="salary_range" class="form-control" placeholder="e.g., ₱30,000 - ₱50,000" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Application Deadline *</label>
                        <input type="date" name="application_deadline" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Job Description *</label>
                        <textarea name="job_description" class="form-control" rows="4" placeholder="Describe the role..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Requirements *</label>
                        <textarea name="requirements" class="form-control" rows="4" placeholder="List required qualifications..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Responsibilities</label>
                        <textarea name="responsibilities" class="form-control" rows="3" placeholder="What will the employee be doing?"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Benefits</label>
                        <textarea name="benefits" class="form-control" rows="3" placeholder="Health insurance, bonuses, etc."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-primary-caps"><i class="fas fa-paper-plane me-1"></i> Post Job</button>
                </div>
            </form>
        </div>
    </div>
</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
