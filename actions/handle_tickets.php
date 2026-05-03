<?php
session_start();
require_once '../config/db.php';

// 1. عملية التعيين (Assign)
if (isset($_POST['submit_assign'])) {
    $ticket_id = $_POST['ticket_id'];
    $tech_id = $_POST['technician_id'];
    
    $stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = 'pending' WHERE id = ?");
    $stmt->execute([$tech_id, $ticket_id]);
    header("Location: ../pages/tickets.php?msg=assigned");
    exit();
}

// 2. عملية تعيين التذكرة للتقني الحالي (Assign to Me)
if (isset($_GET['action']) && $_GET['action'] == 'assign_to_me' && isset($_GET['id'])) {
    $ticket_id = $_GET['id'];
    $tech_id = $_SESSION['user_id']; // The current logged-in user is the technician

    try {
        // نتحقق أولا واش التذكرة ما معيناش لشي حد
        $check_stmt = $pdo->prepare("SELECT assigned_to FROM tickets WHERE id = ?");
        $check_stmt->execute([$ticket_id]);
        $current_assigned = $check_stmt->fetchColumn();

        if (empty($current_assigned)) { // إذا كانت غير معينة
            $stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = 'pending' WHERE id = ?");
            $stmt->execute([$tech_id, $ticket_id]);
            $back = $_SERVER['HTTP_REFERER'] ?? "../pages/view_ticket.php?id=$ticket_id";
            header("Location: " . $back . "&msg=assigned_to_you");
        } else {
            header("Location: ../pages/view_ticket.php?id=$ticket_id&error=already_assigned");
        }
    } catch (PDOException $e) {
        header("Location: ../pages/view_ticket.php?id=$ticket_id&error=assign_failed");
    }
    exit();
}

// 3. عملية حل التذكرة مع ملاحظة (Resolve with Note)
if (isset($_POST['submit_resolve_with_note'])) {
    $ticket_id = $_POST['ticket_id'];
    $resolution_note = htmlspecialchars($_POST['resolution_note']);
    $resolved_by = $_SESSION['user_id']; // The user resolving the ticket

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE tickets SET status = 'resolved', resolution_notes = ?, resolved_by = ?, resolved_at = NOW() WHERE id = ?");
        $stmt->execute([$resolution_note, $resolved_by, $ticket_id]);

        // يمكنك هنا إضافة منطق لإرسال إشعار لصاحب التذكرة بأن تذكرته قد تم حلها
        // (كما هو الحال في pages/update_ticket_status.php الذي سنقوم بإزالته)

        $pdo->commit();
        $back = $_SERVER['HTTP_REFERER'] ?? "../pages/view_ticket.php?id=$ticket_id";
        header("Location: " . $back . "&msg=resolved_with_note");
    } catch (PDOException $e) {
        $pdo->rollBack();
        header("Location: ../pages/view_ticket.php?id=$ticket_id&error=resolve_failed");
    }
    exit();
}

// 4. عملية تحديث الحالة العامة (Status update) - تستخدم لـ Cancel Resolved, Close, Reopen
if (isset($_GET['action']) && $_GET['action'] == 'update_status') {
    $ticket_id = $_GET['id'];
    $new_status = $_GET['status'];
    
    $stmt = $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $ticket_id]);
    
    $back = $_SERVER['HTTP_REFERER'] ?? '../pages/tickets.php';
    header("Location: " . $back);
    exit();
}

if (isset($_POST['add_comment'])) {
    $ticket_id = $_POST['ticket_id'];
    $message = htmlspecialchars($_POST['message']); // تنظيف الميساج
    $supplier_id = $_POST['supplier_id'];
    $manual_supplier = htmlspecialchars($_POST['manual_supplier']); // تنظيف الاسم اليدوي
    $user_id = $_SESSION['user_id'];

    $supplier_tag = "";

    if ($supplier_id === 'other' && !empty($manual_supplier)) {
        $supplier_tag = " [Supplier: " . $manual_supplier . "]";
    } elseif (!empty($supplier_id) && $supplier_id !== 'other') {
        $s_stmt = $pdo->prepare("SELECT name FROM suppliers WHERE id = ?");
        $s_stmt->execute([$supplier_id]);
        $s_data = $s_stmt->fetch();
        if ($s_data) {
            $supplier_tag = " [Supplier: " . $s_data['name'] . "]";
        }
    }

    $final_message = $supplier_tag . " " . $message;

    $stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$ticket_id, $user_id, $final_message]);

    header("Location: ../pages/view_ticket.php?id=$ticket_id&msg=updated");
    exit();
}
?>