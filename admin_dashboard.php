<?php
session_start();
require_once 'config.php';

// Protect: only logged-in admins
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// ── Helper: safe query that returns 0 on error ───────────────
function safeCount($conn, $sql) {
    $r = $conn->query($sql);
    if (!$r) return 0;
    return $r->fetch_assoc()['c'] ?? 0;
}

// ── Helper: detect actual column names in alumni table ───────
function getAlumniColumns($conn) {
    $cols = [];
    $r = $conn->query("SHOW COLUMNS FROM alumni");
    if ($r) while ($row = $r->fetch_assoc()) $cols[] = $row['Field'];
    return $cols;
}
$alumniCols = getAlumniColumns($conn);

// Build safe name expression based on what columns exist
if (in_array('first_name', $alumniCols) && in_array('last_name', $alumniCols)) {
    $nameExpr = "CONCAT(first_name, ' ', last_name)";
} elseif (in_array('firstname', $alumniCols) && in_array('lastname', $alumniCols)) {
    $nameExpr = "CONCAT(firstname, ' ', lastname)";
} else {
    $nameExpr = "email";
}
$courseExpr  = in_array('course', $alumniCols)      ? 'course'       : "'' as course";
$createdExpr = in_array('created_at', $alumniCols)  ? 'created_at'   : "NOW() as created_at";

// ── Live Stats ──────────────────────────────────────────────
$total_alumni       = safeCount($conn, "SELECT COUNT(*) as c FROM alumni");
$total_industry     = safeCount($conn, "SELECT COUNT(*) as c FROM industry");
$pending_industry   = safeCount($conn, "SELECT COUNT(*) as c FROM industry WHERE verification_status = 'pending'");
$verified_industry  = safeCount($conn, "SELECT COUNT(*) as c FROM industry WHERE verification_status = 'verified'");
$total_jobs         = safeCount($conn, "SELECT COUNT(*) as c FROM job_posts");
$pending_jobs       = safeCount($conn, "SELECT COUNT(*) as c FROM job_posts WHERE status = 'pending'");
$approved_jobs      = safeCount($conn, "SELECT COUNT(*) as c FROM job_posts WHERE status = 'approved'");
$total_applications = safeCount($conn, "SELECT COUNT(*) as c FROM applications");
$placed_count       = safeCount($conn, "SELECT COUNT(*) as c FROM applications WHERE status IN ('hired','accepted')");

// ── Recent Industry Registrations ───────────────────────────
$recent_industry = $conn->query(
    "SELECT company_name, contact_person, email, verification_status, created_at
     FROM industry
     ORDER BY FIELD(verification_status,'pending','verified','rejected'), created_at DESC
     LIMIT 5"
);
if (!$recent_industry) $recent_industry = null;

// ── Recent Job Postings ──────────────────────────────────────
$recent_jobs = $conn->query(
    "SELECT jp.job_title, jp.status, jp.created_at, i.company_name
     FROM job_posts jp
     JOIN industry i ON jp.industry_id = i.id
     ORDER BY FIELD(jp.status,'pending','approved','rejected','closed'), jp.created_at DESC
     LIMIT 5"
);
if (!$recent_jobs) $recent_jobs = null;

// ── Recent Alumni ────────────────────────────────────────────
$recent_alumni = $conn->query(
    "SELECT $nameExpr as full_name, email, $courseExpr, $createdExpr
     FROM alumni
     ORDER BY id DESC
     LIMIT 5"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAPS - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        /* ── Stat cards ── */
        .stat-card-new {
            background: white;
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,.08);
            display: flex;
            align-items: center;
            gap: 1rem;
            border-left: 5px solid #172554;
            transition: box-shadow .2s;
        }
        .stat-card-new:hover { box-shadow: 0 4px 18px rgba(0,0,0,.14); }
        .stat-icon {
            width: 54px; height: 54px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }
        .stat-number { font-size: 1.9rem; font-weight: 700; line-height: 1; color: #172554; }
        .stat-label  { font-size: .85rem; color: #64748b; margin-top: .15rem; }
        .stat-sub    { font-size: .78rem; color: #94a3b8; margin-top: .2rem; }

        /* ── Alert banner ── */
        .alert-banner {
            background: #fef3c7;
            border: 1.5px solid #f59e0b;
            border-radius: 10px;
            padding: .85rem 1.2rem;
            display: flex;
            align-items: center;
            gap: .75rem;
            font-weight: 500;
            color: #92400e;
        }
        .alert-banner a { color: #b45309; font-weight: 700; }

        /* ── Status pills ── */
        .pill {
            padding: .25rem .75rem;
            border-radius: 20px;
            font-size: .78rem;
            font-weight: 600;
        }
        .pill-pending  { background:#fef3c7; color:#92400e; }
        .pill-verified, .pill-approved { background:#d1fae5; color:#065f46; }
        .pill-rejected { background:#fee2e2; color:#991b1b; }
        .pill-closed   { background:#e5e7eb; color:#374151; }

        /* ── Section cards ── */
        .section-card {
            background: white;
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,.07);
            margin-bottom: 1.5rem;
        }
        .section-card h5 {
            color: #172554;
            font-weight: 700;
            margin-bottom: 1rem;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: .6rem;
        }
        .data-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: .6rem 0;
            border-bottom: 1px solid #f1f5f9;
            gap: .5rem;
            flex-wrap: wrap;
        }
        .data-row:last-child { border-bottom: none; }
        .data-row .name { font-weight: 600; color: #1e293b; }
        .data-row .meta { font-size: .82rem; color: #94a3b8; }

        /* ── Quick action buttons ── */
        .quick-action {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .85rem 1rem;
            background: #f8fafc;
            border-radius: 10px;
            border: 1.5px solid #e5e7eb;
            text-decoration: none;
            color: #172554;
            font-weight: 600;
            transition: .2s;
            margin-bottom: .6rem;
        }
        .quick-action:hover { background: #172554; color: white; border-color: #172554; }
        .quick-action i { width: 20px; text-align: center; }

        /* ── Sidebar active ── */
        .nav-links li.active > a { background: rgba(255,255,255,.15); border-radius: 8px; }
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
            <li class="active"><a href="admin_dashboard.php"><i class="fas fa-th-large"></i> Overview</a></li>
            <li><a href="alumni_list.php"><i class="fas fa-user-graduate"></i> Alumni List</a></li>
            <li><a href="manage-industry.php"><i class="fas fa-building"></i> Industry Partners</a></li>
            <li><a href="manage-job-postings.php"><i class="fas fa-briefcase"></i> Job Postings</a></li>
            <li><a href="admin_applications.php"><i class="fas fa-file-alt"></i> Applicants</a></li>
            <li><a href="admin_analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
            <li class="logout-link"><a href="login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="dashboard-main">
        <header class="top-bar">
            <h2 style="color:#172554; font-weight:700;">Dashboard Overview</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong></span>
            </div>
        </header>

        <section class="content-wrapper">

            <!-- ── Pending Action Alert ── -->
            <?php if ($pending_industry > 0 || $pending_jobs > 0): ?>
            <div class="alert-banner mb-4">
                <i class="fas fa-exclamation-triangle fa-lg"></i>
                <div>
                    Action needed:
                    <?php if ($pending_industry > 0): ?>
                        <a href="manage-industry.php"><?php echo $pending_industry; ?> industry partner(s) awaiting approval</a>
                    <?php endif; ?>
                    <?php if ($pending_industry > 0 && $pending_jobs > 0): ?> &nbsp;·&nbsp; <?php endif; ?>
                    <?php if ($pending_jobs > 0): ?>
                        <a href="manage-job-postings.php"><?php echo $pending_jobs; ?> job posting(s) awaiting approval</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- ── Stat Cards ── -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-card-new" style="border-left-color:#3b82f6;">
                        <div class="stat-icon" style="background:#eff6ff; color:#3b82f6;">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo number_format($total_alumni); ?></div>
                            <div class="stat-label">Total Alumni</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card-new" style="border-left-color:#f59e0b;">
                        <div class="stat-icon" style="background:#fffbeb; color:#f59e0b;">
                            <i class="fas fa-building"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo number_format($total_industry); ?></div>
                            <div class="stat-label">Industry Partners</div>
                            <div class="stat-sub"><?php echo $pending_industry; ?> pending · <?php echo $verified_industry; ?> verified</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card-new" style="border-left-color:#10b981;">
                        <div class="stat-icon" style="background:#ecfdf5; color:#10b981;">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo number_format($total_jobs); ?></div>
                            <div class="stat-label">Job Postings</div>
                            <div class="stat-sub"><?php echo $pending_jobs; ?> pending · <?php echo $approved_jobs; ?> approved</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card-new" style="border-left-color:#8b5cf6;">
                        <div class="stat-icon" style="background:#f5f3ff; color:#8b5cf6;">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo number_format($total_applications); ?></div>
                            <div class="stat-label"><a href="admin_applications.php" style="color:inherit;text-decoration:none;">Total Applications</a></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card-new" style="border-left-color:#10b981;">
                        <div class="stat-icon" style="background:#ecfdf5; color:#10b981;">
                            <i class="fas fa-user-check"></i>
                        </div>
                        <div>
                            <div class="stat-number"><?php echo number_format($placed_count); ?></div>
                            <div class="stat-label">Hired / Accepted</div>
                            <?php if ($total_applications > 0): ?>
                            <div class="stat-sub"><?php echo round(($placed_count / $total_applications) * 100, 1); ?>% placement rate</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Tables Row ── -->
            <div class="row g-4">

                <!-- Left Column -->
                <div class="col-lg-8">

                    <!-- Pending Industry Partners -->
                    <div class="section-card">
                        <div class="d-flex justify-content-between align-items-center mb-3" style="border-bottom:2px solid #e5e7eb; padding-bottom:.6rem;">
                            <h5 class="mb-0" style="border:none; padding:0;">
                                <i class="fas fa-building me-2 text-warning"></i>Recent Industry Registrations
                            </h5>
                            <a href="manage-industry.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>

                        <?php if ($recent_industry && $recent_industry->num_rows > 0): ?>
                            <?php while ($row = $recent_industry->fetch_assoc()): ?>
                            <div class="data-row">
                                <div>
                                    <div class="name"><?php echo htmlspecialchars($row['company_name']); ?></div>
                                    <div class="meta">
                                        <?php echo htmlspecialchars($row['contact_person']); ?> &nbsp;·&nbsp;
                                        <?php echo htmlspecialchars($row['email']); ?>
                                    </div>
                                    <div class="meta"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="pill pill-<?php echo $row['verification_status']; ?>">
                                        <?php echo ucfirst($row['verification_status']); ?>
                                    </span>
                                    <?php if ($row['verification_status'] === 'pending'): ?>
                                        <a href="manage-industry.php" class="btn btn-sm btn-warning py-0">Review</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No industry partners registered yet.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Pending Job Postings -->
                    <div class="section-card">
                        <div class="d-flex justify-content-between align-items-center mb-3" style="border-bottom:2px solid #e5e7eb; padding-bottom:.6rem;">
                            <h5 class="mb-0" style="border:none; padding:0;">
                                <i class="fas fa-briefcase me-2 text-success"></i>Recent Job Postings
                            </h5>
                            <a href="manage-job-postings.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>

                        <?php if ($recent_jobs && $recent_jobs->num_rows > 0): ?>
                            <?php while ($job = $recent_jobs->fetch_assoc()): ?>
                            <div class="data-row">
                                <div>
                                    <div class="name"><?php echo htmlspecialchars($job['job_title']); ?></div>
                                    <div class="meta"><?php echo htmlspecialchars($job['company_name']); ?></div>
                                    <div class="meta"><?php echo date('M d, Y', strtotime($job['created_at'])); ?></div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="pill pill-<?php echo $job['status']; ?>">
                                        <?php echo ucfirst($job['status']); ?>
                                    </span>
                                    <?php if ($job['status'] === 'pending'): ?>
                                        <a href="manage-job-postings.php?filter=pending" class="btn btn-sm btn-success py-0">Review</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No job postings yet.</p>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- Right Column -->
                <div class="col-lg-4">

                    <!-- Quick Actions -->
                    <div class="section-card mb-4">
                        <h5><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
                        <a href="manage-industry.php" class="quick-action">
                            <i class="fas fa-building"></i>
                            Manage Industry Partners
                            <?php if ($pending_industry > 0): ?>
                                <span class="badge bg-warning text-dark ms-auto"><?php echo $pending_industry; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="manage-job-postings.php?filter=pending" class="quick-action">
                            <i class="fas fa-briefcase"></i>
                            Review Job Postings
                            <?php if ($pending_jobs > 0): ?>
                                <span class="badge bg-warning text-dark ms-auto"><?php echo $pending_jobs; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="alumni_list.php" class="quick-action">
                            <i class="fas fa-user-graduate"></i>
                            View Alumni List
                        </a>
                        <a href="admin_applications.php" class="quick-action">
                            <i class="fas fa-file-alt"></i>
                            View All Applicants
                            <?php if ($total_applications > 0): ?>
                                <span class="badge ms-auto" style="background:#8b5cf6;"><?php echo $total_applications; ?></span>
                            <?php endif; ?>
                        </a>
                    </div>

                    <!-- Recent Alumni -->
                    <div class="section-card">
                        <div class="d-flex justify-content-between align-items-center mb-3" style="border-bottom:2px solid #e5e7eb; padding-bottom:.6rem;">
                            <h5 class="mb-0" style="border:none; padding:0;">
                                <i class="fas fa-user-graduate me-2 text-primary"></i>Recent Alumni
                            </h5>
                            <a href="alumni_list.php" class="btn btn-sm btn-outline-primary">View All</a>
                        </div>
                        <?php if ($recent_alumni && $recent_alumni->num_rows > 0): ?>
                            <?php while ($al = $recent_alumni->fetch_assoc()): ?>
                            <div class="data-row">
                                <div>
                                    <div class="name"><?php echo htmlspecialchars($al['full_name']); ?></div>
                                    <div class="meta"><?php echo htmlspecialchars($al['course']); ?></div>
                                    <div class="meta"><?php echo date('M d, Y', strtotime($al['created_at'])); ?></div>
                                </div>
                            </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No alumni yet.</p>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
