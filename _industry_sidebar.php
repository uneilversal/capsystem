<?php
// Shared Industry Sidebar — include after $industry and $current_page are set
// $current_page: 'overview' | 'profile' | 'jobs' | 'applications' | 'analytics'
$is_complete = $is_complete ?? true;
?>
<nav class="sidebar">
    <div class="sidebar-header">
        <img src="img/caps_logo1.webp" alt="CAPS Logo" class="sidebar-logo">
        <h3>Industry Portal</h3>
    </div>
    <ul class="nav-links">
        <li class="<?php echo $current_page === 'overview' ? 'active' : ''; ?>">
            <a href="industry_dashboard.php"><i class="fas fa-th-large"></i> Overview</a>
        </li>
        <li class="<?php echo $current_page === 'profile' ? 'active' : ''; ?>">
            <a href="complete-profile.php">
                <i class="fas fa-building"></i> Company Profile
                <?php if (!$is_complete): ?>
                    <span class="pill pill-pending" style="margin-left:auto;font-size:.7rem;padding:.1rem .45rem;">!</span>
                <?php endif; ?>
            </a>
        </li>
        <li class="<?php echo $current_page === 'jobs' ? 'active' : ''; ?>">
            <a href="job-postings.php"><i class="fas fa-briefcase"></i> Post Jobs</a>
        </li>
        <li class="<?php echo $current_page === 'applications' ? 'active' : ''; ?>">
            <a href="view-applications.php"><i class="fas fa-file-alt"></i> Applications</a>
        </li>
        <li class="<?php echo $current_page === 'analytics' ? 'active' : ''; ?>">
            <a href="analytics.php"><i class="fas fa-chart-line"></i> Analytics</a>
        </li>
        <li class="logout-link">
            <a href="login.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </li>
    </ul>
</nav>
