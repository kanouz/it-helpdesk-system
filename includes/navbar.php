<?php
// إحضار صورة البروفايل الحالية من الداتابيز
$nav_user_id = $_SESSION['user_id'];
$nav_stmt = $pdo->prepare("SELECT name, profile_image FROM users WHERE id = ?");
$nav_stmt->execute([$nav_user_id]);
$nav_user = $nav_stmt->fetch();

// تحديد المسار ديال الصورة
// ملاحظة: غنخليو الكود يحاول يجيب الصورة، ولكن غنزيدو حماية فـ HTML
$nav_profile_pic = !empty($nav_user['profile_image']) ? "../assets/uploads/" . $nav_user['profile_image'] : ""; 
?>

<nav class="navbar navbar-expand-lg bg-white border-bottom px-4 sticky-top shadow-sm">
    <div class="container-fluid">
        <button id="sidebarCollapse" class="btn btn-light border shadow-sm me-3">
            <i class="fas fa-bars"></i>
        </button>
        
        <h5 class="fw-bold mb-0 text-dark d-none d-md-block">System Overview</h5>

        <form class="d-none d-lg-flex ms-3 me-auto w-50">
          <div class="input-group">
            <span class="input-group-text bg-light border-0"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="navbarSearch" name="search" class="form-control bg-light border-0" placeholder="Search for assets, tickets...">
          </div>
        </form>

        <div class="ms-auto d-flex align-items-center">
            <div class="dropdown me-3">
                <a href="#" class="text-muted position-relative" data-bs-toggle="dropdown">
                    <i class="fas fa-bell fs-5"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">
                        3
                    </span>
                </a>
            </div>

            <div class="dropdown border-start ps-3">
                <a href="#" class="text-dark text-decoration-none dropdown-toggle fw-bold d-flex align-items-center" data-bs-toggle="dropdown">
                    <div class="text-end me-2 d-none d-sm-block">
                        <small class="d-block text-muted" style="font-size: 0.7rem;">Logged in as</small>
                        <span class="small"><?php echo htmlspecialchars($_SESSION['user_name'] ?? $nav_user['name']); ?></span>
                    </div>
                    
                    <img src="<?php echo $nav_profile_pic; ?>" 
                         class="rounded-circle border shadow-sm profile-nav-img" 
                         width="35" 
                         height="35" 
                         style="object-fit: cover;"
                         onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($nav_user['name']); ?>&background=0D6EFD&color=fff';">
                </a>
                
                <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                    <li><a class="dropdown-item py-2" href="profile.php"><i class="fas fa-id-card me-2 text-muted"></i> My Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item py-2 text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                </ul>
            </div>
        </div>
    </div>
</nav>