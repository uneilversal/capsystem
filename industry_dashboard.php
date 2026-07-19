<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'industry') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch industry user data
$stmt = $conn->prepare("SELECT * FROM industry WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$industry = $result->fetch_assoc();

// Check if profile is complete
$required_fields = ['company_name', 'contact_person', 'email', 'phone_number', 'industry_type', 'company_address', 'company_description'];
$is_complete = true;
$missing_fields = [];

foreach ($required_fields as $field) {
    if (empty($industry[$field])) {
        $is_complete = false;
        $missing_fields[] = $field;
    }
}

// Check if documents are uploaded
if (empty($industry['business_permit']) || empty($industry['moa_document'])) {
    $is_complete = false;
    if (empty($industry['business_permit'])) $missing_fields[] = 'business_permit';
    if (empty($industry['moa_document'])) $missing_fields[] = 'moa_document';
}

$stmt->close();

// Fetch recent job activity
$recent_activity = [];
$activity_sql = "SELECT jp.job_title, jp.status, jp.created_at,
                 (SELECT COUNT(*) FROM applications WHERE job_id = jp.id) as application_count
                 FROM job_posts jp
                 WHERE jp.industry_id = ?
                 ORDER BY jp.created_at DESC
                 LIMIT 5";

if ($activity_stmt = $conn->prepare($activity_sql)) {
    $activity_stmt->bind_param("i", $user_id);
    $activity_stmt->execute();
    $recent_activity = $activity_stmt->get_result();
    $activity_stmt->close();
}

// Get statistics for dashboard cards
$stats = [
    'active_jobs' => 0,
    'total_applications' => 0
];

// Count active job posts
$active_jobs_sql = "SELECT COUNT(*) as count FROM job_posts WHERE industry_id = ? AND status = 'active'";
if ($stmt = $conn->prepare($active_jobs_sql)) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['active_jobs'] = $result->fetch_assoc()['count'];
    $stmt->close();
}

// Count total applications (only if applications table exists)
$table_check = $conn->query("SHOW TABLES LIKE 'applications'");
if ($table_check && $table_check->num_rows > 0) {
    $total_apps_sql = "SELECT COUNT(*) as count FROM applications a 
                       JOIN job_posts jp ON a.job_id = jp.id 
                       WHERE jp.industry_id = ?";
    if ($stmt = $conn->prepare($total_apps_sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_applications'] = $result->fetch_assoc()['count'];
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Industry Dashboard - CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .dashboard-locked {
            filter: blur(5px);
            pointer-events: none;
            user-select: none;
        }

        /* Profile Completion Modal */
        .completion-modal {
            display: <?php echo !$is_complete ? 'flex' : 'none'; ?>;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,.75);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .completion-content {
            background: white;
            padding: 2.5rem;
            border-radius: 16px;
            max-width: 560px;
            width: 90%;
            box-shadow: 0 10px 40px rgba(0,0,0,.3);
        }

        .completion-header { text-align: center; margin-bottom: 1.5rem; }
        .completion-header h2 { color: #172554; font-weight: 700; margin-bottom: .4rem; }
        .completion-icon { font-size: 3.5rem; margin-bottom: .75rem; }

        .missing-fields {
            background: #fffbeb;
            border: 1.5px solid #f59e0b;
            padding: 1.2rem 1.4rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }
        .missing-fields h4 { color: #92400e; font-size: 1rem; margin-bottom: .75rem; }
        .missing-fields ul { margin: 0; padding-left: 1.4rem; }
        .missing-fields li { color: #78350f; margin-bottom: .4rem; text-transform: capitalize; font-size: .9rem; }

        .complete-btn {
            width: 100%;
            padding: .9rem;
            background: #172554;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: .2s;
        }
        .complete-btn:hover { background: #1e40af; transform: translateY(-2px); }
    </style>
</head>
<body class="dashboard-body">

    <!-- Profile Completion Modal -->
    <div class="completion-modal" id="completionModal">
        <div class="completion-content">
            <div class="completion-header">
                <div class="completion-icon">⚠️</div>
                <h2>Complete Your Profile</h2>
                <p class="text-muted" style="font-size:.9rem;">Fill in all required information to access the dashboard</p>
            </div>
            <div class="missing-fields">
                <h4>📋 Missing Information:</h4>
                <ul>
                    <?php if (in_array('company_name',       $missing_fields)): ?><li>Company Name</li><?php endif; ?>
                    <?php if (in_array('contact_person',     $missing_fields)): ?><li>Contact Person</li><?php endif; ?>
                    <?php if (in_array('industry_type',      $missing_fields)): ?><li>Industry Type</li><?php endif; ?>
                    <?php if (in_array('company_address',    $missing_fields)): ?><li>Company Address</li><?php endif; ?>
                    <?php if (in_array('company_description',$missing_fields)): ?><li>Company Description</li><?php endif; ?>
                    <?php if (in_array('business_permit',    $missing_fields)): ?><li>Business Permit Document</li><?php endif; ?>
                    <?php if (in_array('moa_document',       $missing_fields)): ?><li>MOA Document</li><?php endif; ?>
                </ul>
            </div>
            <button class="complete-btn" onclick="window.location.href='complete-profile.php'">
                Complete Profile Now →
            </button>
        </div>
    </div>

    <?php $current_page = 'overview'; include '_industry_sidebar.php'; ?>

    <!-- Main Content -->
    <main class="dashboard-main">

            <header class="top-bar">
                <h2><i class="fas fa-th-large me-2"></i>Overview</h2>
                <div class="admin-profile">
                    <span>Welcome, <strong><?php echo htmlspecialchars($industry['contact_person'] ?? 'Partner'); ?></strong></span>
                </div>
            </header>

            <div class="content-wrapper">

                <?php if (!$is_complete): ?>
                <div class="alert alert-warning alert-dismissible fade show mb-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Your profile is incomplete. <a href="complete-profile.php" class="fw-bold">Complete it now</a> to unlock all features.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Stats Row -->
                <div class="stats-row" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['active_jobs']; ?></div>
                        <div class="stat-label">Active Job Posts</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number blue"><?php echo $stats['total_applications']; ?></div>
                        <div class="stat-label">Total Applications</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number <?php echo $is_complete ? 'green' : 'orange'; ?>">
                            <?php echo $is_complete ? '✓' : '!'; ?>
                        </div>
                        <div class="stat-label">Profile Status:
                            <?php echo $is_complete ? 'Complete' : 'Incomplete'; ?>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Quick Actions -->
                    <div class="col-md-4">
                        <div class="card-panel h-100">
                            <div class="card-heading">Quick Actions</div>
                            <a href="complete-profile.php" class="quick-action">
                                <i class="fas fa-pen"></i>
                                Update Company Profile
                            </a>
                            <a href="job-postings.php" class="quick-action">
                                <i class="fas fa-plus-circle"></i>
                                Post a New Job
                            </a>
                            <a href="view-applications.php" class="quick-action">
                                <i class="fas fa-users"></i>
                                View Applications
                            </a>
                            <a href="analytics.php" class="quick-action">
                                <i class="fas fa-chart-bar"></i>
                                Analytics
                            </a>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col-md-8">
                        <div class="card-panel">
                            <div class="card-heading">Recent Job Activity</div>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Applications</th>
                                        <th>Status</th>
                                        <th>Posted</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_activity && $recent_activity->num_rows > 0): ?>
                                        <?php while ($activity = $recent_activity->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($activity['job_title']); ?></strong></td>
                                            <td>
                                                <span class="pill" style="background:#dbeafe;color:#1e40af;">
                                                    <?php echo $activity['application_count']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="pill <?php echo $activity['status'] === 'approved' ? 'pill-approved' : ($activity['status'] === 'rejected' ? 'pill-rejected' : 'pill-pending'); ?>">
                                                    <?php echo ucfirst($activity['status']); ?>
                                                </span>
                                            </td>
                                            <td style="color:var(--text-muted);font-size:.83rem;">
                                                <?php echo date('M d, Y', strtotime($activity['created_at'])); ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align:center;color:var(--text-muted);padding:2rem;">
                                                No activity yet. <a href="job-postings.php" style="color:var(--primary-light);font-weight:600;">Post your first job!</a>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div><!-- /content-wrapper -->
        </main>

</body>
</html>