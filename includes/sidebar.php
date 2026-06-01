<nav id="sidebar" class="shadow">
    <div class="p-4 text-center border-bottom border-secondary mb-3">
        <i class="fas fa-desktop fa-2x text-primary mb-2"></i>
        <h5 class="text-white mt-2 mb-0 fw-bold">IT HELPDESK</h5>
        <small class="text-muted">Asset Management</small>
    </div>

    <ul class="nav nav-pills flex-column px-3">
        <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
        <li class="nav-item">
            <?php if(isset($_SESSION['role_id']) && $_SESSION['role_id'] == 3): ?>
                <a href="my_workspace.php" class="nav-link <?php echo $current_page == 'my_workspace.php' ? 'active' : ''; ?>">
                    <i class="fas fa-th-large me-2"></i> My Workspace
                </a>
            <?php else: ?>
                <a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </a>
            <?php endif; ?>
        </li>

        <?php if(isset($_SESSION['role_id']) && $_SESSION['role_id'] != 3): ?>
        <li class="nav-item mt-3">
            <small class="text-muted px-2 text-uppercase" style="font-size: 0.7rem;">Inventory</small>
            <a href="#invSub" data-bs-toggle="collapse" class="nav-link dropdown-toggle mt-1 <?php echo in_array($current_page, ['assets.php', 'consumables.php', 'suppliers.php']) ? 'active' : ''; ?>">
                <i class="fas fa-boxes me-2"></i> Assets & Stock
            </a>
            <ul class="collapse list-unstyled ps-3 <?php echo in_array($current_page, ['assets.php', 'consumables.php', 'suppliers.php']) ? 'show' : ''; ?>" id="invSub">
                <li><a href="assets.php" class="nav-link small"><i class="fas fa-laptop me-2"></i> All Assets</a></li>
                <li><a href="consumables.php" class="nav-link small"><i class="fas fa-tint me-2"></i> Consumables</a></li>
                <li><a href="suppliers.php" class="nav-link small"><i class="fas fa-truck-moving me-2"></i> Suppliers</a></li>
            </ul>
        </li>
        <?php endif; ?>

        <li class="nav-item mt-3">
            <small class="text-muted px-2 text-uppercase" style="font-size: 0.7rem;">Support</small>
            <a href="tickets.php" class="nav-link <?php echo $current_page == 'tickets.php' ? 'active' : ''; ?>">
                <i class="fas fa-ticket-alt me-2"></i> Manage Tickets
            </a>
        </li>

        <?php if(isset($_SESSION['role_id']) && $_SESSION['role_id'] == 1): ?>
        <li class="nav-item mt-3">
            <small class="text-muted px-2 text-uppercase" style="font-size: 0.7rem;">Administration</small>
            <a href="#adminSub" data-bs-toggle="collapse" class="nav-link dropdown-toggle mt-1">
                <i class="fas fa-user-shield me-2"></i> System Setup
            </a>
            <ul class="collapse list-unstyled ps-3 <?php echo in_array($current_page, ['users.php', 'organization.php']) ? 'show' : ''; ?>" id="adminSub">
                <li><a href="users.php" class="nav-link small <?php echo $current_page == 'users.php' ? 'active' : ''; ?>"><i class="fas fa-users me-2"></i> Users List</a></li>
                <li><a href="organization.php" class="nav-link small <?php echo $current_page == 'organization.php' ? 'active' : ''; ?>"><i class="fas fa-sitemap me-2"></i> Company Setup</a></li>
            </ul>
        </li>
        <?php endif; ?>
    </ul>

    <div class="mt-auto p-4 border-top border-secondary">
        <a href="../auth/logout.php" class="btn btn-outline-danger w-100 btn-sm">
            <i class="fas fa-power-off me-2"></i> Logout
        </a>
    </div>
</nav>