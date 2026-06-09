<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

// التأكد من تسجيل الدخول (Admin & Technician access)
if ($_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 2) {
    header("Location: my_workspace.php");
    exit();
}

// 1. جلب البيانات من الداتابيز
try {
    $search = $_GET['search'] ?? '';
    $query = "SELECT * FROM suppliers";
    $params = [];
    if ($search) {
        $query .= " WHERE name LIKE ? OR contact_name LIKE ? OR email LIKE ?";
        $params = ["%$search%", "%$search%", "%$search%"];
    }
    $query .= " ORDER BY created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $suppliers = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Suppliers Management - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .bg-primary-soft { background-color: #e7f1ff; color: #0d6efd; }
        .bg-success-soft { background-color: #e6fcf5; color: #0ca678; }
        .bg-warning-soft { background-color: #fff9db; color: #f08c00; }
        .bg-secondary-soft { background-color: #f1f3f5; color: #495057; }
    </style>
</head>
<body class="bg-light">

<div id="wrapper">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content" id="content">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-0">Suppliers Directory</h4>
                    <p class="text-muted small mb-0">Manage your hardware and software vendors</p>
                </div>
                <button type="button" class="btn btn-primary shadow-sm rounded-3 px-4" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
                    <i class="fas fa-plus-circle me-2"></i>Add New Supplier
                </button>
            </div>

            <!-- Filter Bar -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <form class="card-body row g-3 align-items-end">
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Search Supplier</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-0 bg-light" placeholder="Company name, contact or email..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-dark w-100">Filter</button>
                        <a href="suppliers.php" class="btn btn-light border w-100">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small">
                                <tr>
                                    <th class="ps-4">Company</th>
                                    <th>Contact Name</th>
                                    <th>Email & Phone</th>
                                    <th>Address</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($suppliers)): ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted">No suppliers found.</td></tr>
                                <?php endif; ?>
                                
                                <?php foreach ($suppliers as $sup): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($sup['name']); ?></div>
                                        <div class="text-muted small" style="font-size: 0.7rem;">ID: #<?php echo $sup['id']; ?></div>
                                    </td>
                                    <td><span class="badge bg-light text-dark border fw-semibold"><?php echo htmlspecialchars($sup['contact_name']); ?></span></td>
                                    <td>
                                        <div class="small"><i class="fas fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($sup['email']); ?></div>
                                        <div class="small"><i class="fas fa-phone me-1 text-muted"></i><?php echo htmlspecialchars($sup['phone']); ?></div>
                                    </td>
                                    <td class="small text-muted"><?php echo htmlspecialchars($sup['address']); ?></td>
                                    <td class="text-end pe-4">
                                        <button type="button" class="btn btn-sm btn-outline-primary border-0 shadow-sm mx-1" 
                                                data-bs-toggle="modal" data-bs-target="#editSupplierModal<?php echo $sup['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="../actions/handle_suppliers.php?action=delete&id=<?php echo $sup['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger border-0 shadow-sm" 
                                           onclick="return confirm('Are you sure?')"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addSupplierModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="../actions/handle_suppliers.php" method="POST">
                <div class="modal-header bg-light border-0 py-3">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <h6 class="modal-title fw-bold"><i class="fas fa-truck-field me-2"></i>New Supplier Details</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Company Name *</label>
                            <input type="text" name="name" class="form-control bg-light border-0" required placeholder="e.g. Dell Morocco">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Contact Person</label>
                            <input type="text" name="contact_name" class="form-control bg-light border-0" placeholder="e.g. Ahmed Alami">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Email Address</label>
                            <input type="email" name="email" class="form-control bg-light border-0" placeholder="vendor@example.com">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Phone Number</label>
                            <input type="text" name="phone" class="form-control bg-light border-0" placeholder="+212 6xx...">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Full Address</label>
                            <textarea name="address" class="form-control bg-light border-0" rows="2" placeholder="City, Street..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_supplier" class="btn btn-sm btn-primary px-4">Create Supplier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modales pour la modification -->
<?php foreach ($suppliers as $sup): ?>
<div class="modal fade" id="editSupplierModal<?php echo $sup['id']; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="../actions/handle_suppliers.php" method="POST">
                <div class="modal-header bg-light border-0 py-3">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <h6 class="modal-title fw-bold"><i class="fas fa-edit me-2"></i>Edit Supplier: <?php echo htmlspecialchars($sup['name']); ?></h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="supplier_id" value="<?php echo $sup['id']; ?>">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Company Name *</label>
                            <input type="text" name="name" class="form-control bg-light border-0" required value="<?php echo htmlspecialchars($sup['name']); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Contact Person</label>
                            <input type="text" name="contact_name" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($sup['contact_name']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Email Address</label>
                            <input type="email" name="email" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($sup['email']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">Phone Number</label>
                            <input type="text" name="phone" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($sup['phone']); ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-muted">Full Address</label>
                            <textarea name="address" class="form-control bg-light border-0" rows="2"><?php echo htmlspecialchars($sup['address']); ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_supplier" class="btn btn-sm btn-primary px-4">Update Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>