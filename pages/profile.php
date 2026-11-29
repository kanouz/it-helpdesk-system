<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT email, phone, is_active, created_at, profile_image FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$userData = $stmt->fetch();

$memberSince = $userData ? date('M Y', strtotime($userData['created_at'])) : "N/A";
$currentStatus = ($userData && $userData['is_active'] == 1) ? 'Active' : 'Inactive';
$statusClass = ($userData && $userData['is_active'] == 1) ? 'bg-success' : 'bg-danger';

$profilePic = !empty($userData['profile_image']) && file_exists("../assets/uploads/" . $userData['profile_image']) 
              ? "../assets/uploads/" . $userData['profile_image'] 
              : null;
?>
<?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Success! Action completed successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        Error: <?php echo htmlspecialchars($_GET['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Profile - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .profile-img-container { 
            width: 120px; height: 120px; margin: 0 auto 15px; 
            border-radius: 50%; overflow: hidden; background-color: #f8f9fa;
            border: 4px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); 
        }
        .profile-img-container img { width: 100%; height: 100%; object-fit: cover; }
        .nav-tabs .nav-link { color: #6c757d; border: none; border-bottom: 2px solid transparent; }
        .nav-tabs .nav-link.active { color: #0d6efd; border: none; border-bottom: 2px solid #0d6efd; background: none; }
    </style>
</head>
<body class="bg-light">

<div id="wrapper">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content" id="content">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-4">
            <h4 class="fw-bold mb-4">Account Settings</h4>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card border-0 shadow-sm text-center p-4 rounded-4 h-100">
                        <div class="card-body">
                            <div class="profile-img-container d-flex align-items-center justify-content-center">
                                <?php if ($profilePic): ?>
                                    <img src="<?php echo $profilePic; ?>" alt="Profile">
                                <?php else: ?>
                                    <i class="fas fa-user fa-4x text-secondary"></i>
                                <?php endif; ?>
                            </div>
                            
                            <h5 class="fw-bold mt-2"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
                            <span class="badge bg-light text-primary border border-primary px-3 py-2 mb-3">
                                <?php echo ($_SESSION['role_id'] == 1) ? 'Administrator' : 'Staff Member'; ?>
                            </span>
                            <hr class="my-4 opacity-50">
                            <div class="text-start small">
                                <p class="mb-2 text-muted"><i class="fas fa-calendar-alt me-2"></i>Member since: <strong><?php echo $memberSince; ?></strong></p>
                                <p class="mb-0 text-muted"><i class="fas fa-signal me-2"></i>Status: <span class="badge <?php echo $statusClass; ?> bg-opacity-10 <?php echo str_replace('bg-', 'text-', $statusClass); ?>"><?php echo $currentStatus; ?></span></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-8">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-header bg-white border-0 pt-3 px-4">
                            <ul class="nav nav-tabs card-header-tabs" id="profileTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active fw-bold px-4" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab">Personal Info</button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link fw-bold px-4" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab">Security</button>
                                </li>
                            </ul>
                        </div>
                        
                        <div class="card-body p-4">
                            <div class="tab-content" id="profileTabsContent">
                                
                                <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab">
                                    <form action="../actions/update_profile.php" method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <div class="row g-3">
                                            <div class="col-md-12 mb-3">
                                                <label for="profile_image" class="form-label small fw-bold text-muted">Update Profile Image</label>
                                                <input type="file" id="profile_image" name="profile_image" class="form-control bg-light border-0" accept=".jpg,.jpeg,.png">
                                                <div class="form-text">JPG or PNG only — maximum 2 MB.</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="full_name" class="form-label small fw-bold">Full Name</label>
                                                <input type="text" id="full_name" name="name" class="form-control bg-light border-0 py-2" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>" autocomplete="name">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="email_address" class="form-label small fw-bold">Email Address</label>
                                                <input type="email" id="email_address" name="email" class="form-control bg-light border-0 py-2" value="<?php echo htmlspecialchars($userData['email'] ?? ''); ?>" autocomplete="email">
                                            </div>
                                            <div class="col-md-6">
                                                <label for="phone_number" class="form-label small fw-bold">Phone Number</label>
                                                <input type="text" id="phone_number" name="phone" class="form-control bg-light border-0 py-2" value="<?php echo htmlspecialchars($userData['phone'] ?? ''); ?>" autocomplete="tel">
                                            </div>
                                            <div class="col-md-12 mt-4 text-end">
                                                <button type="submit" class="btn btn-primary px-5 shadow-sm">Save Changes</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                                
                                <div class="tab-pane fade" id="security" role="tabpanel" aria-labelledby="security-tab">
                                    <form action="../actions/update_password.php" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <div class="row g-3">
                                            <div class="col-md-12">
                                                <label for="current_password" class="form-label small fw-bold">Current Password</label>
                                                <div class="input-group">
                                                    <input type="password" id="current_password" name="current_password" class="form-control bg-light border-0 py-2" placeholder="Required to make changes" required autocomplete="current-password">
                                                    <button class="btn btn-light border-0 bg-light" type="button" onclick="togglePassword('current_password', this)">
                                                        <i class="fas fa-eye text-muted"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <hr class="my-3">
                                            <div class="col-md-6">
                                                <label for="new_password" class="form-label small fw-bold">New Password</label>
                                                <div class="input-group">
                                                    <input type="password" id="new_password" name="new_password" class="form-control bg-light border-0 py-2" placeholder="Minimum 8 characters" required autocomplete="new-password">
                                                    <button class="btn btn-light border-0 bg-light" type="button" onclick="togglePassword('new_password', this)">
                                                        <i class="fas fa-eye text-muted"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="confirm_password" class="form-label small fw-bold">Confirm New Password</label>
                                                <div class="input-group">
                                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control bg-light border-0 py-2" placeholder="Repeat new password" required autocomplete="new-password">
                                                    <button class="btn btn-light border-0 bg-light" type="button" onclick="togglePassword('confirm_password', this)">
                                                        <i class="fas fa-eye text-muted"></i>
                                                    </button>
                                                </div>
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
    // Toggle Sidebar Script
    document.getElementById('sidebarCollapse')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('hidden');
        document.getElementById('content').classList.toggle('expanded');
    });

    function togglePassword(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon = btn.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }
</script>
</body>
</html>
