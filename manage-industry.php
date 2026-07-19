<?php
session_start();
require_once 'config.php';

// Check if admin is logged in (adjust based on your admin auth)
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

$success = "";
$error = "";

// Handle verification actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $industry_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'verify') {
        $stmt = $conn->prepare("UPDATE industry SET verification_status = 'verified' WHERE id = ?");
        $stmt->bind_param("i", $industry_id);
        if ($stmt->execute()) {
            $success = "Employer verified successfully!";
        }
        $stmt->close();
    } elseif ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE industry SET verification_status = 'rejected' WHERE id = ?");
        $stmt->bind_param("i", $industry_id);
        if ($stmt->execute()) {
            $success = "Employer rejected.";
        }
        $stmt->close();
    } elseif ($action === 'suspend') {
        $stmt = $conn->prepare("UPDATE industry SET status = 'suspended' WHERE id = ?");
        $stmt->bind_param("i", $industry_id);
        if ($stmt->execute()) {
            $success = "Employer account suspended.";
        }
        $stmt->close();
    } elseif ($action === 'activate') {
        $stmt = $conn->prepare("UPDATE industry SET status = 'active' WHERE id = ?");
        $stmt->bind_param("i", $industry_id);
        if ($stmt->execute()) {
            $success = "Employer account activated.";
        }
        $stmt->close();
    }
}

// Fetch all industry partners
$sql = "SELECT * FROM industry ORDER BY created_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Industry Partners - Admin | CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        .document-link { color: #2563eb; text-decoration: none; }
        .document-link:hover { text-decoration: underline; }

        /* Let dropdown menus escape the scrollable table wrapper */
        .table-responsive.dropdown-open {
            overflow: visible;
        }
        .actions-dropdown .dropdown-toggle {
            min-width: 96px;
        }
        .actions-dropdown .dropdown-menu {
            min-width: 9rem;
        }
        .actions-dropdown .dropdown-item.text-success { color: #10b981 !important; }
        .actions-dropdown .dropdown-item.text-danger  { color: #ef4444 !important; }
        .actions-dropdown .dropdown-item.text-warning { color: #b45309 !important; }
        .actions-dropdown .dropdown-item:active { background-color: #f1f5f9; }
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
            <li class="active"><a href="manage-industry.php"><i class="fas fa-building"></i> Industry Partners</a></li>
            <li><a href="manage-job-postings.php"><i class="fas fa-briefcase"></i> Job Postings</a></li>
            <li><a href="admin_analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
            <li class="logout-link"><a href="admin_login.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>
    
    <main class="dashboard-main">
        <header class="top-bar">
            <h2><i class="fas fa-building me-2"></i>Manage Industry Partners</h2>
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
            
            <div class="card-panel">
                <div class="card-heading">All Industry Partners</div>
                <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Company Name</th>
                                    <th>Contact Person</th>
                                    <th>Industry</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Documents</th>
                                    <th>Verification</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($row['company_name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['contact_person']); ?></td>
                                            <td><?php echo htmlspecialchars($row['industry_type'] ?: 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                                            <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                                            <td>
                                                <?php if (!empty($row['business_permit'])): ?>
                                                    <a href="<?php echo htmlspecialchars($row['business_permit']); ?>" 
                                                       target="_blank" class="document-link">📄 Permit</a><br>
                                                <?php endif; ?>
                                                <?php if (!empty($row['moa_document'])): ?>
                                                    <a href="<?php echo htmlspecialchars($row['moa_document']); ?>" 
                                                       target="_blank" class="document-link">📄 MOA</a>
                                                <?php endif; ?>
                                                <?php if (empty($row['business_permit']) && empty($row['moa_document'])): ?>
                                                    <span class="text-muted">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="pill pill-<?php echo $row['verification_status']; ?>">
                                                    <?php echo ucfirst($row['verification_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="pill pill-<?php echo $row['status'] === 'active' ? 'approved' : 'rejected'; ?>">
                                                    <?php echo ucfirst($row['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="dropdown actions-dropdown">
                                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                                            type="button"
                                                            data-bs-toggle="dropdown"
                                                            aria-expanded="false">
                                                        Actions
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li>
                                                            <a class="dropdown-item"
                                                               href="#"
                                                               data-bs-toggle="modal"
                                                               data-bs-target="#viewModal<?php echo $row['id']; ?>">
                                                                <i class="fas fa-eye me-2"></i>View
                                                            </a>
                                                        </li>

                                                        <?php if ($row['verification_status'] === 'pending'): ?>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <a class="dropdown-item text-success"
                                                                   href="?action=verify&id=<?php echo $row['id']; ?>"
                                                                   onclick="return confirm('Verify this employer?')">
                                                                    <i class="fas fa-check me-2"></i>Verify
                                                                </a>
                                                            </li>
                                                            <li>
                                                                <a class="dropdown-item text-danger"
                                                                   href="?action=reject&id=<?php echo $row['id']; ?>"
                                                                   onclick="return confirm('Reject this employer?')">
                                                                    <i class="fas fa-times me-2"></i>Reject
                                                                </a>
                                                            </li>
                                                        <?php endif; ?>

                                                        <li><hr class="dropdown-divider"></li>
                                                        <?php if ($row['status'] === 'active'): ?>
                                                            <li>
                                                                <a class="dropdown-item text-warning"
                                                                   href="?action=suspend&id=<?php echo $row['id']; ?>"
                                                                   onclick="return confirm('Suspend this account?')">
                                                                    <i class="fas fa-ban me-2"></i>Suspend
                                                                </a>
                                                            </li>
                                                        <?php else: ?>
                                                            <li>
                                                                <a class="dropdown-item text-success"
                                                                   href="?action=activate&id=<?php echo $row['id']; ?>"
                                                                   onclick="return confirm('Activate this account?')">
                                                                    <i class="fas fa-check-circle me-2"></i>Activate
                                                                </a>
                                                            </li>
                                                        <?php endif; ?>
                                                    </ul>
                                                </div>
                                            </td>
                                        </tr>
                                        
                                        <!-- View Details Modal -->
                                        <div class="modal fade" id="viewModal<?php echo $row['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title">Company Details: <?php echo htmlspecialchars($row['company_name']); ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row">
                                                            <div class="col-md-6">
                                                                <p><strong>Contact Person:</strong><br><?php echo htmlspecialchars($row['contact_person']); ?></p>
                                                                <p><strong>Email:</strong><br><?php echo htmlspecialchars($row['email']); ?></p>
                                                                <p><strong>Phone:</strong><br><?php echo htmlspecialchars($row['phone_number']); ?></p>
                                                                <p><strong>Industry:</strong><br><?php echo htmlspecialchars($row['industry_type'] ?: 'N/A'); ?></p>
                                                                <p><strong>Company Size:</strong><br><?php echo htmlspecialchars($row['company_size'] ?: 'N/A'); ?></p>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <p><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($row['company_address'] ?: 'N/A')); ?></p>
                                                                <p><strong>City:</strong> <?php echo htmlspecialchars($row['city'] ?: 'N/A'); ?></p>
                                                                <p><strong>Country:</strong> <?php echo htmlspecialchars($row['country'] ?: 'N/A'); ?></p>
                                                                <p><strong>Website:</strong><br>
                                                                    <?php if (!empty($row['website'])): ?>
                                                                        <a href="<?php echo htmlspecialchars($row['website']); ?>" target="_blank">
                                                                            <?php echo htmlspecialchars($row['website']); ?>
                                                                        </a>
                                                                    <?php else: ?>
                                                                        N/A
                                                                    <?php endif; ?>
                                                                </p>
                                                            </div>
                                                        </div>
                                                        <hr>
                                                        <p><strong>Company Description:</strong></p>
                                                        <p><?php echo nl2br(htmlspecialchars($row['company_description'] ?: 'No description provided')); ?></p>
                                                        <hr>
                                                        <p><strong>Documents:</strong></p>
                                                        <ul>
                                                            <?php if (!empty($row['business_permit'])): ?>
                                                                <li>
                                                                    <a href="<?php echo htmlspecialchars($row['business_permit']); ?>" 
                                                                       target="_blank" class="btn btn-sm btn-outline-primary">
                                                                        📄 View Business Permit
                                                                    </a>
                                                                </li>
                                                            <?php endif; ?>
                                                            <?php if (!empty($row['moa_document'])): ?>
                                                                <li>
                                                                    <a href="<?php echo htmlspecialchars($row['moa_document']); ?>" 
                                                                       target="_blank" class="btn btn-sm btn-outline-primary">
                                                                        📄 View MOA Document
                                                                    </a>
                                                                </li>
                                                            <?php endif; ?>
                                                        </ul>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center text-muted">No industry partners registered yet</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div><!-- /table-responsive -->
            </div><!-- /card-panel -->
        </section>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Prevent the scrollable table wrapper from clipping open dropdown menus
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.actions-dropdown').forEach(function (dd) {
            dd.addEventListener('show.bs.dropdown', function () {
                this.closest('.table-responsive')?.classList.add('dropdown-open');
            });
            dd.addEventListener('hide.bs.dropdown', function () {
                this.closest('.table-responsive')?.classList.remove('dropdown-open');
            });
        });
    });
    </script>
</body>
</html>