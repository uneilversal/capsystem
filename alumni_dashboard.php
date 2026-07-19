<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'alumni') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$cols = [];
$r = $conn->query("SHOW COLUMNS FROM alumni");
if ($r) while ($c = $r->fetch_assoc()) $cols[] = $c['Field'];

$firstName = in_array('first_name', $cols) ? 'first_name' : (in_array('firstname', $cols) ? 'firstname' : "''");
$lastName  = in_array('last_name',  $cols) ? 'last_name'  : (in_array('lastname',  $cols) ? 'lastname'  : "''");
$phone     = in_array('phone_number', $cols) ? 'phone_number' : (in_array('phonenum', $cols) ? 'phonenum' : "''");
$course    = in_array('course', $cols) ? 'course' : "''";
$yearGrad  = in_array('year_graduated', $cols) ? 'year_graduated' : (in_array('batchyear', $cols) ? 'batchyear' : "''");

$stmt = $conn->prepare("SELECT *, $firstName as fname, $lastName as lname, $phone as phone, $course as course_name, $yearGrad as grad_year FROM alumni WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$alumni = $stmt->get_result()->fetch_assoc();
$stmt->close();

$full_name = trim(($alumni['fname'] ?? '') . ' ' . ($alumni['lname'] ?? '')) ?: $alumni['email'];

$applySuccess = $applyError = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_job_id'])) {
    $job_id       = intval($_POST['apply_job_id']);
    $cover_letter = trim($_POST['cover_letter'] ?? '');
    $conn->query("ALTER TABLE applications ADD COLUMN IF NOT EXISTS cover_letter TEXT NULL");
    $check = $conn->prepare("SELECT id FROM applications WHERE alumni_id = ? AND job_id = ?");
    $check->bind_param("ii", $user_id, $job_id);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $applyError = "You have already applied for this job.";
    } else {
        $ins = $conn->prepare("INSERT INTO applications (alumni_id, job_id, cover_letter, status, applied_at) VALUES (?, ?, ?, 'pending', NOW())");
        if ($ins) { $ins->bind_param("iis", $user_id, $job_id, $cover_letter); }
        else { $ins = $conn->prepare("INSERT INTO applications (alumni_id, job_id, status, applied_at) VALUES (?, ?, 'pending', NOW())"); $ins->bind_param("ii", $user_id, $job_id); }
        $applySuccess = $ins->execute() ? "Application submitted successfully!" : "Failed to apply. Please try again.";
        $ins->close();
    }
    $check->close();
}

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'jobs';

$jobs = $conn->query("SELECT jp.*, i.company_name, i.industry_type, i.company_address,
    (SELECT COUNT(*) FROM applications WHERE job_id = jp.id AND alumni_id = $user_id) as already_applied
    FROM job_posts jp JOIN industry i ON jp.industry_id = i.id
    WHERE jp.status = 'approved' AND (jp.application_deadline IS NULL OR jp.application_deadline >= CURDATE())
    ORDER BY jp.created_at DESC");

$my_apps = $conn->query("SELECT a.*, jp.job_title, jp.job_type, jp.location, jp.salary_range,
    jp.application_deadline, i.company_name
    FROM applications a JOIN job_posts jp ON a.job_id = jp.id JOIN industry i ON jp.industry_id = i.id
    WHERE a.alumni_id = $user_id ORDER BY a.applied_at DESC");

$total_jobs = $jobs ? $jobs->num_rows : 0;
$total_apps = $my_apps ? $my_apps->num_rows : 0;
$pending_apps = 0; $accepted_apps = 0;
$tmp  = $conn->query("SELECT COUNT(*) as c FROM applications WHERE alumni_id = $user_id AND status = 'pending'");
$pending_apps = $tmp ? $tmp->fetch_assoc()['c'] : 0;
$tmp2 = $conn->query("SELECT COUNT(*) as c FROM applications WHERE alumni_id = $user_id AND status IN ('accepted','hired','shortlisted')");
$accepted_apps = $tmp2 ? $tmp2->fetch_assoc()['c'] : 0;
if ($jobs) $jobs->data_seek(0);
if ($my_apps) $my_apps->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumni Dashboard - CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .btn-apply  { background: var(--primary); color: white; border: none; padding: .45rem 1.1rem; border-radius: var(--radius-sm); font-weight: 600; transition: .2s; font-size: .88rem; }
        .btn-apply:hover { background: var(--primary-light); color: white; }
        .btn-applied { background: #d1fae5; color: #065f46; border: none; padding: .45rem 1.1rem; border-radius: var(--radius-sm); font-weight: 600; cursor: default; font-size: .88rem; }
        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--text-muted); }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; display: block; }
        .resource-card { background: white; border-radius: var(--radius-md); padding: 1.5rem; box-shadow: var(--shadow-sm); }
        .resource-card h5 { color: var(--primary); font-weight: 700; border-bottom: 2px solid var(--border); padding-bottom: .6rem; margin-bottom: 1rem; }
        .resource-card ul { padding-left: 1.2rem; color: #374151; line-height: 2.1; }
    </style>
</head>
<body class="dashboard-body">

    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <img src="img/caps_logo2.webp" alt="CAPS Logo" class="sidebar-logo">
            <h3>Alumni Portal</h3>
        </div>
        <ul class="nav-links">
            <li class="<?php echo $tab === 'jobs' ? 'active' : ''; ?>">
                <a href="?tab=jobs">
                    <i class="fas fa-briefcase"></i> Job Openings
                    <?php if ($total_jobs > 0): ?><span class="pill pill-reviewed" style="margin-left:auto;font-size:.7rem;padding:.1rem .5rem;"><?php echo $total_jobs; ?></span><?php endif; ?>
                </a>
            </li>
            <li class="<?php echo $tab === 'apps' ? 'active' : ''; ?>">
                <a href="?tab=apps">
                    <i class="fas fa-file-alt"></i> My Applications
                    <?php if ($total_apps > 0): ?><span class="pill pill-reviewed" style="margin-left:auto;font-size:.7rem;padding:.1rem .5rem;"><?php echo $total_apps; ?></span><?php endif; ?>
                </a>
            </li>
            <li class="<?php echo $tab === 'resources' ? 'active' : ''; ?>">
                <a href="?tab=resources"><i class="fas fa-book-open"></i> Career Resources</a>
            </li>
            <li>
                <a href="alumni_profile.php"><i class="fas fa-user"></i> My Profile</a>
            </li>
            <li class="logout-link">
                <a href="login.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="dashboard-main">

        <header class="top-bar">
            <h2>
                <?php
                $icons  = ['jobs'=>'fa-briefcase','apps'=>'fa-file-alt','resources'=>'fa-book-open'];
                $titles = ['jobs'=>'Job Openings','apps'=>'My Applications','resources'=>'Career Resources'];
                echo '<i class="fas '.($icons[$tab] ?? 'fa-briefcase').' me-2"></i>';
                echo $titles[$tab] ?? 'Dashboard';
                ?>
            </h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($full_name); ?></strong></span>
            </div>
        </header>

        <section class="content-wrapper">

            <?php if ($applySuccess): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i><?php echo $applySuccess; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($applyError): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $applyError; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-row mb-4">
                <div class="stat-card"><div class="stat-number"><?php echo $total_jobs; ?></div><div class="stat-label">Open Jobs</div></div>
                <div class="stat-card"><div class="stat-number"><?php echo $total_apps; ?></div><div class="stat-label">My Applications</div></div>
                <div class="stat-card"><div class="stat-number orange"><?php echo $pending_apps; ?></div><div class="stat-label">Pending Review</div></div>
                <div class="stat-card"><div class="stat-number green"><?php echo $accepted_apps; ?></div><div class="stat-label">Shortlisted / Hired</div></div>
            </div>

            <!-- TAB: JOB OPENINGS -->
            <?php if ($tab === 'jobs'): ?>
                <?php if ($total_jobs > 0): ?>
                    <?php while ($job = $jobs->fetch_assoc()): ?>
                    <div class="job-card <?php echo $job['already_applied'] ? 'applied' : ''; ?>">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="job-title"><?php echo htmlspecialchars($job['job_title']); ?></span>
                                    <?php if ($job['already_applied']): ?><span class="pill pill-accepted">✅ Applied</span><?php endif; ?>
                                </div>
                                <div class="company-name mb-2">
                                    <i class="fas fa-building me-1"></i><?php echo htmlspecialchars($job['company_name']); ?>
                                    <?php if (!empty($job['industry_type'])): ?><span class="text-muted fw-normal">· <?php echo htmlspecialchars($job['industry_type']); ?></span><?php endif; ?>
                                </div>
                                <div class="mb-2">
                                    <span class="meta-chip"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($job['location']); ?></span>
                                    <span class="meta-chip"><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($job['job_type']); ?></span>
                                    <?php if (!empty($job['salary_range'])): ?><span class="meta-chip"><i class="fas fa-money-bill me-1"></i><?php echo htmlspecialchars($job['salary_range']); ?></span><?php endif; ?>
                                    <span class="meta-chip"><i class="fas fa-users me-1"></i><?php echo $job['positions_available']; ?> slot(s)</span>
                                    <span class="meta-chip"><i class="fas fa-calendar me-1"></i>Deadline: <?php echo date('M d, Y', strtotime($job['application_deadline'])); ?></span>
                                </div>
                                <p class="text-muted small mb-0"><?php echo htmlspecialchars(mb_substr($job['job_description'], 0, 200)); ?>...</p>
                            </div>
                            <div class="d-flex flex-column gap-2" style="min-width:130px;">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#jobModal<?php echo $job['id']; ?>">
                                    <i class="fas fa-eye me-1"></i> View
                                </button>
                                <?php if ($job['already_applied']): ?>
                                    <button class="btn-applied btn btn-sm"><i class="fas fa-check me-1"></i> Applied</button>
                                <?php else: ?>
                                    <button class="btn-apply btn btn-sm w-100" data-bs-toggle="modal" data-bs-target="#applyModal<?php echo $job['id']; ?>">
                                        <i class="fas fa-paper-plane me-1"></i> Apply
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Job Detail Modal -->
                    <div class="modal fade" id="jobModal<?php echo $job['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-scrollable">
                            <div class="modal-content">
                                <div class="modal-header" style="background:var(--primary);color:white;">
                                    <h5 class="modal-title"><?php echo htmlspecialchars($job['job_title']); ?></h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <h6 class="text-primary"><i class="fas fa-building me-1"></i><?php echo htmlspecialchars($job['company_name']); ?></h6>
                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        <span class="meta-chip"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($job['location']); ?></span>
                                        <span class="meta-chip"><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($job['job_type']); ?></span>
                                        <?php if (!empty($job['salary_range'])): ?><span class="meta-chip"><i class="fas fa-money-bill me-1"></i><?php echo htmlspecialchars($job['salary_range']); ?></span><?php endif; ?>
                                        <span class="meta-chip"><i class="fas fa-users me-1"></i><?php echo $job['positions_available']; ?> slot(s)</span>
                                        <span class="meta-chip"><i class="fas fa-calendar me-1"></i>Deadline: <?php echo date('M d, Y', strtotime($job['application_deadline'])); ?></span>
                                    </div>
                                    <h6 class="text-primary mt-3">Job Description</h6>
                                    <p><?php echo nl2br(htmlspecialchars($job['job_description'])); ?></p>
                                    <?php if (!empty($job['requirements'])): ?><h6 class="text-primary mt-3">Requirements</h6><p><?php echo nl2br(htmlspecialchars($job['requirements'])); ?></p><?php endif; ?>
                                    <?php if (!empty($job['responsibilities'])): ?><h6 class="text-primary mt-3">Responsibilities</h6><p><?php echo nl2br(htmlspecialchars($job['responsibilities'])); ?></p><?php endif; ?>
                                    <?php if (!empty($job['benefits'])): ?><h6 class="text-primary mt-3">Benefits</h6><p><?php echo nl2br(htmlspecialchars($job['benefits'])); ?></p><?php endif; ?>
                                </div>
                                <div class="modal-footer">
                                    <?php if ($job['already_applied']): ?>
                                        <button class="btn-applied btn">✅ Already Applied</button>
                                    <?php else: ?>
                                        <button class="btn-apply btn" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#applyModal<?php echo $job['id']; ?>">
                                            <i class="fas fa-paper-plane me-1"></i> Apply Now
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Apply Modal -->
                    <?php if (!$job['already_applied']): ?>
                    <div class="modal fade" id="applyModal<?php echo $job['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header" style="background:var(--primary);color:white;">
                                    <h5 class="modal-title"><i class="fas fa-paper-plane me-2"></i>Apply — <?php echo htmlspecialchars($job['job_title']); ?></h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST" action="alumni_dashboard.php">
                                    <input type="hidden" name="apply_job_id" value="<?php echo $job['id']; ?>">
                                    <div class="modal-body">
                                        <p class="text-muted mb-3">Applying to <strong><?php echo htmlspecialchars($job['company_name']); ?></strong> for <strong><?php echo htmlspecialchars($job['job_title']); ?></strong></p>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Cover Letter <small class="text-muted fw-normal">(optional but recommended)</small></label>
                                            <textarea name="cover_letter" class="form-control" rows="6" placeholder="Dear Hiring Manager,&#10;&#10;I am writing to express my interest..."></textarea>
                                        </div>
                                        <div class="alert alert-info py-2 small">
                                            <i class="fas fa-info-circle me-1"></i> Keep your profile up to date. <a href="alumni_profile.php">Update profile →</a>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn-primary-caps"><i class="fas fa-paper-plane me-1"></i> Submit Application</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-briefcase"></i>
                        <h5>No job openings right now</h5>
                        <p>Check back soon — new opportunities are posted regularly.</p>
                    </div>
                <?php endif; ?>

            <!-- TAB: MY APPLICATIONS -->
            <?php elseif ($tab === 'apps'): ?>
                <?php if ($total_apps > 0): ?>
                    <?php while ($app = $my_apps->fetch_assoc()): ?>
                    <div class="job-card">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                            <div>
                                <div class="job-title mb-1"><?php echo htmlspecialchars($app['job_title']); ?></div>
                                <div class="company-name mb-2"><i class="fas fa-building me-1"></i><?php echo htmlspecialchars($app['company_name']); ?></div>
                                <div class="mb-2">
                                    <span class="meta-chip"><i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($app['location']); ?></span>
                                    <span class="meta-chip"><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars($app['job_type']); ?></span>
                                    <?php if (!empty($app['salary_range'])): ?><span class="meta-chip"><i class="fas fa-money-bill me-1"></i><?php echo htmlspecialchars($app['salary_range']); ?></span><?php endif; ?>
                                </div>
                                <small class="text-muted"><i class="fas fa-clock me-1"></i>Applied: <?php echo date('M d, Y', strtotime($app['applied_at'])); ?></small>
                            </div>
                            <span class="pill pill-<?php echo htmlspecialchars($app['status']); ?>"><?php echo ucfirst(htmlspecialchars($app['status'])); ?></span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-file-alt"></i>
                        <h5>No applications yet</h5>
                        <p>Browse job openings and hit Apply to get started!</p>
                        <a href="?tab=jobs" class="btn-primary-caps mt-2">Browse Jobs</a>
                    </div>
                <?php endif; ?>

            <!-- TAB: CAREER RESOURCES -->
            <?php elseif ($tab === 'resources'): ?>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="resource-card">
                            <h5><i class="fas fa-file-alt me-2"></i>Resume Tips</h5>
                            <ul>
                                <li>Keep your resume to <strong>1–2 pages</strong> maximum</li>
                                <li>Use <strong>action verbs</strong>: developed, managed, improved, led</li>
                                <li>Tailor your resume for each job you apply to</li>
                                <li>Include <strong>measurable achievements</strong></li>
                                <li>Proofread carefully — no typos or grammatical errors</li>
                            </ul>
                            <a href="alumni_profile.php" class="btn-primary-caps mt-2"><i class="fas fa-upload me-1"></i> Upload Your Resume</a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="resource-card">
                            <h5><i class="fas fa-comments me-2"></i>Interview Tips</h5>
                            <ul>
                                <li>Research the company <strong>before</strong> the interview</li>
                                <li>Practice the <strong>STAR method</strong></li>
                                <li>Prepare questions to ask the interviewer</li>
                                <li>Dress professionally and arrive <strong>10–15 mins early</strong></li>
                                <li>Follow up with a <strong>thank-you email</strong> after</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="resource-card">
                            <h5><i class="fas fa-envelope me-2"></i>Cover Letter Guide</h5>
                            <ul>
                                <li>Address the hiring manager by name if possible</li>
                                <li>Open with a strong hook — why you want <em>this</em> role</li>
                                <li>Highlight 2–3 key achievements relevant to the job</li>
                                <li>Keep it to <strong>3–4 short paragraphs</strong></li>
                                <li>End with a clear call to action</li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="resource-card">
                            <h5><i class="fas fa-link me-2"></i>Helpful Links</h5>
                            <ul>
                                <li><a href="https://ph.jobstreet.com" target="_blank">JobStreet Philippines</a></li>
                                <li><a href="https://www.linkedin.com" target="_blank">LinkedIn — Professional network</a></li>
                                <li><a href="https://www.tesda.gov.ph" target="_blank">TESDA — Skills certifications</a></li>
                                <li><a href="https://www.dole.gov.ph" target="_blank">DOLE — Labor rights & job programs</a></li>
                                <li><a href="https://www.canva.com/resumes/templates/" target="_blank">Canva — Free resume templates</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
