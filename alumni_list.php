<?php
// alumni_list.php

require_once 'config.php';
session_start();

// Detect actual column names in alumni table
$cols = [];
$colResult = $conn->query("SHOW COLUMNS FROM alumni");
if ($colResult) while ($c = $colResult->fetch_assoc()) $cols[] = $c['Field'];

$firstName  = in_array('first_name',   $cols) ? 'first_name'   : (in_array('firstname',  $cols) ? 'firstname'  : "''");
$middleName = in_array('middle_name',  $cols) ? 'middle_name'  : (in_array('middlename', $cols) ? 'middlename' : "''");
$lastName   = in_array('last_name',    $cols) ? 'last_name'    : (in_array('lastname',   $cols) ? 'lastname'   : "''");
$phone      = in_array('phone_number', $cols) ? 'phone_number' : (in_array('phonenum',   $cols) ? 'phonenum'   : "''");
$course     = in_array('course',       $cols) ? 'course'       : "''";

$sql = "SELECT al.id, al.$firstName as first_name, al.$middleName as middle_name, al.$lastName as last_name,
        al.email, al.$phone as phone_number, al.$course as course,
        (SELECT a.status FROM applications a WHERE a.alumni_id = al.id ORDER BY
            FIELD(a.status,'hired','accepted','shortlisted','reviewed','pending','rejected') ASC, a.applied_at DESC
         LIMIT 1) as best_app_status
        FROM alumni al";
$result = $conn->query($sql);
if (!$result) $result = $conn->query("SELECT id, email, '' as first_name, '' as middle_name, '' as last_name, '' as phone_number, '' as course, NULL as best_app_status FROM alumni al");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alumni List - Admin | CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
</head>
<body class="dashboard-body">

    <nav class="sidebar">
        <div class="sidebar-header">
            <img src="img/caps_logo1.webp" alt="Logo" class="sidebar-logo">
            <h3>Admin Panel</h3>
        </div>
        <ul class="nav-links">
            <li ><a href="admin_dashboard.php"><i class="fas fa-th-large"></i> Overview</a></li>
            <li class="active"><a href="#"><i class="fas fa-user-graduate"></i> Alumni List</a></li>
            <li><a href="manage-industry.php"><i class="fas fa-building"></i> Industry Partners</a></li>
            <li><a href="manage-job-postings.php"><i class="fas fa-briefcase"></i> Job Postings</a></li>
            <li><a href="admin_applications.php"><i class="fas fa-file-alt"></i> Applicants</a></li>
            <li><a href="admin_analytics.php"><i class="fas fa-chart-line"></i> Analytics</a></li>
            <li class="logout-link"><a href="login_main.html"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>

    <main class="dashboard-main">
        <header class="top-bar">
            <h2><i class="fas fa-user-graduate me-2"></i>Alumni List</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?></strong></span>
            </div>
        </header>

        <section class="content-wrapper">

            <div class="card-panel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="card-heading" style="border:none;padding:0;margin:0;">Registered Alumni</div>
                    <button class="btn-primary-caps" data-bs-toggle="modal" data-bs-target="#addAlumniModal">
                        <i class="fas fa-plus"></i> Add Alumni
                    </button>
                </div>
                <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>First Name</th>
                            <th>Middle Name</th>
                            <th>Last Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Course</th>
                            <th>Employment Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['first_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['middle_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['phone_number']); ?></td>
                        <td><?php echo htmlspecialchars($row['course']); ?></td>
                        <td>
                            <?php
                            $appStatus = $row['best_app_status'] ?? null;
                            if ($appStatus === 'hired') {
                                echo '<span style="display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.78rem;font-weight:600;background:#d1fae5;color:#065f46;"><i class="fas fa-check-circle me-1"></i>Hired</span>';
                            } elseif ($appStatus === 'accepted') {
                                echo '<span style="display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.78rem;font-weight:600;background:#dbeafe;color:#1e40af;"><i class="fas fa-check me-1"></i>Accepted</span>';
                            } elseif ($appStatus === 'shortlisted') {
                                echo '<span style="display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.78rem;font-weight:600;background:#fef3c7;color:#92400e;"><i class="fas fa-star me-1"></i>Shortlisted</span>';
                            } elseif ($appStatus === 'reviewed') {
                                echo '<span style="display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.78rem;font-weight:600;background:#ede9fe;color:#6d28d9;"><i class="fas fa-eye me-1"></i>Reviewed</span>';
                            } elseif ($appStatus === 'pending') {
                                echo '<span style="display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.78rem;font-weight:600;background:#f1f5f9;color:#475569;"><i class="fas fa-clock me-1"></i>Applied</span>';
                            } elseif ($appStatus === 'rejected') {
                                echo '<span style="display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.78rem;font-weight:600;background:#fee2e2;color:#991b1b;"><i class="fas fa-times-circle me-1"></i>Not Hired</span>';
                            } else {
                                echo '<span style="display:inline-block;padding:.25rem .7rem;border-radius:20px;font-size:.78rem;font-weight:600;background:#f8fafc;color:#94a3b8;"><i class="fas fa-minus me-1"></i>Not Yet Applied</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <button 
                                    class="btn btn-sm btn-warning" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#editModal<?php echo $row['alumni_id']; ?>">
                               		Edit
                            </button>
                            <button 
                                    class="btn btn-sm btn-danger" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#deleteModal<?php echo $row['alumni_id']; ?>">
                                    Delete
                            </button>

                        </td>
                    </tr>
            <!-- Edit Modal -->
                    <div class="modal fade" id="editModal<?php echo $row['alumni_id']; ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                          <form action="update_alumni.php" method="POST">
                            <div class="modal-header bg-warning">
                              <h5 class="modal-title">Edit Alumni</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                              <input type="hidden" name="id" value="<?php echo $row['id']; ?>">

                              <div class="mb-3">
                                <label class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" value="<?php echo htmlspecialchars($row['first_name']); ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Middle Name</label>
                                <input type="text" class="form-control" name="middle_name" value="<?php echo htmlspecialchars($row['middle_name']); ?>" required>
                              </div>
                                
                              <div class="mb-3">
                                <label class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" value="<?php echo htmlspecialchars($row['last_name']); ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($row['email']); ?>" required>
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="text" class="form-control" name="phonenum" value="<?php echo htmlspecialchars($row['phone_number']); ?>">
                              </div>

                              <div class="mb-3">
                                <label class="form-label">Course</label>
                                <input type="text" class="form-control" name="course" value="<?php echo htmlspecialchars($row['course']); ?>" required>
                              </div>
                            </div>
                            <div class="modal-footer">
                              <button type="submit" class="btn btn-warning">Save Changes</button>
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                    <!-- Delete Modal -->
                    <div class="modal fade" id="deleteModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                      <div class="modal-dialog">
                        <div class="modal-content">
                          <form action="delete_alumni.php" method="POST">
                            <div class="modal-header bg-danger text-white">
                              <h5 class="modal-title">Confirm Delete</h5>
                              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                              <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                              <p>Are you sure you want to delete 
                                 <strong><?php echo htmlspecialchars($row['first_name'] . " " . $row['last_name']); ?></strong> 
                              </p>
                            </div>
                            <div class="modal-footer">
                              <button type="submit" class="btn btn-danger">Yes, Delete</button>
                              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    </div>

                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="9" class="text-center">No alumni records found.</td>
                </tr>
            <?php endif; ?>
                    </tbody>
                </table>
                </div><!-- /table-responsive -->
            </div><!-- /card-panel -->

                      <!-- Add Alumni Modal -->
    <div class="modal fade" id="addAlumniModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <form action="insert_alumni.php" method="POST">
            <div class="modal-header bg-success text-white">
              <h5 class="modal-title">Add Alumni</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">

              <div class="mb-3">
                <label class="form-label">Student Number</label>
                <input type="text" class="form-control" name="studentnumber" required>
              </div>

              <div class="mb-3">
                <label class="form-label">First Name</label>
                <input type="text" class="form-control" name="firstname" required>
              </div>

              <div class="mb-3">
                <label class="form-label">Last Name</label>
                <input type="text" class="form-control" name="lastname" required>
              </div>

              <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" class="form-control" name="email" required>
              </div>

              <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" class="form-control" name="phonenum">
              </div>

              <div class="mb-3">
                <label class="form-label">Batch Year</label>
                <input type="number" class="form-control" name="batchyear" required>
              </div>

              <div class="mb-3">
                <label class="form-label">Course</label>
                <input type="text" class="form-control" name="course" required>
              </div>

              <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" required>
              </div>

            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success">Add Alumni</button>
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            </div>
          </form>
        </div>
      </div>
    </div>

        </section>
    </main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>