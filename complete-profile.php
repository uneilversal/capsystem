<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'industry') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Fetch current industry data
$stmt = $conn->prepare("SELECT * FROM industry WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$industry = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $company_name = trim($_POST['company_name']);
    $contact_person = trim($_POST['contact_person']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone_number']);
    $industry_type = trim($_POST['industry_type']);
    $company_address = trim($_POST['company_address']);
    $city = trim($_POST['city']);
    $country = trim($_POST['country']);
    $website = trim($_POST['website']);
    $company_size = trim($_POST['company_size']);
    $company_description = trim($_POST['company_description']);
    
    // Handle file uploads
    $upload_dir = "uploads/documents/";
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $business_permit = $industry['business_permit']; // Keep existing if not uploading new
    $moa_document = $industry['moa_document']; // Keep existing if not uploading new
    
    // Upload Business Permit
    if (isset($_FILES['business_permit']) && $_FILES['business_permit']['error'] === 0) {
        $file_name = time() . "_" . basename($_FILES['business_permit']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['business_permit']['tmp_name'], $target_file)) {
            $business_permit = $target_file;
        }
    }
    
    // Upload MOA Document
    if (isset($_FILES['moa_document']) && $_FILES['moa_document']['error'] === 0) {
        $file_name = time() . "_" . basename($_FILES['moa_document']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['moa_document']['tmp_name'], $target_file)) {
            $moa_document = $target_file;
        }
    }
    
    // Update database
    $update_sql = "UPDATE industry SET 
                   company_name = ?, 
                   contact_person = ?, 
                   email = ?, 
                   phone_number = ?, 
                   industry_type = ?, 
                   company_address = ?, 
                   city = ?, 
                   country = ?, 
                   website = ?, 
                   company_size = ?, 
                   company_description = ?, 
                   business_permit = ?, 
                   moa_document = ? 
                   WHERE id = ?";
    
    if ($update_stmt = $conn->prepare($update_sql)) {
        $update_stmt->bind_param(
            "sssssssssssssi", 
            $company_name, 
            $contact_person, 
            $email, 
            $phone, 
            $industry_type, 
            $company_address, 
            $city, 
            $country, 
            $website, 
            $company_size, 
            $company_description, 
            $business_permit, 
            $moa_document, 
            $user_id
        );
        
        if ($update_stmt->execute()) {
            $success = "Profile updated successfully!";
            // Refresh data
            $stmt = $conn->prepare("SELECT * FROM industry WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $industry = $result->fetch_assoc();
            $stmt->close();
        } else {
            $error = "Error updating profile: " . $update_stmt->error;
        }
        $update_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Profile - CAPS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="theme.css">
    <style>
        html, body { height: auto !important; overflow-y: auto !important; }
        .section-title {
            color: var(--primary); font-weight: 700; font-size: 1rem;
            margin-top: 1.75rem; margin-bottom: 1rem;
            padding-bottom: .5rem; border-bottom: 2px solid var(--border);
        }
        .required-label::after { content: " *"; color: #ef4444; }
        .file-upload-box {
            border: 2px dashed #cbd5e1; border-radius: var(--radius-sm);
            padding: 1.5rem; text-align: center; background: var(--bg-light);
            transition: .2s; cursor: pointer;
        }
        .file-upload-box:hover { border-color: var(--primary); background: #f0f4ff; }
        .file-upload-box input[type="file"] { display: none; }
        .file-label { cursor: pointer; color: var(--text-mid); }
        .file-label:hover { color: var(--primary); }
        .current-file {
            background: #dbeafe; padding: .4rem .9rem;
            border-radius: var(--radius-sm); display: inline-block;
            margin-top: .5rem; font-size: .85rem; color: #1e40af;
        }
        .form-label { font-weight: 600; color: #374151; }
    </style>
</head>
<body class="dashboard-body">

    <?php $current_page = 'profile'; $is_complete = false; include '_industry_sidebar.php'; ?>

    <main class="dashboard-main">

        <header class="top-bar">
            <h2><i class="fas fa-building me-2"></i>Company Profile</h2>
            <div class="admin-profile">
                <span>Welcome, <strong><?php echo htmlspecialchars($industry['contact_person'] ?? 'Partner'); ?></strong></span>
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

            <div class="card-panel">
                <div class="card-heading" style="border:none;padding:0;margin-bottom:1.5rem;">
                    <i class="fas fa-building me-2"></i>Company Profile Management
                    <small class="d-block text-muted fw-normal mt-1" style="font-size:.85rem;">Complete all required fields to unlock full dashboard access.</small>
                </div>

                <form method="POST" action="" enctype="multipart/form-data">

                    <h3 class="section-title"><i class="fas fa-clipboard me-2"></i>Basic Information</h3>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-label">Company Name</label>
                            <input type="text" name="company_name" class="form-control" value="<?php echo htmlspecialchars($industry['company_name']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-label">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control" value="<?php echo htmlspecialchars($industry['contact_person']); ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-label">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($industry['email']); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-label">Phone Number</label>
                            <input type="tel" name="phone_number" class="form-control" value="<?php echo htmlspecialchars($industry['phone_number']); ?>" placeholder="09XXXXXXXXX" required>
                        </div>
                    </div>

                    <h3 class="section-title"><i class="fas fa-industry me-2"></i>Industry & Company Details</h3>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-label">Industry Type</label>
                            <select name="industry_type" class="form-select" required>
                                <option value="">Select Industry</option>
                                <?php foreach (['Information Technology','Banking & Finance','Healthcare','Manufacturing','Retail & E-commerce','Education','Hospitality & Tourism','Construction & Engineering','Media & Entertainment','Telecommunications','Other'] as $type): ?>
                                    <option value="<?php echo $type; ?>" <?php echo $industry['industry_type'] == $type ? 'selected' : ''; ?>><?php echo $type; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Company Size</label>
                            <select name="company_size" class="form-select">
                                <option value="">Select Size</option>
                                <?php foreach (['1-10 employees','11-50 employees','51-200 employees','201-500 employees','500+ employees'] as $size): ?>
                                    <option value="<?php echo $size; ?>" <?php echo $industry['company_size'] == $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Company Website</label>
                        <input type="url" name="website" class="form-control" value="<?php echo htmlspecialchars($industry['website']); ?>" placeholder="https://www.example.com">
                    </div>

                    <h3 class="section-title"><i class="fas fa-map-marker-alt me-2"></i>Location Information</h3>
                    <div class="mb-3">
                        <label class="form-label required-label">Complete Address</label>
                        <textarea name="company_address" class="form-control" rows="2" placeholder="Street, Barangay, City, Province" required><?php echo htmlspecialchars($industry['company_address']); ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($industry['city']); ?>" placeholder="e.g., Manila">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Country</label>
                            <input type="text" name="country" class="form-control" value="<?php echo htmlspecialchars($industry['country']); ?>" placeholder="e.g., Philippines">
                        </div>
                    </div>

                    <h3 class="section-title"><i class="fas fa-align-left me-2"></i>Company Description</h3>
                    <div class="mb-3">
                        <label class="form-label required-label">About Your Company</label>
                        <textarea name="company_description" class="form-control" rows="5" placeholder="Describe your company, its mission, vision, and what makes it unique..." required><?php echo htmlspecialchars($industry['company_description']); ?></textarea>
                        <small class="text-muted">Minimum 100 characters recommended</small>
                    </div>

                    <h3 class="section-title"><i class="fas fa-paperclip me-2"></i>Required Documents</h3>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-label">Business Permit</label>
                            <div class="file-upload-box">
                                <label for="business_permit" class="file-label">
                                    <i class="fas fa-file-upload fa-2x mb-2 d-block text-muted"></i>
                                    Click to upload Business Permit<br>
                                    <small class="text-muted">(PDF, JPG, PNG — Max 5MB)</small>
                                </label>
                                <input type="file" id="business_permit" name="business_permit" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <?php if (!empty($industry['business_permit'])): ?>
                                <div class="current-file mt-2"><i class="fas fa-check me-1"></i>Current: <?php echo basename($industry['business_permit']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label required-label">MOA Document</label>
                            <div class="file-upload-box">
                                <label for="moa_document" class="file-label">
                                    <i class="fas fa-file-upload fa-2x mb-2 d-block text-muted"></i>
                                    Click to upload MOA<br>
                                    <small class="text-muted">(PDF, JPG, PNG — Max 5MB)</small>
                                </label>
                                <input type="file" id="moa_document" name="moa_document" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <?php if (!empty($industry['moa_document'])): ?>
                                <div class="current-file mt-2"><i class="fas fa-check me-1"></i>Current: <?php echo basename($industry['moa_document']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="alert alert-info mt-2">
                        <i class="fas fa-info-circle me-2"></i><strong>Note:</strong> Your documents will be reviewed by the admin. You'll be notified once verified.
                    </div>

                    <div class="d-flex gap-3 mt-4">
                        <button type="submit" class="btn-primary-caps">
                            <i class="fas fa-save me-2"></i>Save & Update Profile
                        </button>
                        <a href="industry_dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>

        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('input[type="file"]').forEach(input => {
            input.addEventListener('change', function() {
                const fileName = this.files[0]?.name;
                if (fileName) {
                    const label = this.previousElementSibling;
                    label.innerHTML = `<i class="fas fa-check-circle fa-2x mb-2 d-block text-success"></i>Selected: ${fileName}<br><small class="text-muted">Click to change</small>`;
                }
            });
        });
    </script>
</body>
</html>
