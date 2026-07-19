<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'alumni') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = $error = "";

// Detect columns
$cols = [];
$r = $conn->query("SHOW COLUMNS FROM alumni");
if ($r) while ($c = $r->fetch_assoc()) $cols[] = $c['Field'];

$firstName  = in_array('first_name', $cols)      ? 'first_name'    : (in_array('firstname', $cols)     ? 'firstname'    : "''");
$lastName   = in_array('last_name', $cols)        ? 'last_name'     : (in_array('lastname', $cols)      ? 'lastname'     : "''");
$phone      = in_array('phone_number', $cols)     ? 'phone_number'  : (in_array('phonenum', $cols)      ? 'phonenum'     : "''");
$course     = in_array('course', $cols)           ? 'course'        : "''";
$yearGrad   = in_array('year_graduated', $cols)   ? 'year_graduated': (in_array('batchyear', $cols)     ? 'batchyear'    : "''");

// Check if extended profile columns exist, add them if not
$extCols = ['skills', 'certifications', 'resume_path', 'portfolio_link', 'linkedin_link', 'about_me'];
foreach ($extCols as $col) {
    if (!in_array($col, $cols)) {
        $conn->query("ALTER TABLE alumni ADD COLUMN `$col` TEXT NULL");
    }
}

// Fetch alumni
$stmt = $conn->prepare("SELECT *, $firstName as fname, $lastName as lname, $phone as phone_num, $course as course_name, $yearGrad as grad_year FROM alumni WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$alumni = $stmt->get_result()->fetch_assoc();
$stmt->close();

$full_name = trim(($alumni['fname'] ?? '') . ' ' . ($alumni['lname'] ?? '')) ?: $alumni['email'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $skills       = trim($_POST['skills'] ?? '');
    $certs        = trim($_POST['certifications'] ?? '');
    $portfolio    = trim($_POST['portfolio_link'] ?? '');
    $linkedin     = trim($_POST['linkedin_link'] ?? '');
    $about        = trim($_POST['about_me'] ?? '');

    // Handle resume upload
    $resume_path = $alumni['resume_path'] ?? '';
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === 0) {
        $allowed = ['pdf', 'doc', 'docx'];
        $ext = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $upload_dir = "uploads/resumes/";
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
            $filename = $user_id . '_resume_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $upload_dir . $filename)) {
                $resume_path = $upload_dir . $filename;
            }
        } else {
            $error = "Resume must be PDF, DOC, or DOCX.";
        }
    }

    if (!$error) {
        $upd = $conn->prepare("UPDATE alumni SET skills=?, certifications=?, resume_path=?, portfolio_link=?, linkedin_link=?, about_me=? WHERE id=?");
        $upd->bind_param("ssssssi", $skills, $certs, $resume_path, $portfolio, $linkedin, $about, $user_id);
        if ($upd->execute()) {
            $success = "Profile updated successfully!";
            // Refresh
            $stmt = $conn->prepare("SELECT *, $firstName as fname, $lastName as lname, $phone as phone_num, $course as course_name, $yearGrad as grad_year FROM alumni WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $alumni = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        } else {
            $error = "Failed to update profile.";
        }
        $upd->close();
    }
}

$active_tab = $_GET['tab'] ?? 'profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: var(--radius-md); padding: 2rem;
            color: white; margin-bottom: 1.5rem;
            display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap;
        }
        .avatar-circle {
            width: 90px; height: 90px; border-radius: 50%;
            background: rgba(255,255,255,.2);
            display: flex; align-items: center; justify-content: center;
            font-size: 2.2rem; font-weight: 700; flex-shrink: 0;
            border: 3px solid rgba(255,255,255,.4);
        }
        .profile-name { font-size: 1.5rem; font-weight: 700; }
        .profile-sub  { opacity: .8; font-size: .92rem; }

        .section-card {
            background: white; border-radius: var(--radius-md);
            padding: 1.5rem; box-shadow: var(--shadow-sm);
            margin-bottom: 1.5rem;
        }
        .section-card h5 {
            color: var(--primary); font-weight: 700;
            border-bottom: 2px solid var(--border);
            padding-bottom: .6rem; margin-bottom: 1.2rem;
        }
        .skill-tag {
            display: inline-block; background: #eff6ff; color: #1e40af;
            border-radius: var(--radius-pill); padding: .25rem .8rem;
            font-size: .83rem; margin: .2rem; font-weight: 500;
        }
        .cert-item {
            background: #f0fdf4; border-radius: var(--radius-sm);
            padding: .5rem .9rem; margin-bottom: .4rem;
            color: #065f46; font-size: .88rem;
        }
        .info-row {
            display: flex; gap: 1rem; padding: .5rem 0;
            border-bottom: 1px solid var(--bg-light); align-items: flex-start;
        }
        .info-row:last-child { border-bottom: none; }
        .info-label { font-weight: 600; color: var(--text-mid); min-width: 130px; font-size: .88rem; }
        .info-value { color: var(--text-dark); }
        .resume-box {
            background: var(--bg-light); border: 2px dashed #cbd5e1;
            border-radius: var(--radius-sm); padding: 1.5rem; text-align: center;
        }
        .resume-box.has-file { border-color: var(--success); background: #f0fdf4; }
        .form-label { font-weight: 600; color: #374151; }
    </style>
</head>
<body class="dashboard-body">

    <!-- Sidebar -->
    <nav class="sidebar">
        <div class="sidebar-header">
            <img src="img/caps_logo1.png" alt="CAPS Logo" class="sidebar-logo">
            <h3>Alumni Portal</h3>
        </div>
        <ul class="nav-links">
            <li><a href="alumni_dashboard.php?tab=jobs"><i class="fas fa-briefcase"></i> Job Openings</a></li>
            <li><a href="alumni_dashboard.php?tab=apps"><i class="fas fa-file-alt"></i> My Applications</a></li>
            <li><a href="alumni_dashboard.php?tab=resources"><i class="fas fa-book-open"></i> Career Resources</a></li>
            <li class="active"><a href="alumni_profile.php"><i class="fas fa-user"></i> My Profile</a></li>
            <li class="logout-link"><a href="login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="dashboard-main">

        <header class="top-bar">
            <h2><i class="fas fa-user me-2"></i>My Profile</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($full_name); ?></strong></span>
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

            <!-- Profile Header Banner -->
            <div class="profile-header">
                <div class="avatar-circle">
                    <?php echo strtoupper(substr($alumni['fname'] ?? $alumni['email'], 0, 1)); ?>
                </div>
                <div>
                    <div class="profile-name"><?php echo htmlspecialchars($full_name); ?></div>
                    <div class="profile-sub"><?php echo htmlspecialchars($alumni['course_name'] ?: 'No course set'); ?><?php echo $alumni['grad_year'] ? ' · Batch ' . $alumni['grad_year'] : ''; ?></div>
                    <div class="profile-sub mt-1"><i class="fas fa-envelope me-1"></i><?php echo htmlspecialchars($alumni['email']); ?></div>
                    <?php if (!empty($alumni['about_me'])): ?>
                        <div class="mt-2" style="opacity:.9; font-size:.9rem;"><?php echo htmlspecialchars($alumni['about_me']); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="row g-4">

                <!-- Left Column -->
                <div class="col-md-4">

                    <div class="section-card">
                        <h5><i class="fas fa-id-card me-2"></i>Basic Info</h5>
                        <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($alumni['phone_num'] ?: '—'); ?></span></div>
                        <div class="info-row"><span class="info-label">Course</span><span class="info-value"><?php echo htmlspecialchars($alumni['course_name'] ?: '—'); ?></span></div>
                        <div class="info-row"><span class="info-label">Batch Year</span><span class="info-value"><?php echo htmlspecialchars($alumni['grad_year'] ?: '—'); ?></span></div>
                        <?php if (!empty($alumni['linkedin_link'])): ?>
                            <div class="info-row"><span class="info-label">LinkedIn</span><span class="info-value"><a href="<?php echo htmlspecialchars($alumni['linkedin_link']); ?>" target="_blank">View Profile</a></span></div>
                        <?php endif; ?>
                        <?php if (!empty($alumni['portfolio_link'])): ?>
                            <div class="info-row"><span class="info-label">Portfolio</span><span class="info-value"><a href="<?php echo htmlspecialchars($alumni['portfolio_link']); ?>" target="_blank">View Portfolio</a></span></div>
                        <?php endif; ?>
                    </div>

                    <div class="section-card">
                        <h5><i class="fas fa-file-pdf me-2"></i>Resume / CV</h5>
                        <?php if (!empty($alumni['resume_path'])): ?>
                            <div class="resume-box has-file">
                                <i class="fas fa-file-check fa-2x text-success mb-2 d-block"></i>
                                <div class="fw-bold text-success mb-2">Resume uploaded</div>
                                <a href="<?php echo htmlspecialchars($alumni['resume_path']); ?>" target="_blank" class="btn btn-sm btn-success">
                                    <i class="fas fa-download me-1"></i>View / Download
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="resume-box">
                                <i class="fas fa-file-upload fa-2x text-muted mb-2 d-block"></i>
                                <div class="text-muted">No resume uploaded yet</div>
                                <small class="text-muted">Upload via the Edit Profile form</small>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- Right Column -->
                <div class="col-md-8">

                    <?php if (!empty($alumni['skills'])): ?>
                    <div class="section-card">
                        <h5><i class="fas fa-tools me-2"></i>Skills</h5>
                        <?php foreach (explode(',', $alumni['skills']) as $skill): ?>
                            <?php if (trim($skill)): ?>
                                <span class="skill-tag"><i class="fas fa-check me-1"></i><?php echo htmlspecialchars(trim($skill)); ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($alumni['certifications'])): ?>
                    <div class="section-card">
                        <h5><i class="fas fa-certificate me-2"></i>Certifications & Licenses</h5>
                        <?php foreach (explode("\n", trim($alumni['certifications'])) as $cert): ?>
                            <?php if (trim($cert)): ?>
                                <div class="cert-item"><i class="fas fa-award me-2"></i><?php echo htmlspecialchars(trim($cert)); ?></div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Edit Profile Form -->
                    <div class="section-card">
                        <h5><i class="fas fa-edit me-2"></i>Edit Profile</h5>
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="update_profile" value="1">

                            <div class="mb-3">
                                <label class="form-label">About Me</label>
                                <textarea name="about_me" class="form-control" rows="3" placeholder="Brief intro about yourself..."><?php echo htmlspecialchars($alumni['about_me'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Skills <small class="text-muted fw-normal">(comma-separated)</small></label>
                                <input type="text" name="skills" class="form-control" value="<?php echo htmlspecialchars($alumni['skills'] ?? ''); ?>" placeholder="e.g. PHP, MySQL, Microsoft Office">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Certifications / Licenses <small class="text-muted fw-normal">(one per line)</small></label>
                                <textarea name="certifications" class="form-control" rows="3" placeholder="e.g. TESDA NC II&#10;Civil Service Eligible"><?php echo htmlspecialchars($alumni['certifications'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Resume / CV <small class="text-muted fw-normal">(PDF, DOC, DOCX)</small></label>
                                <input type="file" name="resume" class="form-control" accept=".pdf,.doc,.docx">
                                <?php if (!empty($alumni['resume_path'])): ?>
                                    <small class="text-success mt-1 d-block"><i class="fas fa-check me-1"></i>Current: <?php echo basename($alumni['resume_path']); ?> — upload a new file to replace it</small>
                                <?php endif; ?>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Portfolio Link</label>
                                    <input type="url" name="portfolio_link" class="form-control" value="<?php echo htmlspecialchars($alumni['portfolio_link'] ?? ''); ?>" placeholder="https://yourportfolio.com">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">LinkedIn Profile</label>
                                    <input type="url" name="linkedin_link" class="form-control" value="<?php echo htmlspecialchars($alumni['linkedin_link'] ?? ''); ?>" placeholder="https://linkedin.com/in/yourname">
                                </div>
                            </div>

                            <button type="submit" class="btn-primary-caps">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                        </form>
                    </div>

                </div>
            </div>

        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
