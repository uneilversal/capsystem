<?php
session_start();
require_once 'config.php';

// Admin auth check
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$success = "";
$error = "";

// Handle approve / reject / close actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $job_id = intval($_GET['id']);
    $action = $_GET['action'];

    $allowed = ['approved', 'rejected', 'closed'];
    if (in_array($action, $allowed)) {
        $stmt = $conn->prepare("UPDATE job_posts SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $job_id);
        if ($stmt->execute()) {
            $labels = ['approved' => 'approved', 'rejected' => 'rejected', 'closed' => 'closed'];
            $success = "Job posting has been <strong>" . $labels[$action] . "</strong> successfully.";
        } else {
            $error = "Database error: " . $stmt->error;
        }
        $stmt->close();
    }
}

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'pending';
$allowed_filters = ['all', 'pending', 'approved', 'rejected', 'closed'];
if (!in_array($filter, $allowed_filters)) $filter = 'pending';

// Counts for tabs
$counts = [];
foreach (['pending', 'approved', 'rejected', 'closed'] as $s) {
    $r = $conn->query("SELECT COUNT(*) as c FROM job_posts WHERE status = '$s'");
    $counts[$s] = $r->fetch_assoc()['c'];
}
$r = $conn->query("SELECT COUNT(*) as c FROM job_posts");
$counts['all'] = $r->fetch_assoc()['c'];

// Fetch job posts
if ($filter === 'all') {
    $sql = "SELECT jp.*, i.company_name, i.email as company_email, i.verification_status
            FROM job_posts jp
            JOIN industry i ON jp.industry_id = i.id
            ORDER BY FIELD(jp.status,'pending','approved','rejected','closed'), jp.created_at DESC";
    $result = $conn->query($sql);
} else {
    $stmt = $conn->prepare(
        "SELECT jp.*, i.company_name, i.email as company_email, i.verification_status
         FROM job_posts jp
         JOIN industry i ON jp.industry_id = i.id
         WHERE jp.status = ?
         ORDER BY jp.created_at DESC"
    );
    $stmt->bind_param("s", $filter);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Job Postings - Admin | CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        /* ── Status badges ── */
        .badge-pending  { background:#fef3c7; color:#92400e; }
        .badge-approved { background:#d1fae5; color:#065f46; }
        .badge-rejected { background:#fee2e2; color:#991b1b; }
        .badge-closed   { background:#e5e7eb; color:#374151; }

        .status-pill {
            padding: .3rem .85rem;
            border-radius: 20px;
            font-size: .8rem;
            font-weight: 600;
        }

        /* ── Job card status accents ── */
        .job-card.pending  { border-left-color: #f59e0b; }
        .job-card.approved { border-left-color: #10b981; }
        .job-card.rejected { border-left-color: #ef4444; }
        .job-card.closed   { border-left-color: #9ca3af; }

        /* ── Action buttons ── */
        .btn-approve { background:#10b981; color:white; border:none; }
        .btn-approve:hover { background:#059669; color:white; }
        .btn-reject  { background:#ef4444; color:white; border:none; }
        .btn-reject:hover  { background:#dc2626; color:white; }
        .btn-close-job { background:#6b7280; color:white; border:none; }
        .btn-close-job:hover { background:#4b5563; color:white; }

        .detail-label { font-weight:600; color:#374151; min-width:130px; }
        .detail-value { color:#1f2937; }
        .detail-row { display:flex; gap:.75rem; margin-bottom:.6rem; align-items:flex-start; }

        .empty-state { text-align:center; padding:3rem 1rem; color:#9ca3af; }
        .empty-state i { font-size:3.5rem; margin-bottom:1rem; display:block; }
    </style>
</head>
<body class="dashboard-body">

    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <img src="img/caps_logo1.webp" alt="Logo" class="sidebar-logo">
            <h3>Admin Panel</h3>
        </div>
        <ul class="nav-links">
            <li><a href="admin_dashboard.php"><i class="fas fa-th-large"></i> Overview</a></li>
            <li><a href="alumni_list.php"><i class="fas fa-user-graduate"></i> Alumni List</a></li>
            <li><a href="manage-industry.php"><i class="fas fa-building"></i> Industry Partners</a></li>
            <li class="active"><a href="manage-job-postings.php"><i class="fas fa-briefcase"></i> Job Postings</a></li>
            <li><a href="admin_applications.php"><i class="fas fa-file-alt"></i> Applicants</a></li>
            <li><a href="admin_analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
            <li class="logout-link"><a href="admin_login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- Main -->
    <main class="dashboard-main">
        <header class="top-bar">
            <h2><i class="fas fa-briefcase me-2"></i>Manage Job Postings</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong></span>
            </div>
        </header>

        <section class="content-wrapper">

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Summary Stats -->
            <div class="row mb-4 g-3">
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body py-3">
                            <div style="font-size:1.8rem;font-weight:700;color:#f59e0b;"><?php echo $counts['pending']; ?></div>
                            <div class="text-muted small">Pending Review</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body py-3">
                            <div style="font-size:1.8rem;font-weight:700;color:#10b981;"><?php echo $counts['approved']; ?></div>
                            <div class="text-muted small">Approved</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body py-3">
                            <div style="font-size:1.8rem;font-weight:700;color:#ef4444;"><?php echo $counts['rejected']; ?></div>
                            <div class="text-muted small">Rejected</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-0 shadow-sm">
                        <div class="card-body py-3">
                            <div style="font-size:1.8rem;font-weight:700;color:#172554;"><?php echo $counts['all']; ?></div>
                            <div class="text-muted small">Total Posts</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="tab-nav">
                <?php
                $tabs = [
                    'pending'  => '⏳ Pending',
                    'approved' => '✅ Approved',
                    'rejected' => '❌ Rejected',
                    'closed'   => '🔒 Closed',
                    'all'      => '📋 All',
                ];
                foreach ($tabs as $key => $label):
                ?>
                    <a href="?filter=<?php echo $key; ?>"
                       class="tab-pill <?php echo $filter === $key ? 'active' : ''; ?>">
                        <?php echo $label; ?>
                        <span class="count-badge"><?php echo $counts[$key] ?? 0; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Job Cards -->
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($job = $result->fetch_assoc()): ?>
                    <div class="job-card <?php echo htmlspecialchars($job['status']); ?>">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">

                            <!-- Left: Info -->
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="job-title"><?php echo htmlspecialchars($job['job_title']); ?></span>
                                    <span class="status-pill badge-<?php echo $job['status']; ?>">
                                        <?php echo ucfirst($job['status']); ?>
                                    </span>
                                    <?php if ($job['verification_status'] !== 'verified'): ?>
                                        <span class="status-pill" style="background:#fce7f3;color:#9d174d;">
                                            ⚠️ Unverified Company
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="company-name mb-2">
                                    <i class="fas fa-building me-1"></i>
                                    <?php echo htmlspecialchars($job['company_name']); ?>
                                    <small class="text-muted fw-normal ms-1">(<?php echo htmlspecialchars($job['company_email']); ?>)</small>
                                </div>

                                <div class="mb-2">
                                    <span class="meta-chip"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($job['location']); ?></span>
                                    <span class="meta-chip"><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($job['job_type']); ?></span>
                                    <span class="meta-chip"><i class="fas fa-money-bill me-1"></i><?php echo htmlspecialchars($job['salary_range']); ?></span>
                                    <span class="meta-chip"><i class="fas fa-calendar me-1"></i>Deadline: <?php echo date('M d, Y', strtotime($job['application_deadline'])); ?></span>
                                    <span class="meta-chip"><i class="fas fa-users me-1"></i><?php echo $job['positions_available']; ?> slot(s)</span>
                                </div>

                                <p class="text-muted small mb-0">
                                    <?php echo htmlspecialchars(mb_substr($job['job_description'], 0, 180)); ?>...
                                </p>
                                <small class="text-muted">Posted: <?php echo date('M d, Y h:i A', strtotime($job['created_at'])); ?></small>
                            </div>

                            <!-- Right: Actions -->
                            <div class="d-flex flex-column gap-2" style="min-width:140px;">
                                <!-- View Details -->
                                <button class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#viewJob<?php echo $job['id']; ?>">
                                    <i class="fas fa-eye me-1"></i> View Details
                                </button>

                                <?php if ($job['status'] === 'pending'): ?>
                                    <a href="?action=approved&id=<?php echo $job['id']; ?>&filter=<?php echo $filter; ?>"
                                       class="btn btn-sm btn-approve"
                                       onclick="return confirm('Approve this job posting?')">
                                        <i class="fas fa-check me-1"></i> Approve
                                    </a>
                                    <a href="?action=rejected&id=<?php echo $job['id']; ?>&filter=<?php echo $filter; ?>"
                                       class="btn btn-sm btn-reject"
                                       onclick="return confirm('Reject this job posting?')">
                                        <i class="fas fa-times me-1"></i> Reject
                                    </a>
                                <?php elseif ($job['status'] === 'approved'): ?>
                                    <a href="?action=closed&id=<?php echo $job['id']; ?>&filter=<?php echo $filter; ?>"
                                       class="btn btn-sm btn-close-job"
                                       onclick="return confirm('Close this job posting?')">
                                        <i class="fas fa-lock me-1"></i> Close
                                    </a>
                                    <a href="?action=rejected&id=<?php echo $job['id']; ?>&filter=<?php echo $filter; ?>"
                                       class="btn btn-sm btn-reject"
                                       onclick="return confirm('Reject this approved posting?')">
                                        <i class="fas fa-times me-1"></i> Reject
                                    </a>
                                <?php elseif ($job['status'] === 'rejected'): ?>
                                    <a href="?action=approved&id=<?php echo $job['id']; ?>&filter=<?php echo $filter; ?>"
                                       class="btn btn-sm btn-approve"
                                       onclick="return confirm('Re-approve this posting?')">
                                        <i class="fas fa-redo me-1"></i> Re-approve
                                    </a>
                                <?php elseif ($job['status'] === 'closed'): ?>
                                    <a href="?action=approved&id=<?php echo $job['id']; ?>&filter=<?php echo $filter; ?>"
                                       class="btn btn-sm btn-approve"
                                       onclick="return confirm('Reopen and approve this posting?')">
                                        <i class="fas fa-redo me-1"></i> Reopen
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- View Details Modal -->
                    <div class="modal fade" id="viewJob<?php echo $job['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-scrollable">
                            <div class="modal-content">
                                <div class="modal-header" style="background:#172554; color:white;">
                                    <h5 class="modal-title">
                                        <i class="fas fa-briefcase me-2"></i>
                                        <?php echo htmlspecialchars($job['job_title']); ?>
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="status-pill badge-<?php echo $job['status']; ?>"><?php echo ucfirst($job['status']); ?></span>
                                        <?php if ($job['verification_status'] !== 'verified'): ?>
                                            <span class="status-pill" style="background:#fce7f3;color:#9d174d;">⚠️ Unverified Company</span>
                                        <?php else: ?>
                                            <span class="status-pill badge-approved">✅ Verified Company</span>
                                        <?php endif; ?>
                                    </div>

                                    <h6 class="text-primary mb-3"><i class="fas fa-building me-1"></i> Company Information</h6>
                                    <div class="detail-row"><span class="detail-label">Company:</span><span class="detail-value"><?php echo htmlspecialchars($job['company_name']); ?></span></div>
                                    <div class="detail-row"><span class="detail-label">Email:</span><span class="detail-value"><?php echo htmlspecialchars($job['company_email']); ?></span></div>

                                    <hr>
                                    <h6 class="text-primary mb-3"><i class="fas fa-info-circle me-1"></i> Job Details</h6>
                                    <div class="detail-row"><span class="detail-label">Job Type:</span><span class="detail-value"><?php echo htmlspecialchars($job['job_type']); ?></span></div>
                                    <div class="detail-row"><span class="detail-label">Location:</span><span class="detail-value"><?php echo htmlspecialchars($job['location']); ?></span></div>
                                    <div class="detail-row"><span class="detail-label">Salary Range:</span><span class="detail-value"><?php echo htmlspecialchars($job['salary_range']); ?></span></div>
                                    <div class="detail-row"><span class="detail-label">Positions:</span><span class="detail-value"><?php echo $job['positions_available']; ?> slot(s)</span></div>
                                    <div class="detail-row"><span class="detail-label">Deadline:</span><span class="detail-value"><?php echo date('F d, Y', strtotime($job['application_deadline'])); ?></span></div>
                                    <div class="detail-row"><span class="detail-label">Posted On:</span><span class="detail-value"><?php echo date('F d, Y h:i A', strtotime($job['created_at'])); ?></span></div>

                                    <hr>
                                    <h6 class="text-primary">Job Description</h6>
                                    <p><?php echo nl2br(htmlspecialchars($job['job_description'])); ?></p>

                                    <?php if (!empty($job['requirements'])): ?>
                                        <h6 class="text-primary mt-3">Requirements</h6>
                                        <p><?php echo nl2br(htmlspecialchars($job['requirements'])); ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($job['responsibilities'])): ?>
                                        <h6 class="text-primary mt-3">Responsibilities</h6>
                                        <p><?php echo nl2br(htmlspecialchars($job['responsibilities'])); ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($job['benefits'])): ?>
                                        <h6 class="text-primary mt-3">Benefits</h6>
                                        <p><?php echo nl2br(htmlspecialchars($job['benefits'])); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="modal-footer">
                                    <?php if ($job['status'] === 'pending'): ?>
                                        <a href="?action=approved&id=<?php echo $job['id']; ?>&filter=<?php echo $filter; ?>"
                                           class="btn btn-approve"
                                           onclick="return confirm('Approve this job posting?')">
                                            <i class="fas fa-check me-1"></i> Approve
                                        </a>
                                        <a href="?action=rejected&id=<?php echo $job['id']; ?>&filter=<?php echo $filter; ?>"
                                           class="btn btn-reject"
                                           onclick="return confirm('Reject this job posting?')">
                                            <i class="fas fa-times me-1"></i> Reject
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>

            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-briefcase"></i>
                    <h5>No <?php echo $filter === 'all' ? '' : ucfirst($filter); ?> job postings found</h5>
                    <p class="text-muted">Job postings submitted by industry partners will appear here.</p>
                </div>
            <?php endif; ?>

        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
