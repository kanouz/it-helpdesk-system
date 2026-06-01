<?php
session_start();
require_once '../config/db.php';

// Access Control: Only Admins and Technicians can register assets
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] != 1 && $_SESSION['role_id'] != 2)) {
    header("Location: ../pages/dashboard.php");
    exit();
}

if (isset($_POST['add_asset'])) {
    // Sanitize and collect inputs
    $name = htmlspecialchars(trim($_POST['name']));
    $model_number = htmlspecialchars(trim($_POST['model_number']));
    $serial_number = htmlspecialchars(trim($_POST['serial_number']));
    $asset_type_id = $_POST['asset_type_id'];
    $quantity = (int)$_POST['quantity'];
    $min_stock_level = (int)$_POST['min_stock_level'];
    $status = $_POST['status'];

    // Handle optional IDs (Convert empty strings to NULL for database compatibility)
    $location_id = !empty($_POST['location_id']) ? $_POST['location_id'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null;
    $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;

    // Handle financial and date fields
    $purchase_cost = !empty($_POST['purchase_cost']) ? (float)$_POST['purchase_cost'] : 0.00;
    $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null;
    $warranty_expiry = !empty($_POST['warranty_expiry']) ? $_POST['warranty_expiry'] : null;

    try {
        // Check for duplicate Serial Number (if provided)
        $check_stmt = $pdo->prepare("SELECT id FROM assets WHERE serial_number = ? AND serial_number != ''");
        $check_stmt->execute([$serial_number]);
        if ($check_stmt->fetch()) {
            header("Location: ../pages/assets.php?error=Serial number already exists");
            exit();
        }

        $sql = "INSERT INTO assets (
                    name, model_number, serial_number, status, quantity, 
                    min_stock_level, purchase_cost, purchase_date, warranty_expiry, 
                    asset_type_id, location_id, supplier_id, assigned_to
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $name, $model_number, $serial_number, $status, $quantity,
            $min_stock_level, $purchase_cost, $purchase_date, $warranty_expiry,
            $asset_type_id, $location_id, $supplier_id, $assigned_to
        ]);

        header("Location: ../pages/assets.php?success=Asset registered successfully");
    } catch (PDOException $e) {
        header("Location: ../pages/assets.php?error=" . urlencode($e->getMessage()));
    }
    exit();
}

// Handle Asset Update
if (isset($_POST['update_asset'])) {
    $asset_id = $_POST['asset_id'];
    $name = htmlspecialchars(trim($_POST['name']));
    $model_number = htmlspecialchars(trim($_POST['model_number']));
    $serial_number = htmlspecialchars(trim($_POST['serial_number']));
    $asset_type_id = $_POST['asset_type_id'];
    $quantity = (int)$_POST['quantity'];
    $status = $_POST['status'];
    $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : null;
    $location_id = !empty($_POST['location_id']) ? $_POST['location_id'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? $_POST['supplier_id'] : null;
    
    $purchase_cost = !empty($_POST['purchase_cost']) ? (float)$_POST['purchase_cost'] : 0.00;
    $purchase_date = !empty($_POST['purchase_date']) ? $_POST['purchase_date'] : null;
    $warranty_expiry = !empty($_POST['warranty_expiry']) ? $_POST['warranty_expiry'] : null;

    try {
        $sql = "UPDATE assets SET 
                    name = ?, 
                    model_number = ?, 
                    serial_number = ?, 
                    asset_type_id = ?, 
                    quantity = ?, 
                    status = ?, 
                    assigned_to = ?, 
                    location_id = ?,
                    supplier_id = ?,
                    purchase_cost = ?,
                    purchase_date = ?,
                    warranty_expiry = ?
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $name, $model_number, $serial_number, $asset_type_id, 
            $quantity, $status, $assigned_to, $location_id,
            $supplier_id, $purchase_cost, $purchase_date, $warranty_expiry, $asset_id
        ]);

        // Log assignment/update to asset_history
        $log_msg = "Asset updated. Status: $status. Assigned to ID: " . ($assigned_to ?: 'None');
        $log_stmt = $pdo->prepare("INSERT INTO asset_history (asset_id, user_id, action, details) VALUES (?, ?, 'Update', ?)");
        $log_stmt->execute([$asset_id, $_SESSION['user_id'], $log_msg]);

        header("Location: ../pages/assets.php?success=Asset updated successfully");
    } catch (PDOException $e) {
        header("Location: ../pages/assets.php?error=" . urlencode($e->getMessage()));
    }
    exit();
}

header("Location: ../pages/assets.php");
exit();