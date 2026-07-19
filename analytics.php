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
$stmt->close();

// Get statistics
// Total job posts
$total_jobs_sql = "SELECT COUNT(*) as total FROM job_posts WHERE industry_id = ?";
$stmt = $conn->prepare($total_jobs_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_jobs = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Active jobs
$active_jobs_sql = "SELECT COUNT(*) as total FROM job_posts WHERE industry_id = ? AND status = 'active'";
$stmt = $conn->prepare($active_jobs_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$active_jobs = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Total applications
$total_apps_sql = "SELECT COUNT(*) as total FROM applications a 
                   JOIN job_posts jp ON a.job_id = jp.id 
                   WHERE jp.industry_id = ?";
$stmt = $conn->prepare($total_apps_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_applications = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Applications by status
$apps_by_status_sql = "SELECT a.status, COUNT(*) as count 
                       FROM applications a 
                       JOIN job_posts jp ON a.job_id = jp.id 
                       WHERE jp.industry_id = ? 
                       GROUP BY a.status";
$stmt = $conn->prepare($apps_by_status_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$apps_by_status_result = $stmt->get_result();
$apps_by_status = [];
while ($row = $apps_by_status_result->fetch_assoc()) {
    $apps_by_status[$row['status']] = $row['count'];
}
$stmt->close();

// Top performing jobs
$top_jobs_sql = "SELECT jp.job_title, jp.job_type, jp.created_at,
                 COUNT(a.id) as application_count
                 FROM job_posts jp
                 LEFT JOIN applications a ON jp.id = a.job_id
                 WHERE jp.industry_id = ?
                 GROUP BY jp.id
                 ORDER BY application_count DESC
                 LIMIT 5";
$stmt = $conn->prepare($top_jobs_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$top_jobs = $stmt->get_result();
$stmt->close();

// Recent applications
$recent_apps_sql = "SELECT a.applied_at, al.first_name, al.last_name, jp.job_title, a.status
                    FROM applications a
                    JOIN alumni al ON a.alumni_id = al.id
                    JOIN job_posts jp ON a.job_id = jp.id
                    WHERE jp.industry_id = ?
                    ORDER BY a.applied_at DESC
                    LIMIT 10";
$stmt = $conn->prepare($recent_apps_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_apps = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        html, body { height: auto !important; overflow-y: auto !important; }
        .chart-card {
            background: white; border-radius: var(--radius-md);
            padding: 1.5rem; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem;
        }
        .chart-card h5 { color: var(--primary); font-weight: 700; margin-bottom: 1rem; }
    </style>
</head>
<body class="dashboard-body">

    <?php $current_page = 'analytics'; $is_complete = true; include '_industry_sidebar.php'; ?>

    <main class="dashboard-main">

        <header class="top-bar">
            <h2><i class="fas fa-chart-line me-2"></i>Analytics</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($industry['company_name'] ?? 'Partner'); ?></strong></span>
            </div>
        </header>

        <section class="content-wrapper">

            <!-- KPI Cards -->
            <div class="stats-row mb-4">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_jobs; ?></div>
                    <div class="stat-label">Total Job Posts</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number blue"><?php echo $active_jobs; ?></div>
                    <div class="stat-label">Active Jobs</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_applications; ?></div>
                    <div class="stat-label">Total Applications</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number green"><?php echo isset($apps_by_status['shortlisted']) ? $apps_by_status['shortlisted'] : 0; ?></div>
                    <div class="stat-label">Shortlisted</div>
                </div>
            </div>

            <!-- Charts -->
            <div class="row g-4 mb-4">
                <div class="col-lg-6">
                    <div class="chart-card">
                        <h5><i class="fas fa-chart-pie me-2"></i>Applications by Status</h5>
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="chart-card">
                        <h5><i class="fas fa-chart-bar me-2"></i>Top Performing Jobs</h5>
                        <canvas id="topJobsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Top Jobs Table -->
            <div class="card-panel mb-4">
                <div class="card-heading"><i class="fas fa-trophy me-2"></i>Top Performing Jobs</div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th>Job Title</th><th>Type</th><th>Posted Date</th><th>Applications</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($top_jobs->num_rows > 0): ?>
                                <?php while ($job = $top_jobs->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($job['job_title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($job['job_type']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($job['created_at'])); ?></td>
                                    <td><span class="pill pill-reviewed"><?php echo $job['application_count']; ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No jobs posted yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Applications Table -->
            <div class="card-panel">
                <div class="card-heading"><i class="fas fa-clock me-2"></i>Recent Applications</div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th>Applicant</th><th>Job Applied</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_apps->num_rows > 0): ?>
                                <?php while ($app = $recent_apps->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                    <td><?php echo htmlspecialchars($app['job_title']); ?></td>
                                    <td>
                                        <span class="pill pill-<?php echo $app['status'] === 'accepted' ? 'approved' : ($app['status'] === 'rejected' ? 'rejected' : 'pending'); ?>">
                                            <?php echo ucfirst($app['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-muted" style="font-size:.83rem;"><?php echo date('M d, Y', strtotime($app['applied_at'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">No applications yet</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Applications by Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Reviewed', 'Shortlisted', 'Accepted', 'Rejected'],
                datasets: [{
                    data: [
                        <?php echo isset($apps_by_status['pending']) ? $apps_by_status['pending'] : 0; ?>,
                        <?php echo isset($apps_by_status['reviewed']) ? $apps_by_status['reviewed'] : 0; ?>,
                        <?php echo isset($apps_by_status['shortlisted']) ? $apps_by_status['shortlisted'] : 0; ?>,
                        <?php echo isset($apps_by_status['accepted']) ? $apps_by_status['accepted'] : 0; ?>,
                        <?php echo isset($apps_by_status['rejected']) ? $apps_by_status['rejected'] : 0; ?>
                    ],
                    backgroundColor: [
                        '#fbbf24',
                        '#60a5fa',
                        '#a78bfa',
                        '#34d399',
                        '#f87171'
                    ]
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Top Jobs Chart
        const topJobsCtx = document.getElementById('topJobsChart').getContext('2d');
        new Chart(topJobsCtx, {
            type: 'bar',
            data: {
                labels: [
                    <?php 
                    $top_jobs->data_seek(0);
                    while ($job = $top_jobs->fetch_assoc()): 
                    ?>
                        '<?php echo addslashes(substr($job['job_title'], 0, 20)); ?>',
                    <?php endwhile; ?>
                ],
                datasets: [{
                    label: 'Applications',
                    data: [
                        <?php 
                        $top_jobs->data_seek(0);
                        while ($job = $top_jobs->fetch_assoc()): 
                        ?>
                            <?php echo $job['application_count']; ?>,
                        <?php endwhile; ?>
                    ],
                    backgroundColor: '#172554'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>

</body>
</html>
