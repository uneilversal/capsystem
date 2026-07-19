<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'industry') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch industry data
$stmt = $conn->prepare("SELECT * FROM industry WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$industry = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'], $_POST['application_id'])) {
    $app_id    = intval($_POST['application_id']);
    $newStatus = $conn->real_escape_string($_POST['new_status']);
    $allowed   = ['pending','reviewed','shortlisted','accepted','rejected','hired'];
    if (in_array($newStatus, $allowed)) {
        $stmt = $conn->prepare(
            "UPDATE applications a
             JOIN job_posts jp ON a.job_id = jp.id
             SET a.status = ?
             WHERE a.id = ? AND jp.industry_id = ?"
        );
        $stmt->bind_param("sii", $newStatus, $app_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    $job_id_back = intval($_POST['job_id_back'] ?? 0);
    header("Location: view-applications.php" . ($job_id_back ? "?job_id=$job_id_back" : ""));
    exit;
}

// Which view?
$selected_job_id = isset($_GET['job_id']) ? intval($_GET['job_id']) : 0;
$filter_status   = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : 'all';

// Column detection for alumni
$cols = [];
$r = $conn->query("SHOW COLUMNS FROM alumni");
if ($r) while ($c = $r->fetch_assoc()) $cols[] = $c['Field'];
$fn = in_array('first_name',    $cols) ? 'first_name'    : (in_array('firstname', $cols)  ? 'firstname'    : "''");
$ln = in_array('last_name',     $cols) ? 'last_name'     : (in_array('lastname',  $cols)  ? 'lastname'     : "''");
$ph = in_array('phone_number',  $cols) ? 'phone_number'  : (in_array('phonenum',  $cols)  ? 'phonenum'     : "''");
$co = in_array('course',        $cols) ? 'course'        : "'' as course";
$yr = in_array('year_graduated',$cols) ? 'year_graduated': (in_array('batchyear', $cols)  ? 'batchyear'    : "''");
$rp = in_array('resume_path',   $cols) ? 'al.resume_path': "'' as resume_path";

// Job list with counts
$safe_uid = intval($user_id);
$jobs_with_counts = $conn->query(
    "SELECT jp.id, jp.job_title, jp.job_type, jp.location, jp.status, jp.created_at,
            COUNT(a.id) as total_apps,
            SUM(CASE WHEN a.status='pending'     THEN 1 ELSE 0 END) as cnt_pending,
            SUM(CASE WHEN a.status='reviewed'    THEN 1 ELSE 0 END) as cnt_reviewed,
            SUM(CASE WHEN a.status='shortlisted' THEN 1 ELSE 0 END) as cnt_shortlisted,
            SUM(CASE WHEN a.status='accepted'    THEN 1 ELSE 0 END) as cnt_accepted,
            SUM(CASE WHEN a.status='rejected'    THEN 1 ELSE 0 END) as cnt_rejected,
            SUM(CASE WHEN a.status='hired'       THEN 1 ELSE 0 END) as cnt_hired
     FROM job_posts jp
     LEFT JOIN applications a ON a.job_id = jp.id
     WHERE jp.industry_id = $safe_uid
     GROUP BY jp.id
     ORDER BY total_apps DESC, jp.created_at DESC"
);

$jobs_data = [];
$total_apps_all = 0;
if ($jobs_with_counts) {
    while ($row = $jobs_with_counts->fetch_assoc()) {
        $jobs_data[] = $row;
        $total_apps_all += $row['total_apps'];
    }
}

// Drill-down: load applicants for selected job
$selected_job = null;
$applicants   = null;
if ($selected_job_id > 0) {
    $js = $conn->prepare("SELECT id, job_title, job_type, location FROM job_posts WHERE id = ? AND industry_id = ?");
    $js->bind_param("ii", $selected_job_id, $user_id);
    $js->execute();
    $selected_job = $js->get_result()->fetch_assoc();
    $js->close();

    if ($selected_job) {
        $statusWhere = $filter_status !== 'all' ? "AND a.status = '$filter_status'" : '';
        $applicants  = $conn->query(
            "SELECT a.id, a.status, a.applied_at, a.cover_letter,
                    al.$fn as fname, al.$ln as lname, al.email,
                    al.$ph as phone, al.$co, al.$yr as year_graduated, $rp
             FROM applications a
             JOIN alumni al ON a.alumni_id = al.id
             WHERE a.job_id = $selected_job_id $statusWhere
             ORDER BY a.applied_at DESC"
        );
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applications — CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        html, body { height: auto !important; overflow-y: auto !important; }

        .job-card {
            background: white; border-radius: 12px;
            padding: 1.2rem 1.5rem; margin-bottom: .85rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.07);
            border-left: 5px solid #e5e7eb;
            display: flex; align-items: center;
            justify-content: space-between; gap: 1rem;
            text-decoration: none; color: inherit;
            transition: box-shadow .2s, border-color .2s;
        }
        .job-card:hover      { box-shadow: 0 4px 16px rgba(0,0,0,.13); border-left-color: #172554; color: inherit; }
        .job-card.has-apps   { border-left-color: #3b82f6; }
        .job-card.no-apps    { opacity: .8; }
        .job-title-text { font-weight: 700; font-size: 1rem; color: #172554; }
        .job-meta       { font-size: .82rem; color: #64748b; margin-top: .2rem; }

        .app-count-badge { text-align: center; min-width: 64px; flex-shrink: 0; }
        .app-count-badge .big-num { font-size: 2rem; font-weight: 800; line-height:1; color: #172554; }
        .app-count-badge .big-num.zero { color: #cbd5e1; }
        .app-count-badge .lbl { font-size: .72rem; color: #94a3b8; }

        .status-row { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .45rem; }
        .mini-pill  { font-size: .71rem; font-weight: 600; padding: .15rem .5rem; border-radius: 20px; }
        .mp-pending     { background:#f1f5f9; color:#475569; }
        .mp-reviewed    { background:#ede9fe; color:#6d28d9; }
        .mp-shortlisted { background:#fef3c7; color:#92400e; }
        .mp-accepted    { background:#dbeafe; color:#1e40af; }
        .mp-rejected    { background:#fee2e2; color:#991b1b; }
        .mp-hired       { background:#d1fae5; color:#065f46; }

        .app-card { background: white; border-radius: 12px; padding: 1.2rem 1.5rem; margin-bottom: .8rem; box-shadow: 0 2px 8px rgba(0,0,0,.07); border-left: 5px solid #e5e7eb; }
        .app-card.s-pending     { border-left-color: #94a3b8; }
        .app-card.s-reviewed    { border-left-color: #8b5cf6; }
        .app-card.s-shortlisted { border-left-color: #f59e0b; }
        .app-card.s-accepted    { border-left-color: #10b981; }
        .app-card.s-rejected    { border-left-color: #ef4444; }
        .app-card.s-hired       { border-left-color: #059669; }

        .pill { padding:.25rem .7rem; border-radius:20px; font-size:.78rem; font-weight:600; display:inline-block; }
        .pill-pending     { background:#f1f5f9; color:#475569; }
        .pill-reviewed    { background:#ede9fe; color:#6d28d9; }
        .pill-shortlisted { background:#fef3c7; color:#92400e; }
        .pill-accepted    { background:#dbeafe; color:#1e40af; }
        .pill-rejected    { background:#fee2e2; color:#991b1b; }
        .pill-hired       { background:#d1fae5; color:#065f46; }

        .back-bar { background:white; border-radius:12px; padding:.85rem 1.25rem; margin-bottom:1.25rem; box-shadow:0 2px 8px rgba(0,0,0,.06); display:flex; align-items:center; gap:1rem; flex-wrap:wrap; }
        .back-bar a { color:#172554; text-decoration:none; font-weight:600; font-size:.9rem; }
        .back-bar a:hover { text-decoration:underline; }

        .summary-strip { display:flex; gap:1.5rem; flex-wrap:wrap; background:white; border-radius:12px; padding:.9rem 1.5rem; margin-bottom:1.25rem; box-shadow:0 2px 8px rgba(0,0,0,.06); }
        .ss-item .num { font-size:1.4rem; font-weight:700; color:#172554; line-height:1; }
        .ss-item .lbl { font-size:.72rem; color:#94a3b8; }
    </style>
</head>
<body class="dashboard-body">

    <?php $current_page = 'applications'; $is_complete = true; include '_industry_sidebar.php'; ?>

    <main class="dashboard-main">
        <header class="top-bar">
            <h2><i class="fas fa-file-alt me-2"></i>Applications</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($industry['company_name'] ?? 'Partner'); ?></strong></span>
            </div>
        </header>

        <section class="content-wrapper">

        <?php if ($selected_job && $selected_job_id > 0): ?>

            <!-- ── DRILL-DOWN: applicants for one job ── -->
            <div class="back-bar">
                <a href="view-applications.php"><i class="fas fa-arrow-left me-2"></i>All Job Postings</a>
                <span style="color:#cbd5e1;">|</span>
                <span style="font-weight:700;color:#172554;"><?php echo htmlspecialchars($selected_job['job_title']); ?></span>
                <?php if (!empty($selected_job['location'])): ?>
                    <span style="font-size:.83rem;color:#64748b;"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($selected_job['location']); ?></span>
                <?php endif; ?>
            </div>

            <!-- Status filter tabs -->
            <div class="d-flex gap-2 flex-wrap mb-3">
                <?php foreach (['all'=>'All','pending'=>'Pending','reviewed'=>'Reviewed','shortlisted'=>'Shortlisted','accepted'=>'Accepted','rejected'=>'Rejected','hired'=>'Hired'] as $sv => $sl): ?>
                <a href="view-applications.php?job_id=<?php echo $selected_job_id; ?><?php echo $sv !== 'all' ? '&status='.$sv : ''; ?>"
                   class="btn btn-sm <?php echo $filter_status === $sv || ($sv === 'all' && $filter_status === 'all') ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                    <?php echo $sl; ?>
                </a>
                <?php endforeach; ?>
            </div>

            <?php if ($applicants && $applicants->num_rows > 0):
                $cnt = 0;
                while ($app = $applicants->fetch_assoc()):
                    $cnt++;
                    $fullName = trim(($app['fname'] ?? '') . ' ' . ($app['lname'] ?? '')) ?: $app['email'];
            ?>
            <div class="app-card s-<?php echo htmlspecialchars($app['status']); ?>">
                <div class="row align-items-start">
                    <div class="col-md-8">
                        <div style="font-weight:700;font-size:.98rem;color:#172554;">
                            <?php echo htmlspecialchars($fullName); ?>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-1 mb-2" style="font-size:.81rem;color:#64748b;">
                            <span><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($app['email']); ?></span>
                            <?php if (!empty($app['phone'])): ?><span><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($app['phone']); ?></span><?php endif; ?>
                            <?php if (!empty($app['course'])): ?><span><i class="fas fa-graduation-cap me-1"></i><?php echo htmlspecialchars($app['course']); ?></span><?php endif; ?>
                            <?php if (!empty($app['year_graduated'])): ?><span><i class="fas fa-calendar me-1"></i>Grad <?php echo htmlspecialchars($app['year_graduated']); ?></span><?php endif; ?>
                        </div>
                        <?php if (!empty($app['cover_letter'])): ?>
                        <div style="font-size:.83rem;color:#64748b;margin-bottom:.5rem;">
                            <strong>Cover Letter:</strong>
                            <span class="cl-short-<?php echo $app['id']; ?>"><?php echo htmlspecialchars(substr($app['cover_letter'], 0, 160)); ?><?php if (strlen($app['cover_letter']) > 160): ?>…<?php endif; ?></span>
                            <?php if (strlen($app['cover_letter']) > 160): ?>
                            <span class="cl-full-<?php echo $app['id']; ?>" style="display:none;"><?php echo htmlspecialchars($app['cover_letter']); ?></span>
                            <button onclick="toggleCL(<?php echo $app['id']; ?>)" style="border:none;background:none;color:#3b82f6;font-size:.78rem;cursor:pointer;padding:0;margin-left:4px;">Show more</button>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($app['resume_path'])): ?>
                        <a href="<?php echo htmlspecialchars($app['resume_path']); ?>" target="_blank" class="btn btn-sm btn-outline-primary me-2">
                            <i class="fas fa-file-pdf me-1"></i>View Resume
                        </a>
                        <?php endif; ?>
                        <div style="font-size:.76rem;color:#94a3b8;margin-top:.5rem;">
                            <i class="fas fa-clock me-1"></i>Applied <?php echo date('M d, Y · h:i A', strtotime($app['applied_at'])); ?>
                        </div>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <span class="pill pill-<?php echo htmlspecialchars($app['status']); ?> mb-2">
                            <?php echo ucfirst($app['status']); ?>
                        </span>
                        <form method="POST" action="view-applications.php?job_id=<?php echo $selected_job_id; ?>" class="mt-2">
                            <input type="hidden" name="application_id" value="<?php echo $app['id']; ?>">
                            <input type="hidden" name="job_id_back"    value="<?php echo $selected_job_id; ?>">
                            <input type="hidden" name="update_status"  value="1">
                            <select name="new_status" class="form-select form-select-sm mb-2"
                                    onchange="if(confirm('Update status for <?php echo addslashes($fullName); ?>?')) this.form.submit(); else this.value='';">
                                <option value="">Update status…</option>
                                <?php foreach (['pending','reviewed','shortlisted','accepted','rejected','hired'] as $s): ?>
                                    <option value="<?php echo $s; ?>" <?php echo $app['status'] === $s ? 'disabled' : ''; ?>><?php echo ucfirst($s); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <a href="mailto:<?php echo htmlspecialchars($app['email']); ?>" class="btn btn-sm btn-outline-secondary w-100">
                            <i class="fas fa-envelope me-1"></i>Email Applicant
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
            <div style="font-size:.8rem;color:#94a3b8;text-align:right;margin-top:.5rem;">
                <?php echo $cnt; ?> applicant<?php echo $cnt !== 1 ? 's' : ''; ?> shown
            </div>

            <?php else: ?>
            <div style="text-align:center;padding:3rem 1rem;color:#9ca3af;">
                <i class="fas fa-inbox" style="font-size:3rem;margin-bottom:1rem;display:block;"></i>
                <h5>No Applicants <?php echo $filter_status !== 'all' ? 'with status "'.ucfirst($filter_status).'"' : 'Yet'; ?></h5>
                <?php if ($filter_status !== 'all'): ?>
                    <a href="view-applications.php?job_id=<?php echo $selected_job_id; ?>" class="btn btn-outline-primary mt-2">Show All</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        <?php else: ?>

            <!-- ── OVERVIEW: job cards with counts ── -->
            <div class="summary-strip">
                <div class="ss-item"><div class="num"><?php echo count($jobs_data); ?></div><div class="lbl">Job Postings</div></div>
                <div class="ss-item"><div class="num"><?php echo $total_apps_all; ?></div><div class="lbl">Total Applicants</div></div>
                <div class="ss-item"><div class="num"><?php echo count(array_filter($jobs_data, fn($j) => $j['total_apps'] > 0)); ?></div><div class="lbl">Jobs with Applicants</div></div>
            </div>

            <?php if (!empty($jobs_data)): ?>
                <p style="font-size:.85rem;color:#94a3b8;margin-bottom:.75rem;">Click a job posting to see its applicants.</p>
                <?php foreach ($jobs_data as $job): ?>
                <a href="view-applications.php?job_id=<?php echo $job['id']; ?>"
                   class="job-card <?php echo $job['total_apps'] > 0 ? 'has-apps' : 'no-apps'; ?>">
                    <div style="flex:1;min-width:0;">
                        <div class="job-title-text"><?php echo htmlspecialchars($job['job_title']); ?></div>
                        <div class="job-meta">
                            <?php if (!empty($job['job_type'])): ?><span><i class="fas fa-briefcase me-1"></i><?php echo htmlspecialchars($job['job_type']); ?></span><?php endif; ?>
                            <?php if (!empty($job['location'])): ?><span class="ms-2"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($job['location']); ?></span><?php endif; ?>
                        </div>
                        <?php if ($job['total_apps'] > 0): ?>
                        <div class="status-row">
                            <?php if ($job['cnt_pending']     > 0): ?><span class="mini-pill mp-pending"><?php     echo $job['cnt_pending'];     ?> Pending</span><?php endif; ?>
                            <?php if ($job['cnt_reviewed']    > 0): ?><span class="mini-pill mp-reviewed"><?php    echo $job['cnt_reviewed'];    ?> Reviewed</span><?php endif; ?>
                            <?php if ($job['cnt_shortlisted'] > 0): ?><span class="mini-pill mp-shortlisted"><?php echo $job['cnt_shortlisted']; ?> Shortlisted</span><?php endif; ?>
                            <?php if ($job['cnt_accepted']    > 0): ?><span class="mini-pill mp-accepted"><?php    echo $job['cnt_accepted'];    ?> Accepted</span><?php endif; ?>
                            <?php if ($job['cnt_rejected']    > 0): ?><span class="mini-pill mp-rejected"><?php    echo $job['cnt_rejected'];    ?> Rejected</span><?php endif; ?>
                            <?php if ($job['cnt_hired']       > 0): ?><span class="mini-pill mp-hired"><?php       echo $job['cnt_hired'];       ?> Hired</span><?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="app-count-badge">
                        <div class="big-num <?php echo $job['total_apps'] == 0 ? 'zero' : ''; ?>"><?php echo $job['total_apps']; ?></div>
                        <div class="lbl"><?php echo $job['total_apps'] == 1 ? 'applicant' : 'applicants'; ?></div>
                        <?php if ($job['total_apps'] > 0): ?>
                        <div style="font-size:.72rem;color:#3b82f6;margin-top:.25rem;font-weight:600;">View <i class="fas fa-chevron-right" style="font-size:.65rem;"></i></div>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align:center;padding:3rem 1rem;color:#9ca3af;">
                    <i class="fas fa-briefcase" style="font-size:3rem;margin-bottom:1rem;display:block;"></i>
                    <h5>No Job Postings Yet</h5>
                    <p>Post a job first and applicants will appear here once alumni apply.</p>
                    <a href="job-postings.php" class="btn-primary-caps mt-2"><i class="fas fa-plus me-1"></i>Post a Job</a>
                </div>
            <?php endif; ?>

        <?php endif; ?>

        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleCL(id) {
        const s = document.querySelector('.cl-short-' + id);
        const f = document.querySelector('.cl-full-'  + id);
        const btn = event.target;
        const expanded = f.style.display !== 'none';
        s.style.display = expanded ? 'inline' : 'none';
        f.style.display = expanded ? 'none'   : 'inline';
        btn.textContent = expanded ? 'Show more' : 'Show less';
    }
    </script>
</body>
</html>