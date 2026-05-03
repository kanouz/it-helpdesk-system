<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$assets = [];
$tickets = [];
$consumables = [];
$suppliers = [];
$users_list = [];
$departments = [];
$locations = [];

if (!empty($search_query)) {
    $term = "%$search_query%";
    
    // Search Assets
    $stmt_assets = $pdo->prepare("SELECT id, name, serial_number, status FROM assets WHERE name LIKE ? OR serial_number LIKE ?");
    $stmt_assets->execute([$term, $term]);
    $assets = $stmt_assets->fetchAll();

    // Search Tickets (Only accessible by role permissions)
    if ($_SESSION['role_id'] == 1) { // Admin
        $stmt_tickets = $pdo->prepare("SELECT id, title, status, priority FROM tickets WHERE title LIKE ? OR description LIKE ?");
    } else {
        $stmt_tickets = $pdo->prepare("SELECT id, title, status, priority FROM tickets WHERE (title LIKE ? OR description LIKE ?) AND (created_by = ? OR assigned_to = ?)");
    }
    
    if ($_SESSION['role_id'] == 1) {
        $stmt_tickets->execute([$term, $term]);
    } else {
        $stmt_tickets->execute([$term, $term, $_SESSION['user_id'], $_SESSION['user_id']]);
    }
    $tickets = $stmt_tickets->fetchAll();

    // Search Consumables
    $stmt_cons = $pdo->prepare("SELECT id, name, quantity, unit FROM consumables WHERE name LIKE ?");
    $stmt_cons->execute([$term]);
    $consumables = $stmt_cons->fetchAll();

    // Search Suppliers
    $stmt_sups = $pdo->prepare("SELECT id, name, contact_name, email FROM suppliers WHERE name LIKE ? OR contact_name LIKE ? OR email LIKE ?");
    $stmt_sups->execute([$term, $term, $term]);
    $suppliers = $stmt_sups->fetchAll();

    // Admin-only searches
    if ($_SESSION['role_id'] == 1) {
        $stmt_users = $pdo->prepare("SELECT id, name, email, role_id FROM users WHERE name LIKE ? OR email LIKE ?");
        $stmt_users->execute([$term, $term]);
        $users_list = $stmt_users->fetchAll();

        $stmt_deps = $pdo->prepare("SELECT id, name FROM departments WHERE name LIKE ?");
        $stmt_deps->execute([$term]);
        $departments = $stmt_deps->fetchAll();

        $stmt_locs = $pdo->prepare("SELECT id, name FROM locations WHERE name LIKE ?");
        $stmt_locs->execute([$term]);
        $locations = $stmt_locs->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Results - IT Helpdesk</title>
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
            <div class="mb-4">
                <h4 class="fw-bold mb-1">Global Search Results</h4>
                <p class="text-muted">Showing findings for: <span class="text-primary fw-bold">"<?php echo htmlspecialchars($search_query); ?>"</span></p>
            </div>
            
            <?php if (empty($assets) && empty($tickets) && empty($consumables) && empty($suppliers) && empty($users_list) && empty($departments) && empty($locations)): ?>
                <div class="alert alert-light border shadow-sm rounded-4 p-5 text-center mt-5">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h5>No results found</h5>
                    <p class="text-muted">Try adjusting your keywords or searching for something else.</p>
                </div>
            <?php endif; ?>

            <!-- Assets Results -->
            <?php if (!empty($assets)): ?>
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold">Assets</h6></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light small">
                            <tr><th>Name</th><th>Serial Number</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assets as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['serial_number']); ?></td>
                                    <td><span class="badge bg-primary"><?php echo $a['status']; ?></span></td>
                                    <td><a href="asset_details.php?id=<?php echo $a['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tickets Results -->
            <?php if (!empty($tickets)): ?>
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold">Tickets</h6></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light small">
                            <tr><th>ID</th><th>Title</th><th>Priority</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td>#<?php echo $t['id']; ?></td>
                                    <td><?php echo htmlspecialchars($t['title']); ?></td>
                                    <td><span class="badge bg-warning"><?php echo $t['priority']; ?></span></td>
                                    <td><span class="badge bg-info"><?php echo $t['status']; ?></span></td>
                                    <td><a href="view_ticket.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Consumables Results -->
            <?php if (!empty($consumables)): ?>
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold">Consumables</h6></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light small">
                            <tr><th>Name</th><th>Stock</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($consumables as $c): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($c['name']); ?></td>
                                    <td><?php echo $c['quantity'] . ' ' . htmlspecialchars($c['unit']); ?></td>
                                    <td><a href="consumables.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-boxes"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Suppliers Results -->
            <?php if (!empty($suppliers)): ?>
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold">Suppliers</h6></div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0">
                        <thead class="table-light small">
                            <tr><th>Company</th><th>Contact</th><th>Email</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suppliers as $s): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($s['name']); ?></td>
                                    <td><?php echo htmlspecialchars($s['contact_name']); ?></td>
                                    <td><?php echo htmlspecialchars($s['email']); ?></td>
                                    <td><a href="suppliers.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-truck-moving"></i></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Admin Sections -->
            <?php if ($_SESSION['role_id'] == 1): ?>
                <?php if (!empty($users_list)): ?>
                <div class="card border-0 shadow-sm rounded-4 mt-4">
                    <div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold">Users</h6></div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light small">
                                <tr><th>Name</th><th>Email</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users_list as $u): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($u['name']); ?></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td><a href="users.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-user-edit"></i></a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <div class="row">
                    <?php if (!empty($departments)): ?>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 mt-4">
                            <div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold">Departments</h6></div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($departments as $d): ?>
                                    <a href="organization.php" class="list-group-item list-group-item-action py-3 small d-flex justify-content-between">
                                        <?php echo htmlspecialchars($d['name']); ?>
                                        <i class="fas fa-chevron-right text-muted"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($locations)): ?>
                    <div class="col-md-6">
                        <div class="card border-0 shadow-sm rounded-4 mt-4">
                            <div class="card-header bg-white py-3 border-bottom"><h6 class="mb-0 fw-bold">Locations</h6></div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($locations as $l): ?>
                                    <a href="organization.php" class="list-group-item list-group-item-action py-3 small d-flex justify-content-between">
                                        <?php echo htmlspecialchars($l['name']); ?>
                                        <i class="fas fa-chevron-right text-muted"></i>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarCollapse')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('hidden');
        document.getElementById('content').classList.toggle('expanded');
    });
</script>
</body>
</html>