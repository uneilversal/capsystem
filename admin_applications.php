<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// ── Handle status update ─────────────────────────────────────
$updateMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_id'], $_POST['new_status'])) {
    $app_id    = intval($_POST['application_id']);
    $newStatus = $conn->real_escape_string($_POST['new_status']);
    $allowed   = ['pending','reviewed','shortlisted','accepted','hired','rejected'];
    if (in_array($newStatus, $allowed)) {
        $conn->query("UPDATE applications SET status = '$newStatus' WHERE id = $app_id");
    }
    $redirect = 'admin_applications.php';
    $params = [];
    if (isset($_GET['company_id']))  $params[] = 'company_id='  . intval($_GET['company_id']);
    if (isset($_GET['job_id']))      $params[] = 'job_id='      . intval($_GET['job_id']);
    if (isset($_GET['status']))      $params[] = 'status='      . urlencode($_GET['status']);
    if ($params) $redirect .= '?' . implode('&', $params) . '&updated=1';
    else         $redirect .= '?updated=1';
    header("Location: $redirect");
    exit;
}
if (isset($_GET['updated'])) $updateMsg = 'Application status updated successfully.';

// ── Filters ──────────────────────────────────────────────────
$filter_company_id = isset($_GET['company_id']) ? intval($_GET['company_id'])                       : 0;
$filter_job_id     = isset($_GET['job_id'])     ? intval($_GET['job_id'])                           : 0;
$filter_status     = isset($_GET['status'])     ? $conn->real_escape_string($_GET['status'])        : 'all';
$filter_search     = isset($_GET['search'])     ? $conn->real_escape_string(trim($_GET['search']))  : '';

// ── Column detection for alumni table ────────────────────────
$cols = [];
$r = $conn->query("SHOW COLUMNS FROM alumni");
if ($r) while ($c = $r->fetch_assoc()) $cols[] = $c['Field'];
$fn = in_array('first_name', $cols) ? 'first_name' : (in_array('firstname', $cols) ? 'firstname' : "''");
$ln = in_array('last_name',  $cols) ? 'last_name'  : (in_array('lastname',  $cols) ? 'lastname'  : "''");
$ph = in_array('phone_number', $cols) ? 'phone_number' : (in_array('phonenum', $cols) ? 'phonenum' : "''");
$co = in_array('course', $cols) ? 'course' : "'' as course";
$yr = in_array('year_graduated', $cols) ? 'year_graduated' : (in_array('batchyear', $cols) ? 'batchyear' : "''");
$rp = in_array('resume_path', $cols) ? 'al.resume_path' : "'' as resume_path";

// ── Global summary counts ─────────────────────────────────────
$status_counts = [];
$sc = $conn->query("SELECT status, COUNT(*) as c FROM applications GROUP BY status");
if ($sc) while ($row = $sc->fetch_assoc()) $status_counts[$row['status']] = $row['c'];
$total_apps = array_sum($status_counts);
$placed     = ($status_counts['hired'] ?? 0) + ($status_counts['accepted'] ?? 0);

// ── Companies sidebar ─────────────────────────────────────────
$companies_q = $conn->query(
    "SELECT i.id, i.company_name,
     COUNT(DISTINCT jp.id) as job_count,
     COUNT(a.id) as app_count
     FROM industry i
     JOIN job_posts jp ON jp.industry_id = i.id
     LEFT JOIN applications a ON a.job_id = jp.id
     GROUP BY i.id
     ORDER BY i.company_name ASC"
);
$companies = [];
if ($companies_q) while ($row = $companies_q->fetch_assoc()) $companies[] = $row;

// ── Build main data: company → job → applicants ───────────────
$where_parts = ["1=1"];
if ($filter_company_id > 0) $where_parts[] = "i.id = $filter_company_id";
if ($filter_job_id > 0)     $where_parts[] = "jp.id = $filter_job_id";
if ($filter_status !== 'all') $where_parts[] = "a.status = '$filter_status'";
if ($filter_search !== '')    $where_parts[] = "(al.$fn LIKE '%$filter_search%' OR al.$ln LIKE '%$filter_search%' OR al.email LIKE '%$filter_search%')";
$whereStr = implode(' AND ', $where_parts);

$applications_q = $conn->query(
    "SELECT a.id, a.status, a.applied_at, a.cover_letter,
            al.$fn as fname, al.$ln as lname, al.email, al.$ph as phone,
            al.$co, al.$yr as year_graduated, $rp,
            jp.id as job_id, jp.job_title, jp.job_type, jp.location,
            i.id as company_id, i.company_name
     FROM applications a
     JOIN alumni al ON a.alumni_id = al.id
     JOIN job_posts jp ON a.job_id = jp.id
     JOIN industry i ON jp.industry_id = i.id
     WHERE $whereStr
     ORDER BY i.company_name ASC, jp.job_title ASC, a.applied_at DESC"
);

$grouped = [];
if ($applications_q) {
    while ($app = $applications_q->fetch_assoc()) {
        $cid = $app['company_id'];
        $jid = $app['job_id'];
        if (!isset($grouped[$cid])) {
            $grouped[$cid] = ['name' => $app['company_name'], 'jobs' => []];
        }
        if (!isset($grouped[$cid]['jobs'][$jid])) {
            $grouped[$cid]['jobs'][$jid] = [
                'title'    => $app['job_title'],
                'type'     => $app['job_type'],
                'location' => $app['location'],
                'apps'     => []
            ];
        }
        $grouped[$cid]['jobs'][$jid]['apps'][] = $app;
    }
}

$statusDisplay = [
    'pending'     => ['#94a3b8', 'Pending'],
    'reviewed'    => ['#8b5cf6', 'Reviewed'],
    'shortlisted' => ['#f59e0b', 'Shortlisted'],
    'accepted'    => ['#3b82f6', 'Accepted'],
    'hired'       => ['#10b981', 'Hired'],
    'rejected'    => ['#ef4444', 'Rejected'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Applicants — Admin | CAPS</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="theme.css">
<style>
html, body { height: auto !important; overflow-y: auto !important; }

.summary-bar {
    background:white; border-radius:12px; padding:1rem 1.5rem;
    box-shadow:0 2px 8px rgba(0,0,0,.07); margin-bottom:1.5rem;
    display:flex; gap:1.5rem; flex-wrap:wrap; align-items:center;
}
.summary-stat { text-align:center; min-width:70px; }
.summary-stat .num { font-size:1.6rem; font-weight:700; color:#172554; line-height:1; }
.summary-stat .lbl { font-size:.75rem; color:#94a3b8; margin-top:.1rem; }

.company-filter-item {
    display:flex; justify-content:space-between; align-items:center;
    padding:.45rem .75rem; border-radius:8px;
    text-decoration:none; color:#374151; font-size:.85rem;
    transition:background .15s; margin-bottom:2px;
}
.company-filter-item:hover, .company-filter-item.active { background:#eff6ff; color:#1e40af; }
.company-filter-item .badge { background:#172554; color:white; font-size:.72rem; }

.company-section {
    background:white; border-radius:14px;
    box-shadow:0 2px 10px rgba(0,0,0,.07);
    margin-bottom:1.5rem; overflow:hidden;
}
.company-header {
    background:linear-gradient(135deg,#172554 0%,#1e3a8a 100%);
    color:white; padding:1rem 1.5rem;
    display:flex; justify-content:space-between; align-items:center;
    cursor:pointer; user-select:none;
}
.company-header:hover { background:linear-gradient(135deg,#1e3a8a 0%,#1d4ed8 100%); }
.company-header .company-name { font-size:1.05rem; font-weight:700; }
.company-header .company-meta { font-size:.82rem; opacity:.8; margin-top:.15rem; }
.company-body { padding:1.25rem 1.5rem; }

.job-block { border:1px solid #e5e7eb; border-radius:10px; margin-bottom:1rem; overflow:hidden; }
.job-block-header {
    background:#f8fafc; padding:.75rem 1rem;
    display:flex; justify-content:space-between; align-items:center; cursor:pointer;
}
.job-block-header:hover { background:#eff6ff; }
.job-block-title { font-weight:700; color:#1e293b; font-size:.93rem; }
.job-block-meta  { font-size:.8rem; color:#64748b; margin-top:.1rem; }
.job-block-body  { padding:.75rem 1rem; }

.app-card {
    background:#fafafa; border-radius:8px;
    padding:1rem 1.1rem; margin-bottom:.7rem;
    border-left:4px solid #e5e7eb; transition:box-shadow .15s;
}
.app-card:hover { box-shadow:0 3px 12px rgba(0,0,0,.1); }
.app-card.status-hired      { border-left-color:#10b981; }
.app-card.status-accepted   { border-left-color:#3b82f6; }
.app-card.status-shortlisted{ border-left-color:#f59e0b; }
.app-card.status-rejected   { border-left-color:#ef4444; }
.app-card.status-pending    { border-left-color:#94a3b8; }
.app-card.status-reviewed   { border-left-color:#8b5cf6; }

.pill { padding:.22rem .7rem; border-radius:20px; font-size:.76rem; font-weight:600; display:inline-block; }
.pill-pending    { background:#f1f5f9; color:#475569; }
.pill-reviewed   { background:#ede9fe; color:#6d28d9; }
.pill-shortlisted{ background:#fef3c7; color:#92400e; }
.pill-accepted   { background:#dbeafe; color:#1e40af; }
.pill-hired      { background:#d1fae5; color:#065f46; }
.pill-rejected   { background:#fee2e2; color:#991b1b; }

.filter-panel {
    background:white; border-radius:12px; padding:1rem 1.5rem;
    box-shadow:0 2px 8px rgba(0,0,0,.07); margin-bottom:1.25rem;
}
.collapse-icon { transition:transform .2s; }
.collapsed .collapse-icon { transform:rotate(-90deg); }
.no-apps { text-align:center; padding:2rem 1rem; color:#9ca3af; }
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
        <li class="active"><a href="admin_applications.php"><i class="fas fa-file-alt"></i> Applicants</a></li>
        <li><a href="admin_analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
        <li class="logout-link"><a href="admin_login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</nav>

<main class="dashboard-main">
    <header class="top-bar">
        <h2><i class="fas fa-file-alt me-2"></i>Applicants by Company</h2>
        <div class="admin-profile">
            <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong></span>
        </div>
    </header>

    <section class="content-wrapper">

        <?php if ($updateMsg): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($updateMsg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Summary Bar -->
        <div class="summary-bar">
            <div class="summary-stat">
                <div class="num"><?php echo $total_apps; ?></div>
                <div class="lbl">Total</div>
            </div>
            <?php foreach ($statusDisplay as $s => [$color, $label]):
                $cnt = $status_counts[$s] ?? 0; ?>
            <div class="summary-stat">
                <div class="num" style="color:<?php echo $color; ?>"><?php echo $cnt; ?></div>
                <div class="lbl"><?php echo $label; ?></div>
            </div>
            <?php endforeach; ?>
            <div class="ms-auto summary-stat">
                <div class="num" style="color:#10b981;"><?php echo $placed; ?></div>
                <div class="lbl">Placed Total</div>
            </div>
        </div>

        <div class="row g-4">

            <!-- Company Sidebar -->
            <div class="col-lg-3">
                <div class="filter-panel">
                    <div class="fw-bold mb-2" style="color:#172554; font-size:.9rem;">
                        <i class="fas fa-building me-1"></i> Filter by Company
                    </div>
                    <a href="admin_applications.php<?php echo $filter_status !== 'all' ? '?status='.$filter_status : ''; ?>"
                       class="company-filter-item <?php echo $filter_company_id === 0 ? 'active' : ''; ?> mb-1">
                        All Companies
                        <span class="badge"><?php echo $total_apps; ?></span>
                    </a>
                    <?php foreach ($companies as $comp):
                        $href = 'admin_applications.php?company_id=' . $comp['id'];
                        if ($filter_status !== 'all') $href .= '&status=' . urlencode($filter_status);
                    ?>
                    <a href="<?php echo $href; ?>"
                       class="company-filter-item <?php echo $filter_company_id === $comp['id'] ? 'active' : ''; ?>">
                        <span style="flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding-right:.4rem;">
                            <?php echo htmlspecialchars($comp['company_name']); ?>
                            <br><small class="text-muted"><?php echo $comp['job_count']; ?> job<?php echo $comp['job_count'] != 1 ? 's' : ''; ?></small>
                        </span>
                        <span class="badge"><?php echo $comp['app_count']; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">

                <!-- Search + Status filter -->
                <div class="filter-panel mb-3">
                    <form method="GET" class="row g-2 align-items-end">
                        <?php if ($filter_company_id): ?>
                            <input type="hidden" name="company_id" value="<?php echo $filter_company_id; ?>">
                        <?php endif; ?>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:.85rem;">Search Applicant</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" name="search" class="form-control"
                                       placeholder="Name or email..."
                                       value="<?php echo htmlspecialchars($filter_search); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:.85rem;">Status</label>
                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Statuses</option>
                                <?php foreach (array_keys($statusDisplay) as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $filter_status === $s ? 'selected' : ''; ?>>
                                        <?php echo ucfirst($s); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-filter me-1"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>

                <?php if (!empty($grouped)): ?>
                    <?php foreach ($grouped as $cid => $company):
                        $total_c = array_sum(array_map(fn($j) => count($j['apps']), $company['jobs']));
                        $hired_c = array_sum(array_map(fn($j) => count(array_filter($j['apps'], fn($a) => $a['status'] === 'hired')), $company['jobs']));
                        $job_count_c = count($company['jobs']);
                    ?>
                    <div class="company-section">

                        <div class="company-header"
                             data-bs-toggle="collapse"
                             data-bs-target="#company-<?php echo $cid; ?>"
                             aria-expanded="true">
                            <div>
                                <div class="company-name">
                                    <i class="fas fa-building me-2"></i>
                                    <?php echo htmlspecialchars($company['name']); ?>
                                </div>
                                <div class="company-meta">
                                    <?php echo $job_count_c; ?> job post<?php echo $job_count_c != 1 ? 's' : ''; ?>
                                    &nbsp;·&nbsp; <?php echo $total_c; ?> applicant<?php echo $total_c != 1 ? 's' : ''; ?>
                                    &nbsp;·&nbsp; <?php echo $hired_c; ?> hired
                                </div>
                            </div>
                            <i class="fas fa-chevron-down collapse-icon"></i>
                        </div>

                        <div class="collapse show company-body" id="company-<?php echo $cid; ?>">
                            <?php foreach ($company['jobs'] as $jid => $job):
                                $job_hired = count(array_filter($job['apps'], fn($a) => $a['status'] === 'hired'));
                                $job_total = count($job['apps']);
                            ?>
                            <div class="job-block">
                                <div class="job-block-header"
                                     data-bs-toggle="collapse"
                                     data-bs-target="#job-<?php echo $jid; ?>"
                                     aria-expanded="true">
                                    <div>
                                        <div class="job-block-title">
                                            <i class="fas fa-briefcase me-2 text-primary"></i>
                                            <?php echo htmlspecialchars($job['title']); ?>
                                        </div>
                                        <div class="job-block-meta">
                                            <?php if (!empty($job['type'])): ?>
                                                <span class="me-2"><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($job['type']); ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($job['location'])): ?>
                                                <span><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($job['location']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-secondary"><?php echo $job_total; ?> applicant<?php echo $job_total != 1 ? 's' : ''; ?></span>
                                        <?php if ($job_hired > 0): ?>
                                            <span class="badge" style="background:#10b981;"><?php echo $job_hired; ?> hired</span>
                                        <?php endif; ?>
                                        <i class="fas fa-chevron-down collapse-icon ms-1"></i>
                                    </div>
                                </div>

                                <div class="collapse show job-block-body" id="job-<?php echo $jid; ?>">
                                    <?php foreach ($job['apps'] as $app):
                                        $fullName = trim(($app['fname'] ?? '') . ' ' . ($app['lname'] ?? ''));
                                        $statusClass = 'status-' . ($app['status'] ?? 'pending');
                                        $qp = [];
                                        if ($filter_company_id) $qp[] = 'company_id='.$filter_company_id;
                                        if ($filter_status !== 'all') $qp[] = 'status='.urlencode($filter_status);
                                        $formAction = 'admin_applications.php' . ($qp ? '?' . implode('&', $qp) : '');
                                    ?>
                                    <div class="app-card <?php echo $statusClass; ?>">
                                        <div class="row align-items-start">
                                            <div class="col-md-7">
                                                <div style="font-weight:700; font-size:.97rem; color:#172554;">
                                                    <?php echo htmlspecialchars($fullName ?: $app['email']); ?>
                                                </div>
                                                <div class="d-flex flex-wrap gap-2 mt-1 mb-1" style="font-size:.81rem; color:#64748b;">
                                                    <span><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($app['email']); ?></span>
                                                    <?php if (!empty($app['phone'])): ?>
                                                        <span><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($app['phone']); ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($app['course'])): ?>
                                                        <span><i class="fas fa-graduation-cap me-1"></i><?php echo htmlspecialchars($app['course']); ?></span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($app['year_graduated'])): ?>
                                                        <span><i class="fas fa-calendar me-1"></i>Grad: <?php echo htmlspecialchars($app['year_graduated']); ?></span>
                                                    <?php endif; ?>
                                                </div>

                                                <?php if (!empty($app['cover_letter'])): ?>
                                                <div style="color:#64748b; font-size:.83rem; margin-top:.3rem;">
                                                    <strong>Cover Letter:</strong>
                                                    <span class="cover-short-<?php echo $app['id']; ?>">
                                                        <?php echo htmlspecialchars(substr($app['cover_letter'], 0, 130)); ?>
                                                        <?php if (strlen($app['cover_letter']) > 130): ?>...<?php endif; ?>
                                                    </span>
                                                    <?php if (strlen($app['cover_letter']) > 130): ?>
                                                    <span class="cover-full-<?php echo $app['id']; ?>" style="display:none;">
                                                        <?php echo htmlspecialchars($app['cover_letter']); ?>
                                                    </span>
                                                    <button class="ms-1" onclick="toggleCover(<?php echo $app['id']; ?>)"
                                                            style="font-size:.78rem; color:#3b82f6; cursor:pointer; border:none; background:none; padding:0;">
                                                        Show more
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                                <?php endif; ?>

                                                <div class="d-flex gap-2 mt-2">
                                                    <?php if (!empty($app['resume_path'])): ?>
                                                    <a href="<?php echo htmlspecialchars($app['resume_path']); ?>" target="_blank"
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-file-pdf me-1"></i> Resume
                                                    </a>
                                                    <?php endif; ?>
                                                    <a href="mailto:<?php echo htmlspecialchars($app['email']); ?>"
                                                       class="btn btn-sm btn-outline-secondary">
                                                        <i class="fas fa-envelope me-1"></i> Email
                                                    </a>
                                                </div>

                                                <div class="text-muted mt-1" style="font-size:.76rem;">
                                                    <i class="fas fa-clock me-1"></i>Applied: <?php echo date('M d, Y — h:i A', strtotime($app['applied_at'])); ?>
                                                </div>
                                            </div>

                                            <div class="col-md-5 text-md-end mt-3 mt-md-0">
                                                <span class="pill pill-<?php echo htmlspecialchars($app['status']); ?> mb-2 d-inline-block">
                                                    <?php echo ucfirst($app['status']); ?>
                                                </span>
                                                <form method="POST" action="<?php echo $formAction; ?>">
                                                    <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                                                    <select name="new_status" class="form-select form-select-sm mt-1"
                                                            onchange="if(confirm('Update status for <?php echo addslashes($fullName ?: $app['email']); ?>?')) this.form.submit(); else this.value='';">
                                                        <option value="">Update status…</option>
                                                        <?php foreach (array_keys($statusDisplay) as $s): ?>
                                                            <option value="<?php echo $s; ?>" <?php echo $app['status'] === $s ? 'disabled' : ''; ?>>
                                                                <?php echo ucfirst($s); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>

                <?php else: ?>
                <div class="no-apps">
                    <i class="fas fa-inbox" style="font-size:3rem; margin-bottom:1rem; display:block;"></i>
                    <h5>No Applications Found</h5>
                    <p class="text-muted">
                        <?php echo ($filter_company_id || $filter_job_id || $filter_status !== 'all' || $filter_search)
                            ? 'Try adjusting your filters.'
                            : 'No alumni have applied yet.'; ?>
                    </p>
                    <?php if ($filter_company_id || $filter_job_id || $filter_status !== 'all' || $filter_search): ?>
                        <a href="admin_applications.php" class="btn btn-outline-primary mt-2">Clear Filters</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleCover(id) {
    const s = document.querySelector('.cover-short-' + id);
    const f = document.querySelector('.cover-full-'  + id);
    const btn = event.target;
    if (f.style.display === 'none') {
        s.style.display = 'none'; f.style.display = 'inline'; btn.textContent = 'Show less';
    } else {
        s.style.display = 'inline'; f.style.display = 'none'; btn.textContent = 'Show more';
    }
}
document.querySelectorAll('[data-bs-toggle="collapse"]').forEach(el => {
    const target = document.querySelector(el.getAttribute('data-bs-target'));
    if (!target) return;
    target.addEventListener('hide.bs.collapse', () => el.classList.add('collapsed'));
    target.addEventListener('show.bs.collapse', () => el.classList.remove('collapsed'));
});
</script>
</body>
</html>
