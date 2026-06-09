<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

// Access Control: Only Admins (role_id 1) and Technicians (role_id 2) can access this page
if ($_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 2) {
    header("Location: my_workspace.php"); // Redirect employees to their workspace
    exit();
}

// جلب البيانات مع الـ JOINs الضرورية
try {
    $type_filter = $_GET['type'] ?? '';
    $status_filter = $_GET['status'] ?? '';
    $warranty_filter = $_GET['filter'] ?? '';
    
    $query = "SELECT a.*, 
                     t.name as type_name, 
                     s.name as supplier_name, 
                     u.name as assigned_user
              FROM assets a
              LEFT JOIN asset_types t ON a.asset_type_id = t.id
              LEFT JOIN suppliers s ON a.supplier_id = s.id
              LEFT JOIN users u ON a.assigned_to = u.id";
              
    $where = [];
    $params = [];
    
    if ($type_filter) { $where[] = "a.asset_type_id = ?"; $params[] = $type_filter; }
    if ($status_filter) { $where[] = "a.status = ?"; $params[] = $status_filter; }
    
    if ($warranty_filter == 'expiring') {
        $where[] = "a.warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    }
    
    if (!empty($where)) {
        $query .= " WHERE " . implode(" AND ", $where);
    }
    
    $query .= " ORDER BY a.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $assets = $stmt->fetchAll();

    // جلب الأنواع والمزودين والمستخدمين (من أجل الـ Modal)
    $types = $pdo->query("SELECT * FROM asset_types")->fetchAll();
    $suppliers = $pdo->query("SELECT * FROM suppliers")->fetchAll();
    $users = $pdo->query("SELECT * FROM users")->fetchAll();
    $departments = $pdo->query("SELECT * FROM departments")->fetchAll();
    $locations = $pdo->query("SELECT * FROM locations")->fetchAll();

} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Asset Management - IT Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        body { font-size: 0.85rem; }
        .status-pill { font-size: 0.75rem; padding: 0.3rem 0.8rem; border-radius: 50px; }
        .stock-alert { border-left: 4px solid #dc3545; background-color: #fff5f5; }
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
                    <h4 class="fw-bold mb-0">IT Assets Inventory</h4>
                    <p class="text-muted small">Track and manage company hardware and software licenses</p>
                </div>
                <?php if($_SESSION['role_id'] == 1): ?>
                    <button class="btn btn-primary rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addAssetModal">
                        <i class="fas fa-plus me-2"></i>Register New Asset
                    </button>
                <?php endif; ?>
            </div>

            <!-- Filter Bar -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <form class="card-body row g-3 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Filter by Category</label>
                        <select name="type" class="form-select border-0 bg-light">
                            <option value="">All Categories</option>
                            <?php foreach ($types as $t): ?>
                                <option value="<?php echo $t['id']; ?>" <?php echo $type_filter == $t['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Filter by Status</label>
                        <select name="status" class="form-select border-0 bg-light">
                            <option value="">All Statuses</option>
                            <?php foreach (['Available', 'Deployed', 'In Repair', 'Broken'] as $st): ?>
                                <option value="<?php echo $st; ?>" <?php echo $status_filter == $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-dark w-100">Apply Filters</button>
                        <a href="assets.php" class="btn btn-light border w-100">Clear</a>
                    </div>
                </form>
            </div>

            <div class="row g-3 mb-4 text-center">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3">
                        <span class="text-muted small">Total Value</span>
                        <h4 class="fw-bold mb-0 text-primary">
                            <?php 
                            $total_val = array_sum(array_column($assets, 'purchase_cost'));
                            echo number_format($total_val, 2); 
                            ?> DH
                        </h4>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3">
                        <span class="text-muted small">Deployed</span>
                        <h4 class="fw-bold mb-0 text-success"><?php echo count(array_filter($assets, fn($a) => $a['status'] == 'Deployed')); ?></h4>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm p-3 text-danger">
                        <span class="text-muted small">Low Stock</span>
                        <h4 class="fw-bold mb-0"><?php echo count(array_filter($assets, fn($a) => $a['quantity'] <= $a['min_stock_level'])); ?></h4>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0 text-start">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small">
                                <tr>
                                    <th class="ps-4">Asset Details</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Quantity</th>
                                    <th>Assigned To</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assets as $asset): 
                                $is_low_stock = ($asset['quantity'] <= $asset['min_stock_level']);
                            ?>
                            <tr class="<?php echo $is_low_stock ? 'stock-alert' : ''; ?>">
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?php echo htmlspecialchars($asset['name']); ?></div>
                                    <div class="small text-muted">SN: <?php echo htmlspecialchars($asset['serial_number']); ?></div>
                                </td>
                                <td><span class="badge bg-light text-primary border"><?php echo htmlspecialchars($asset['type_name']); ?></span></td>
                                <td>
                                    <?php 
                                    $status_colors = ['Available'=>'bg-success', 'Deployed'=>'bg-primary', 'In Repair'=>'bg-warning', 'Broken'=>'bg-danger'];
                                    $color = $status_colors[$asset['status']] ?? 'bg-secondary';
                                    ?>
                                    <span class="status-pill text-white <?php echo $color; ?>"><?php echo htmlspecialchars($asset['status']); ?></span>
                                </td>
                                <td>
                                    <span class="fw-bold"><?php echo $asset['quantity']; ?></span>
                                    <?php if($is_low_stock): ?> <i class="fas fa-exclamation-triangle text-danger ms-1" title="Low Stock"></i> <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small fw-semibold"><?php echo $asset['assigned_user'] ? htmlspecialchars($asset['assigned_user']) : '<span class="text-muted italic">In Stock</span>'; ?></div>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="asset_details.php?id=<?php echo $asset['id']; ?>" class="btn btn-sm btn-outline-info border-0" title="View Details"><i class="fas fa-eye"></i></a>
                                    <?php if($_SESSION['role_id'] == 1): ?>
                                        <button class="btn btn-sm btn-outline-primary border-0" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editAssetModal<?php echo $asset['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    <?php else: ?>
                                        <a href="create_ticket.php?asset_id=<?php echo $asset['id']; ?>&subject=Edit%20Request&from=assets" class="btn btn-sm btn-outline-warning border-0" title="Request Data Correction">
                                            <i class="fas fa-file-signature"></i>
                                        </a>
                                    <?php endif; ?>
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

<!-- Edit Asset Modals (Generated for each asset) -->
<?php foreach ($assets as $asset): ?>
<div class="modal fade" id="editAssetModal<?php echo $asset['id']; ?>" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <form action="../actions/process_asset.php" method="POST" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <input type="hidden" name="asset_id" value="<?php echo $asset['id']; ?>">
            <div class="modal-header border-0 bg-dark text-white py-3">
                <div class="d-flex align-items-center">
                    <div class="bg-primary p-2 rounded-3 me-3">
                        <i class="fas fa-edit fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0">Edit Asset: <?php echo htmlspecialchars($asset['name']); ?></h5>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-0">
                <div class="row g-0">
                    <div class="col-lg-6 border-end">
                        <div class="p-4">
                            <h6 class="text-primary fw-bold mb-3 small text-uppercase">1. Asset Identification</h6>
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Asset Name *</label>
                                    <input type="text" name="name" class="form-control bg-light border-0 py-2 shadow-sm" required value="<?php echo htmlspecialchars($asset['name']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Model Number</label>
                                    <input type="text" name="model_number" class="form-control bg-light border-0 py-2 shadow-sm" value="<?php echo htmlspecialchars($asset['model_number']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Serial Number</label>
                                    <input type="text" name="serial_number" class="form-control bg-light border-0 py-2 shadow-sm" value="<?php echo htmlspecialchars($asset['serial_number']); ?>">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Category / Asset Type *</label>
                                    <select name="asset_type_id" class="form-select bg-light border-0 py-2 shadow-sm" required>
                                        <?php foreach ($types as $type): ?>
                                            <option value="<?php echo $type['id']; ?>" <?php echo ($asset['asset_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($type['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="p-4">
                            <h6 class="text-primary fw-bold mb-3 small text-uppercase">2. Status & Details</h6>
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Supplier</label>
                                    <select name="supplier_id" class="form-select bg-light border-0 py-2 shadow-sm">
                                        <option value="">-- Choose a supplier --</option>
                                        <?php foreach ($suppliers as $sup): ?>
                                            <option value="<?php echo $sup['id']; ?>" <?php echo ($asset['supplier_id'] == $sup['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($sup['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Purchase Cost</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-0 py-2 shadow-sm">DH</span>
                                        <input type="number" step="0.01" name="purchase_cost" class="form-control bg-white border-0 py-2 shadow-sm" value="<?php echo $asset['purchase_cost']; ?>">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Purchase Date</label>
                                    <input type="date" name="purchase_date" class="form-control bg-light border-0 py-2 shadow-sm" value="<?php echo $asset['purchase_date']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Warranty Expiry</label>
                                    <input type="date" name="warranty_expiry" class="form-control bg-light border-0 py-2 shadow-sm" value="<?php echo $asset['warranty_expiry']; ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Quantity</label>
                                    <input type="number" name="quantity" class="form-control bg-light border-0 py-2 shadow-sm" value="<?php echo $asset['quantity']; ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Asset Status</label>
                                    <select name="status" class="form-select bg-white border-0 py-2 shadow-sm fw-bold text-primary">
                                        <?php foreach (['Available', 'Deployed', 'In Repair', 'Broken'] as $st): ?>
                                            <option value="<?php echo $st; ?>" <?php echo ($asset['status'] == $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Assign to (User)</label>
                                    <select name="assigned_to" class="form-select bg-light border-0 py-2 shadow-sm">
                                        <option value="">-- Unassigned --</option>
                                        <?php foreach ($users as $u): ?>
                                            <option value="<?php echo $u['id']; ?>" <?php echo ($asset['assigned_to'] == $u['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($u['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Location</label>
                                    <select name="location_id" class="form-select bg-light border-0 py-2 shadow-sm">
                                        <option value="">-- Default Stock --</option>
                                        <?php foreach ($locations as $loc): ?>
                                            <option value="<?php echo $loc['id']; ?>" <?php echo ($asset['location_id'] == $loc['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($loc['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer border-0 bg-white p-3">
                <button type="button" class="btn btn-light px-4 fw-bold text-muted" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="update_asset" class="btn btn-primary px-5 fw-bold shadow">
                    <i class="fas fa-save me-2"></i>Update Asset
                </button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<?php include 'add_asset_modal.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarCollapse')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('hidden');
        document.getElementById('content').classList.toggle('expanded');
    });
</script>
</body>
</html>