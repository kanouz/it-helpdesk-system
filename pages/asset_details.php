<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

if (!isset($_GET['id'])) {
    header("Location: assets.php");
    exit();
}

$asset_id = $_GET['id'];

try {
    $query = "SELECT a.*, 
                     t.name as type_name, 
                     s.name as supplier_name, 
                     u.name as assigned_user,
                     l.name as location_name
              FROM assets a
              LEFT JOIN asset_types t ON a.asset_type_id = t.id
              LEFT JOIN suppliers s ON a.supplier_id = s.id
              LEFT JOIN users u ON a.assigned_to = u.id
              LEFT JOIN locations l ON a.location_id = l.id
              WHERE a.id = ?";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$asset_id]);
    $asset = $stmt->fetch();

    if (!$asset) {
        die("Asset not found.");
    }

    // Fetch Repair History
    $maintenance_stmt = $pdo->prepare("SELECT * FROM maintenance_logs WHERE asset_id = ? ORDER BY maintenance_date DESC");
    $maintenance_stmt->execute([$asset_id]);
    $repairs = $maintenance_stmt->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Asset Details - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body class="bg-light">
<div id="wrapper">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content" id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="p-4">
            <div class="mb-4">
                <a href="assets.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to Inventory</a>
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="fw-bold mb-0">Asset Specifications</h3>
                    <?php if($_SESSION['role_id'] != 3): ?>
                        <button class="btn btn-primary rounded-pill btn-sm px-4" data-bs-toggle="modal" data-bs-target="#logRepairModal">
                            <i class="fas fa-tools me-2"></i>Log Repair
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <ul class="nav nav-pills mb-4" id="pills-tab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill px-4" id="pills-spec-tab" data-bs-toggle="pill" data-bs-target="#pills-spec" type="button" role="tab">Specifications</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill px-4" id="pills-repair-tab" data-bs-toggle="pill" data-bs-target="#pills-repair" type="button" role="tab">Repair History</button>
                </li>
            </ul>

            <div class="tab-content" id="pills-tabContent">
                <!-- Specifications Tab -->
                <div class="tab-pane fade show active" id="pills-spec" role="tabpanel">
                    <div class="row">
                        <div class="col-lg-8">
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center mb-4">
                                        <div class="bg-primary-light p-3 rounded-4 me-3 text-primary">
                                            <i class="fas fa-laptop fa-2x"></i>
                                        </div>
                                        <div>
                                            <h4 class="mb-0 fw-bold"><?php echo htmlspecialchars($asset['name']); ?></h4>
                                            <span class="badge bg-light text-primary border"><?php echo $asset['type_name']; ?></span>
                                            
                                            <!-- Quick Status Toggle for Techs -->
                                            <?php if($_SESSION['role_id'] == 2): ?>
                                                <form action="../actions/handle_asset_status.php" method="POST" class="d-inline-block ms-3">
                                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                    <input type="hidden" name="asset_id" value="<?php echo $asset['id']; ?>">
                                                    <div class="input-group input-group-sm">
                                                        <select name="status" class="form-select border-primary-subtle bg-light small" style="font-size: 0.7rem;">
                                                            <option value="Available" <?php echo $asset['status'] == 'Available' ? 'selected' : ''; ?>>Available</option>
                                                            <option value="Deployed" <?php echo $asset['status'] == 'Deployed' ? 'selected' : ''; ?>>Deployed</option>
                                                            <option value="In Repair" <?php echo $asset['status'] == 'In Repair' ? 'selected' : ''; ?>>In Repair</option>
                                                            <option value="Broken" <?php echo $asset['status'] == 'Broken' ? 'selected' : ''; ?>>Broken</option>
                                                        </select>
                                                        <button type="submit" class="btn btn-primary"><i class="fas fa-sync-alt"></i></button>
                                                    </div>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge bg-info ms-2"><?php echo $asset['status']; ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <small class="text-muted d-block">Model Number</small>
                                            <span class="fw-bold"><?php echo $asset['model_number'] ?: 'N/A'; ?></span>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted d-block">Serial Number</small>
                                            <span class="fw-bold text-primary"><?php echo $asset['serial_number'] ?: 'N/A'; ?></span>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted d-block">Location</small>
                                            <span><i class="fas fa-map-marker-alt me-1 text-danger"></i> <?php echo $asset['location_name'] ?: 'In Stock'; ?></span>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted d-block">Assigned To</small>
                                            <span class="fw-bold"><?php echo $asset['assigned_user'] ?: 'Available'; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-dark text-white">
                                <h6 class="fw-bold mb-3 small text-uppercase">Acquisition Info</h6>
                                <div class="mb-3">
                                    <small class="text-muted d-block">Supplier</small>
                                    <span class="fw-bold"><?php echo $asset['supplier_name'] ?: 'Unknown'; ?></span>
                                </div>
                                <div class="mb-0">
                                    <small class="text-muted d-block">Purchase Cost</small>
                                    <h5 class="fw-bold text-success mb-0"><?php echo number_format($asset['purchase_cost'], 2); ?> DH</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Repair History Tab -->
                <div class="tab-pane fade" id="pills-repair" role="tabpanel">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <table class="table table-hover small">
                            <thead class="bg-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Issue/Description</th>
                                    <th>Cost</th>
                                    <th>Performed By</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($repairs)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4">No maintenance logs recorded for this asset.</td></tr>
                                <?php else: ?>
                                    <?php foreach($repairs as $repair): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($repair['maintenance_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($repair['description']); ?></td>
                                            <td class="fw-bold text-danger"><?php echo number_format($repair['cost'], 2); ?> DH</td>
                                            <td><?php echo htmlspecialchars($repair['performed_by']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Log Repair -->
<div class="modal fade" id="logRepairModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="../actions/handle_maintenance.php" method="POST" class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <h5 class="fw-bold">Record Maintenance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="asset_id" value="<?php echo $asset_id; ?>">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Repair Date</label>
                    <input type="date" name="maintenance_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Description of Work</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="What was fixed?" required></textarea>
                </div>
                <div class="row">
                    <div class="col-6">
                        <label class="form-label small fw-bold">Cost (DH)</label>
                        <input type="number" step="0.01" name="cost" class="form-control" value="0.00">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold">Performed By</label>
                        <input type="text" name="performed_by" class="form-control" value="<?php echo htmlspecialchars($_SESSION['user_name']); ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" name="add_log" class="btn btn-primary w-100">Save Log</button>
            </div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>