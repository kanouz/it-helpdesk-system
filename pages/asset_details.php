<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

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
<div class="d-flex">
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content w-100" id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="p-4">
            <div class="mb-4">
                <a href="assets.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to Inventory</a>
                <h3 class="fw-bold">Asset Specifications</h3>
            </div>
            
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
    </div>
</div>
</body>
</html>