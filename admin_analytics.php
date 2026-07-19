<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// ── Core counts ──────────────────────────────────────────────
function safeCount($conn, $sql) {
    $r = $conn->query($sql);
    if (!$r) return 0;
    $row = $r->fetch_assoc();
    return $row ? $row['c'] : 0;
}

$total_alumni      = safeCount($conn, "SELECT COUNT(*) as c FROM alumni");
$total_industry    = safeCount($conn, "SELECT COUNT(*) as c FROM industry");
$verified_industry = safeCount($conn, "SELECT COUNT(*) as c FROM industry WHERE verification_status = 'verified'");
$pending_industry  = safeCount($conn, "SELECT COUNT(*) as c FROM industry WHERE verification_status = 'pending'");
$total_jobs        = safeCount($conn, "SELECT COUNT(*) as c FROM job_posts");
$approved_jobs     = safeCount($conn, "SELECT COUNT(*) as c FROM job_posts WHERE status = 'approved'");
$pending_jobs      = safeCount($conn, "SELECT COUNT(*) as c FROM job_posts WHERE status = 'pending'");
$rejected_jobs     = safeCount($conn, "SELECT COUNT(*) as c FROM job_posts WHERE status = 'rejected'");
$total_apps        = safeCount($conn, "SELECT COUNT(*) as c FROM applications");
$hired_apps        = safeCount($conn, "SELECT COUNT(*) as c FROM applications WHERE status = 'hired'");
$accepted_apps     = safeCount($conn, "SELECT COUNT(*) as c FROM applications WHERE status = 'accepted'");
$placed_apps       = $hired_apps + $accepted_apps;

// Placement rate (hired OR accepted out of total alumni)
$placement_rate = $total_alumni > 0 ? round(($placed_apps / $total_alumni) * 100, 1) : 0;

// ── Job posts by status (for pie chart) ──────────────────────
$jobs_by_status = [];
$r = $conn->query("SELECT status, COUNT(*) as c FROM job_posts GROUP BY status");
if ($r) { while ($row = $r->fetch_assoc()) $jobs_by_status[$row['status']] = $row['c']; }
else { error_log("admin_analytics: jobs_by_status query failed: " . $conn->error); }

// ── Applications by status (for bar chart) ───────────────────
$apps_by_status = [];
$r = $conn->query("SELECT status, COUNT(*) as c FROM applications GROUP BY status");
if ($r) { while ($row = $r->fetch_assoc()) $apps_by_status[$row['status']] = $row['c']; }
else { error_log("admin_analytics: apps_by_status query failed: " . $conn->error); }

// ── Alumni by course ─────────────────────────────────────────
$alumniColCheck = $conn->query("SHOW COLUMNS FROM alumni LIKE 'course'");
$alumni_by_course = null;
$course_labels = []; $course_counts = [];
if ($alumniColCheck && $alumniColCheck->num_rows > 0) {
    $alumni_by_course = $conn->query(
        "SELECT COALESCE(course, 'Unknown') as course, COUNT(*) as c 
         FROM alumni GROUP BY course ORDER BY c DESC LIMIT 8"
    );
    if ($alumni_by_course) {
        while ($row = $alumni_by_course->fetch_assoc()) {
            $course_labels[] = $row['course'];
            $course_counts[] = $row['c'];
        }
    } else {
        error_log("admin_analytics: alumni_by_course query failed: " . $conn->error);
    }
}

// ── Top companies by job posts ────────────────────────────────
$top_companies = $conn->query(
    "SELECT i.company_name, COUNT(jp.id) as job_count,
     SUM(CASE WHEN jp.status='approved' THEN 1 ELSE 0 END) as approved_count
     FROM industry i
     LEFT JOIN job_posts jp ON i.id = jp.industry_id
     WHERE i.verification_status = 'verified'
     GROUP BY i.id ORDER BY job_count DESC LIMIT 5"
);
if (!$top_companies) {
    error_log("admin_analytics: top_companies query failed: " . $conn->error);
}
$top_companies_rows = [];
if ($top_companies) {
    while ($row = $top_companies->fetch_assoc()) {
        $top_companies_rows[] = $row;
    }
}

// ── Applicants per company (top 8) ───────────────────────────
$apps_by_company = $conn->query(
    "SELECT i.company_name,
     COUNT(a.id) as total_apps,
     SUM(CASE WHEN a.status = 'hired'     THEN 1 ELSE 0 END) as hired_count,
     SUM(CASE WHEN a.status = 'accepted'  THEN 1 ELSE 0 END) as accepted_count,
     SUM(CASE WHEN a.status = 'rejected'  THEN 1 ELSE 0 END) as rejected_count,
     SUM(CASE WHEN a.status = 'pending'   THEN 1 ELSE 0 END) as pending_count
     FROM industry i
     JOIN job_posts jp ON jp.industry_id = i.id
     JOIN applications a ON a.job_id = jp.id
     GROUP BY i.id
     ORDER BY total_apps DESC
     LIMIT 8"
);
if (!$apps_by_company) {
    error_log("admin_analytics: apps_by_company query failed: " . $conn->error);
}
$company_labels = []; $company_total = []; $company_hired = []; $company_accepted = [];
$company_rejected = []; $company_pending = [];
$company_table_rows = [];
if ($apps_by_company) {
    while ($row = $apps_by_company->fetch_assoc()) {
        $company_labels[]   = $row['company_name'];
        $company_total[]    = (int)$row['total_apps'];
        $company_hired[]    = (int)$row['hired_count'];
        $company_accepted[] = (int)$row['accepted_count'];
        $company_rejected[] = (int)$row['rejected_count'];
        $company_pending[]  = (int)$row['pending_count'];
        $company_table_rows[] = $row;
    }
}

// ── Monthly job posts (last 6 months) ────────────────────────
$monthly_jobs = $conn->query(
    "SELECT DATE_FORMAT(created_at, '%b %Y') as month,
            DATE_FORMAT(created_at, '%Y-%m') as month_key,
            COUNT(*) as c
     FROM job_posts
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY month_key, month ORDER BY month_key ASC"
);
$months = []; $month_counts = [];
if ($monthly_jobs) {
    while ($row = $monthly_jobs->fetch_assoc()) {
        $months[]       = $row['month'];
        $month_counts[] = $row['c'];
    }
} else {
    error_log("admin_analytics: monthly_jobs query failed: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Admin | CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        html, body { height: auto !important; overflow-y: auto !important; }

        .chart-card {
            background: white; border-radius: 12px;
            padding: 1.4rem; box-shadow: 0 2px 10px rgba(0,0,0,.08);
            margin-bottom: 1.5rem;
        }
        .chart-card h6 { font-weight: 700; color: #172554; margin-bottom: 1rem; }

        .company-row {
            display: flex; justify-content: space-between; align-items: center;
            padding: .55rem 0; border-bottom: 1px solid #f1f5f9;
        }
        .company-row:last-child { border-bottom: none; }
    </style>
</head>
<body class="dashboard-body">

    <nav class="sidebar">
        <div class="sidebar-header">
            <img src="img/caps_logo1.webp" alt="Logo" class="sidebar-logo">
            <h3>Admin Panel</h3>
        </div>
        <ul class="nav-links">
            <li><a href="admin_dashboard.php"><i class="fas fa-th-large"></i> Overview</a></li>
            <li><a href="alumni_list.php"><i class="fas fa-user-graduate"></i> Alumni List</a></li>
            <li><a href="manage-industry.php"><i class="fas fa-building"></i> Industry Partners</a></li>
            <li><a href="manage-job-postings.php"><i class="fas fa-briefcase"></i> Job Postings</a></li>
            <li><a href="admin_applications.php"><i class="fas fa-file-alt"></i> Applicants</a></li>
            <li class="active"><a href="admin_analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
            <li class="logout-link"><a href="admin_login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <header class="top-bar">
            <h2><i class="fas fa-chart-line me-2"></i>Analytics</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong></span>
            </div>
        </header>

        <section class="content-wrapper">

            <!-- ── KPI Cards ── -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="stat-card-icon" style="border-left-color:#3b82f6;">
                        <div class="stat-icon" style="background:#eff6ff;color:#3b82f6;"><i class="fas fa-user-graduate"></i></div>
                        <div>
                            <div class="stat-number"><?php echo number_format($total_alumni); ?></div>
                            <div class="stat-label">Total Alumni</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card-icon" style="border-left-color:#10b981;">
                        <div class="stat-icon" style="background:#ecfdf5;color:#10b981;"><i class="fas fa-building"></i></div>
                        <div>
                            <div class="stat-number"><?php echo number_format($verified_industry); ?></div>
                            <div class="stat-label">Verified Partners</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card-icon" style="border-left-color:#f59e0b;">
                        <div class="stat-icon" style="background:#fffbeb;color:#f59e0b;"><i class="fas fa-briefcase"></i></div>
                        <div>
                            <div class="stat-number"><?php echo number_format($approved_jobs); ?></div>
                            <div class="stat-label">Active Job Posts</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card-icon" style="border-left-color:#8b5cf6;">
                        <div class="stat-icon" style="background:#f5f3ff;color:#8b5cf6;"><i class="fas fa-file-alt"></i></div>
                        <div>
                            <div class="stat-number"><?php echo number_format($total_apps); ?></div>
                            <div class="stat-label">Total Applications</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="stat-card-icon" style="border-left-color:#10b981;">
                        <div class="stat-icon" style="background:#ecfdf5;color:#10b981;"><i class="fas fa-user-check"></i></div>
                        <div>
                            <div class="stat-number"><?php echo number_format($placed_apps); ?></div>
                            <div class="stat-label">Hired / Accepted</div>
                            <div style="font-size:.78rem;color:#94a3b8;margin-top:.15rem;"><?php echo $placement_rate; ?>% placement rate</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Charts Row ── -->
            <div class="row g-4 mb-4">

                <!-- Monthly Job Posts Line Chart -->
                <div class="col-lg-8">
                    <div class="chart-card">
                        <h6><i class="fas fa-chart-line me-2"></i>Job Posts — Last 6 Months</h6>
                        <canvas id="monthlyChart" height="100"></canvas>
                    </div>
                </div>

                <!-- Job Status Pie Chart -->
                <div class="col-lg-4">
                    <div class="chart-card">
                        <h6><i class="fas fa-chart-pie me-2"></i>Job Posts by Status</h6>
                        <canvas id="jobStatusChart" height="200"></canvas>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">

                <!-- Applications by Status Bar Chart -->
                <div class="col-lg-6">
                    <div class="chart-card">
                        <h6><i class="fas fa-chart-bar me-2"></i>Applications by Status</h6>
                        <?php if ($total_apps > 0): ?>
                            <canvas id="appsChart" height="160"></canvas>
                        <?php else: ?>
                            <p class="text-muted text-center py-4">No applications yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Alumni by Course -->
                <div class="col-lg-6">
                    <div class="chart-card">
                        <h6><i class="fas fa-graduation-cap me-2"></i>Alumni by Course</h6>
                        <?php if (!empty($course_labels)): ?>
                            <canvas id="courseChart" height="160"></canvas>
                        <?php else: ?>
                            <p class="text-muted text-center py-4">No alumni data yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ── Applicants per Company ── -->
            <div class="row g-4 mb-4">
                <div class="col-lg-8">
                    <div class="chart-card">
                        <h6><i class="fas fa-building me-2"></i>Applicants per Company (Top 8)</h6>
                        <?php if (!empty($company_labels)): ?>
                            <canvas id="companyAppsChart" height="110"></canvas>
                        <?php else: ?>
                            <p class="text-muted text-center py-4">No application data yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="chart-card">
                        <h6><i class="fas fa-user-check me-2"></i>Hired per Company</h6>
                        <?php if (!empty($company_table_rows)): ?>
                            <?php foreach ($company_table_rows as $cr):
                                $rate = $cr['total_apps'] > 0 ? round(($cr['hired_count'] / $cr['total_apps']) * 100) : 0;
                            ?>
                            <div class="company-row">
                                <div style="flex:1; min-width:0;">
                                    <div style="font-weight:600; color:#1e293b; font-size:.88rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        <?php echo htmlspecialchars($cr['company_name']); ?>
                                    </div>
                                    <div style="font-size:.75rem; color:#94a3b8;">
                                        <?php echo $cr['total_apps']; ?> applicants &nbsp;·&nbsp; <?php echo $cr['hired_count']; ?> hired
                                    </div>
                                    <div class="progress mt-1" style="height:5px;">
                                        <div class="progress-bar bg-success" style="width:<?php echo $rate; ?>%;"></div>
                                    </div>
                                </div>
                                <span class="badge ms-2" style="background:#172554; color:white; font-size:.82rem; min-width:36px; text-align:center;">
                                    <?php echo $rate; ?>%
                                </span>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No data yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ── Summary Table ── -->
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="chart-card">
                        <h6><i class="fas fa-building me-2"></i>Top Industry Partners by Job Posts</h6>
                        <?php if (!empty($top_companies_rows)): ?>
                            <?php foreach ($top_companies_rows as $co): ?>
                            <div class="company-row">
                                <div>
                                    <div style="font-weight:600;color:#1e293b;"><?php echo htmlspecialchars($co['company_name']); ?></div>
                                    <small class="text-muted"><?php echo $co['approved_count']; ?> approved of <?php echo $co['job_count']; ?> posted</small>
                                </div>
                                <span class="badge" style="background:#172554;color:white;font-size:.85rem;"><?php echo $co['job_count']; ?> posts</span>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center py-3">No data yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="chart-card">
                        <h6><i class="fas fa-list me-2"></i>Quick Summary</h6>
                        <table class="table table-sm table-borderless">
                            <tbody>
                                <tr><td class="text-muted">Total Alumni Registered</td><td class="fw-bold"><?php echo $total_alumni; ?></td></tr>
                                <tr><td class="text-muted">Industry Partners (Total)</td><td class="fw-bold"><?php echo $total_industry; ?></td></tr>
                                <tr><td class="text-muted">Verified Partners</td><td class="fw-bold text-success"><?php echo $verified_industry; ?></td></tr>
                                <tr><td class="text-muted">Pending Partner Approval</td><td class="fw-bold text-warning"><?php echo $pending_industry; ?></td></tr>
                                <tr><td class="text-muted">Total Job Posts</td><td class="fw-bold"><?php echo $total_jobs; ?></td></tr>
                                <tr><td class="text-muted">Approved Job Posts</td><td class="fw-bold text-success"><?php echo $approved_jobs; ?></td></tr>
                                <tr><td class="text-muted">Pending Job Approval</td><td class="fw-bold text-warning"><?php echo $pending_jobs; ?></td></tr>
                                <tr><td class="text-muted">Rejected Job Posts</td><td class="fw-bold text-danger"><?php echo $rejected_jobs; ?></td></tr>
                                <tr><td class="text-muted">Total Applications</td><td class="fw-bold"><?php echo $total_apps; ?></td></tr>
                                <tr><td class="text-muted">Hired</td><td class="fw-bold text-success"><?php echo $hired_apps; ?></td></tr>
                                <tr><td class="text-muted">Accepted</td><td class="fw-bold text-primary"><?php echo $accepted_apps; ?></td></tr>
                                <tr><td class="text-muted">Total Hired / Accepted</td><td class="fw-bold text-success"><?php echo $placed_apps; ?></td></tr>
                                <tr><td class="text-muted">Placement Rate</td><td class="fw-bold text-primary"><?php echo $placement_rate; ?>%</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Monthly jobs line chart
    new Chart(document.getElementById('monthlyChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($months ?: ['No data']); ?>,
            datasets: [{
                label: 'Job Posts',
                data: <?php echo json_encode($month_counts ?: [0]); ?>,
                borderColor: '#172554',
                backgroundColor: 'rgba(23,37,84,0.1)',
                fill: true, tension: 0.4, pointRadius: 5
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    // Job status pie chart
    new Chart(document.getElementById('jobStatusChart'), {
        type: 'doughnut',
        data: {
            labels: ['Pending', 'Approved', 'Rejected', 'Closed'],
            datasets: [{
                data: [
                    <?php echo $jobs_by_status['pending']  ?? 0; ?>,
                    <?php echo $jobs_by_status['approved'] ?? 0; ?>,
                    <?php echo $jobs_by_status['rejected'] ?? 0; ?>,
                    <?php echo $jobs_by_status['closed']   ?? 0; ?>
                ],
                backgroundColor: ['#f59e0b','#10b981','#ef4444','#9ca3af']
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    <?php if ($total_apps > 0): ?>
    // Applications bar chart
    new Chart(document.getElementById('appsChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_map('ucfirst', array_keys($apps_by_status))); ?>,
            datasets: [{
                label: 'Applications',
                data: <?php echo json_encode(array_values($apps_by_status)); ?>,
                backgroundColor: '#172554'
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });
    <?php endif; ?>

    <?php if (!empty($course_labels)): ?>
    // Alumni by course bar chart
    new Chart(document.getElementById('courseChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($course_labels); ?>,
            datasets: [{
                label: 'Alumni',
                data: <?php echo json_encode($course_counts); ?>,
                backgroundColor: '#3b82f6'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { ticks: { font: { size: 10 } } } }
        }
    });
    <?php endif; ?>
    <?php if (!empty($company_labels)): ?>
    // Applicants per company stacked bar chart
    new Chart(document.getElementById('companyAppsChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($company_labels); ?>,
            datasets: [
                {
                    label: 'Hired',
                    data: <?php echo json_encode($company_hired); ?>,
                    backgroundColor: '#10b981'
                },
                {
                    label: 'Accepted',
                    data: <?php echo json_encode($company_accepted); ?>,
                    backgroundColor: '#3b82f6'
                },
                {
                    label: 'Pending',
                    data: <?php echo json_encode($company_pending); ?>,
                    backgroundColor: '#f59e0b'
                },
                {
                    label: 'Rejected',
                    data: <?php echo json_encode($company_rejected); ?>,
                    backgroundColor: '#ef4444'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                x: { stacked: true, ticks: { font: { size: 10 } } },
                y: { stacked: true, beginAtZero: true }
            }
        }
    });
    <?php endif; ?>
    </script>
</body>
</html>
