<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] == 3) {
    header("Location: dashboard.php");
    exit();
}

try {
    // Get Low Stock Assets
    $low_assets = $pdo->query("SELECT a.name, a.quantity, a.min_stock_level, t.name as type_name 
                               FROM assets a 
                               JOIN asset_types t ON a.asset_type_id = t.id 
                               WHERE a.quantity <= a.min_stock_level")->fetchAll();

    // Get Low Stock Consumables
    $low_cons = $pdo->query("SELECT name, quantity, min_threshold, unit 
                             FROM consumables 
                             WHERE quantity <= min_threshold")->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Alerts - IT Helpdesk</title>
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
                <a href="dashboard.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
                <h4 class="fw-bold">Inventory Alerts Center</h4>
                <p class="text-muted small">Items requiring immediate restock or attention.</p>
            </div>

            <div class="row">
                <!-- Low Stock Assets -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold text-danger">Hardware Assets (Low)</h6></div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0 small">
                                <thead class="table-light"><tr><th>Item</th><th>Stock</th><th>Min</th></tr></thead>
                                <tbody>
                                    <?php foreach($low_assets as $a): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($a['name']); ?></strong><br><small class="text-muted"><?php echo $a['type_name']; ?></small></td>
                                        <td class="text-danger fw-bold"><?php echo $a['quantity']; ?></td>
                                        <td><?php echo $a['min_stock_level']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Low Stock Consumables -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-white py-3"><h6 class="mb-0 fw-bold text-danger">Consumables (Low)</h6></div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0 small">
                                <thead class="table-light"><tr><th>Item</th><th>Stock</th><th>Min</th></tr></thead>
                                <tbody>
                                    <?php foreach($low_cons as $c): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($c['name']); ?></strong><br><small class="text-muted"><?php echo $c['unit']; ?></small></td>
                                        <td class="text-danger fw-bold"><?php echo $c['quantity']; ?></td>
                                        <td><?php echo $c['min_threshold']; ?></td>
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
</div>
</body>
</html>