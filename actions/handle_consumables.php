<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || !in_array((int) ($_SESSION['role_id'] ?? 0), [1, 2], true)) {
    http_response_code(403);
    exit('Access denied.');
}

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
    if ($stmt->execute([$name, $qty, $min, $unit])) {
        $new_id = $pdo->lastInsertId();
        logAction($pdo, $_SESSION['user_id'], 'CREATE', 'Consumable', $new_id, "Added new consumable: $name");
    }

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
        logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Consumable', $id, "Updated consumable details: $name");
        header("Location: ../pages/consumables.php?msg=updated");
    } else {
        header("Location: ../pages/consumables.php?error=update_failed");
    }
    exit();
}

// 2. التحديث السريع للكمية (+ / -) مع تسجيل الـ Log
if (isset($_POST['quick_update'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $id = (int)$_POST['consumable_id'];
    $change = (int)$_POST['qty_change'];
    $type = $_POST['type']; // 'add' or 'sub'
    $ticket_id = !empty($_POST['ticket_id']) ? (int)$_POST['ticket_id'] : null;
    $user_id = $_SESSION['user_id'] ?? 1; // 1 كـ افتراضي للتجربة

    try {
        $pdo->beginTransaction();

        // تحديد نوع العملية والقيمة النهائية للتغيير
        if (!in_array($type, ['add', 'sub'], true) || $change < 1) {
            throw new InvalidArgumentException('Invalid stock adjustment.');
        }
        if ($type == 'sub') {
            $final_change = -$change;
            $action_type = 'Withdrawal';
        } else {
            $final_change = $change;
            $action_type = 'Addition';
        }

        // 1. تحديث الكمية في جدول consumables
        $update_sql = "UPDATE consumables SET quantity = quantity + ? WHERE id = ? AND quantity + ? >= 0";
        $stmt_update = $pdo->prepare($update_sql);
        $stmt_update->execute([$final_change, $id, $final_change]);
        if ($stmt_update->rowCount() !== 1) {
            throw new RuntimeException('Insufficient stock or item not found.');
        }

        // 2. تسجيل العملية في جدول consumable_logs
        $log_sql = "INSERT INTO consumable_logs (consumable_id, user_id, ticket_id, quantity_changed, action_type) 
                    VALUES (?, ?, ?, ?, ?)";
        $stmt_log = $pdo->prepare($log_sql);
        if ($stmt_log->execute([$id, $user_id, $ticket_id, $final_change, $action_type])) {
            $consumable_name = $pdo->query("SELECT name FROM consumables WHERE id = $id")->fetchColumn();
            $log_details = "$action_type of $change units for $consumable_name" . ($ticket_id ? " (Ticket #$ticket_id)" : "");
            logAction($pdo, $user_id, $action_type, 'Consumable', $id, $log_details);
        }

        $pdo->commit();
        header("Location: ../pages/consumables.php?msg=stock_updated");

    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: ../pages/consumables.php?error=failed&details=" . urlencode($e->getMessage()));
    }
    exit();
}
