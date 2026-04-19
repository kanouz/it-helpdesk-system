<?php
session_start();
require_once '../config/db.php';

// التأكد من أن المستخدم مسجل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body class="bg-light">

<div class="d-flex">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content w-100" id="content">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-4">
            <h4 class="fw-bold mb-4">Account Settings</h4>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card border-0 shadow-sm text-center p-4 rounded-4 h-100">
                        <div class="card-body">
                            <div class="mb-3">
                                <i class="fas fa-user-circle fa-6x text-primary"></i>
                            </div>
                            <h5 class="fw-bold"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
                            <p class="text-muted small">
                                <span class="badge bg-light text-primary border border-primary px-3 py-2">
                                    <i class="fas fa-id-badge me-1"></i>
                                    <?php echo ($_SESSION['role_id'] == 1) ? 'Administrator' : 'Staff Member'; ?>
                                </span>
                            </p>
                            <hr class="my-4 opacity-50">
                            <div class="text-start small">
                                <p class="mb-1 text-muted">Member since: 2026</p>
                                <p class="mb-0 text-muted">Status: <span class="text-success">Active</span></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-white border-0 pt-3 px-4">
                            <ul class="nav nav-tabs card-header-tabs" id="profileTabs" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active fw-bold px-4" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button">
                                        <i class="fas fa-user-edit me-2"></i>Personal Info
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link fw-bold px-4" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button">
                                        <i class="fas fa-shield-alt me-2"></i>Security
                                    </button>
                                </li>
                            </ul>
                        </div>
                        
                        <div class="card-body p-4">
                            <div class="tab-content" id="profileTabsContent">
                                
                                <div class="tab-pane fade show active" id="info" role="tabpanel">
                                    <form action="../actions/update_profile.php" method="POST">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-bold">Full Name</label>
                                                <input type="text" name="name" class="form-control bg-light border-0 py-2" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-bold">Email Address</label>
                                                <input type="email" name="email" class="form-control bg-light border-0 py-2" placeholder="your-email@company.com">
                                            </div>
                                            <div class="col-md-12 mt-4 text-end">
                                                <button type="submit" class="btn btn-primary px-5 shadow-sm">Save Changes</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                                
                                <div class="tab-pane fade" id="security" role="tabpanel">
                                    <form action="../actions/update_password.php" method="POST">
                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <label class="form-label small fw-bold text-muted">New Password</label>
                                                <input type="password" name="new_password" class="form-control bg-light border-0 py-2" placeholder="Enter new password">
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label small fw-bold text-muted">Confirm Password</label>
                                                <input type="password" name="confirm_password" class="form-control bg-light border-0 py-2" placeholder="Confirm new password">
                                            </div>
                                            <div class="col-md-12 mt-4 text-end">
                                                <button type="submit" class="btn btn-danger px-5 shadow-sm">Update Password</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>

                            </div> </div> </div>
                </div>
            </div> </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.getElementById('sidebarCollapse').addEventListener('click', function() {
        const sidebar = document.getElementById('sidebar');
        const content = document.getElementById('content');
        sidebar.classList.toggle('hidden');
        content.classList.toggle('expanded');
    });
</script>

</body>
</html>