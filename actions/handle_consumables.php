<?php
session_start();
require_once '../config/db.php';

// 1. إضافة سجل جديد (Add New Article)
if (isset($_POST['add_new'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $name = htmlspecialchars($_POST['name']);
    $qty = (int)$_POST['quantity'];
    $min = (int)$_POST['min_threshold'];
    $unit = htmlspecialchars($_POST['unit']);

    $stmt = $pdo->prepare("INSERT INTO consumables (name, quantity, min_threshold, unit) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $qty, $min, $unit]);

    header("Location: ../pages/consumables.php?msg=added");
    exit();
}

// 3. Modify Existing Item (Fix Mistakes)
if (isset($_POST['edit_item'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $id = (int)$_POST['consumable_id'];
    $name = htmlspecialchars($_POST['name']);
    $qty = (int)$_POST['quantity'];
    $min = (int)$_POST['min_threshold'];
    $unit = $_POST['unit'];

    $stmt = $pdo->prepare("UPDATE consumables SET name = ?, quantity = ?, min_threshold = ?, unit = ? WHERE id = ?");
    if ($stmt->execute([$name, $qty, $min, $unit, $id])) {
        header("Location: ../pages/consumables.php?msg=updated");
    } else {
        header("Location: ../pages/consumables.php?error=update_failed");
    }
    exit();
}

// 2. التحديث السريع للكمية (+ / -) مع تسجيل الـ Log
if (isset($_POST['quick_update'])) {
    $id = (int)$_POST['consumable_id'];
    $change = (int)$_POST['qty_change'];
    $type = $_POST['type']; // 'add' or 'sub'
    $ticket_id = !empty($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : null;
    $user_id = $_SESSION['user_id'] ?? 1; // 1 كـ افتراضي للتجربة

    try {
        $pdo->beginTransaction();

        // تحديد نوع العملية والقيمة النهائية للتغيير
        if ($type == 'sub') {
            $final_change = -$change;
            $action_type = 'Withdrawal';
        } else {
            $final_change = $change;
            $action_type = 'Addition';
        }

        // 1. تحديث الكمية في جدول consumables
        $update_sql = "UPDATE consumables SET quantity = quantity + ? WHERE id = ?";
        $stmt_update = $pdo->prepare($update_sql);
        $stmt_update->execute([$final_change, $id]);

        // 2. تسجيل العملية في جدول consumable_logs
        $log_sql = "INSERT INTO consumable_logs (consumable_id, user_id, ticket_id, quantity_changed, action_type) 
                    VALUES (?, ?, ?, ?, ?)";
        $stmt_log = $pdo->prepare($log_sql);
        $stmt_log->execute([$id, $user_id, $ticket_id, $final_change, $action_type]);

        $pdo->commit();
        header("Location: ../pages/consumables.php?msg=stock_updated");

    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: ../pages/consumables.php?error=failed&details=" . urlencode($e->getMessage()));
    }
    exit();
}