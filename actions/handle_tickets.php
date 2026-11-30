<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'], $_SESSION['role_id'])) {
    http_response_code(403);
    exit('Access denied.');
}

function canManageTicket(PDO $pdo, int $ticketId, int $userId, int $roleId): bool
{
    if ($roleId === 1) {
        return true;
    }

    $stmt = $pdo->prepare('SELECT assigned_to FROM tickets WHERE id = ?');
    $stmt->execute([$ticketId]);
    return $roleId === 2 && (int) $stmt->fetchColumn() === $userId;
}

// Handle Ticket Modification (Admin Only)
if (isset($_POST['action']) && $_POST['action'] == 'edit_ticket' && ($_SESSION['role_id'] == 1 || $_SESSION['role_id'] == 2)) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }
    $ticket_id = $_POST['ticket_id'];
    $priority = $_POST['priority'];
    $category = $_POST['category'];
    $description = htmlspecialchars(trim($_POST['description'])); // Added description
    $title = htmlspecialchars(trim($_POST['title']));

    if (!canManageTicket($pdo, (int) $ticket_id, (int) $_SESSION['user_id'], (int) $_SESSION['role_id'])) {
        http_response_code(403);
        exit('You cannot edit this ticket.');
    }
    
    $stmt = $pdo->prepare("UPDATE tickets SET priority = ?, category = ?, title = ?, description = ? WHERE id = ?");
    if ($stmt->execute([$priority, $category, $title, $description, $ticket_id])) {
        logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Ticket', $ticket_id, "Modified ticket #$ticket_id. Title: $title, Priority: $priority, Category: $category");
    }
    
    $back = $_POST['back_url'] ?? "../pages/view_ticket.php?id=$ticket_id";
    header("Location: " . $back . "&msg=ticket_updated");
    exit();
}

// Handle Closure with Review (Creator Only)
if (isset($_POST['action']) && $_POST['action'] == 'close_with_review' && $_SESSION['role_id'] == 3) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }
    $ticket_id = $_POST['ticket_id'];
    $rating = (int)$_POST['rating'];
    $notes = htmlspecialchars($_POST['closure_notes']);
    $user_id = $_SESSION['user_id'];

    // Ensure only creator can review and close their own ticket
    if ($stmt = $pdo->prepare("UPDATE tickets SET status = 'closed', rating = ?, closure_notes = ? WHERE id = ? AND created_by = ?")) {
        $stmt->execute([$rating, $notes, $ticket_id, $user_id]);
        if ($stmt->rowCount() === 1) {
            logAction($pdo, $user_id, 'UPDATE', 'Ticket', $ticket_id, "User closed ticket #$ticket_id with rating: $rating, feedback: $notes");

            $ticketInfo = $pdo->prepare('SELECT assigned_to, title FROM tickets WHERE id = ?');
            $ticketInfo->execute([$ticket_id]);
            $ticketInfoRow = $ticketInfo->fetch();

            if (!empty($ticketInfoRow['assigned_to'])) {
                $notif = $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'ticket_update', ?)");
                $notif->execute([
                    (int)$ticketInfoRow['assigned_to'],
                    "Ticket #$ticket_id was closed with a $rating/5 rating: " . (string)$ticketInfoRow['title'],
                    "view_ticket.php?id=" . $ticket_id
                ]);
            }
        }
    }

    header("Location: ../pages/view_ticket.php?id=$ticket_id&msg=ticket_closed");
    exit();
}

// 1. عملية التعيين (Assign)
if (isset($_POST['submit_assign'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }
    $ticket_id = $_POST['ticket_id'];
    $tech_id = $_POST['technician_id'];

    if ((int) $_SESSION['role_id'] !== 1) {
        http_response_code(403);
        exit('Only administrators can assign tickets.');
    }
    $techStmt = $pdo->prepare('SELECT id FROM users WHERE id = ? AND role_id = 2');
    $techStmt->execute([$tech_id]);
    if (!$techStmt->fetch()) {
        http_response_code(422);
        exit('Invalid technician.');
    }
    
    if ($stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = 'pending' WHERE id = ?")) {
        $stmt->execute([$tech_id, $ticket_id]);
        logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Ticket', $ticket_id, "Assigned ticket #$ticket_id to Technician ID: $tech_id");

        $notif = $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'ticket_update', ?)");
        $notif->execute([
            $tech_id,
            "Ticket #$ticket_id has been assigned to you: " . (string)$pdo->query("SELECT title FROM tickets WHERE id = " . (int)$ticket_id)->fetchColumn(),
            "view_ticket.php?id=" . $ticket_id
        ]);
    }
    header("Location: ../pages/tickets.php?msg=assigned");
    exit();
}

// 2. عملية تعيين التذكرة للتقني الحالي (Assign to Me)
if (isset($_GET['action']) && $_GET['action'] == 'assign_to_me' && isset($_GET['id'])) {
    $ticket_id = $_GET['id'];
    $tech_id = $_SESSION['user_id']; // The current logged-in user is the technician

    if ((int) $_SESSION['role_id'] !== 2) {
        http_response_code(403);
        exit('Only technicians can claim tickets.');
    }

    try {
        // نتحقق أولا واش التذكرة ما معيناش لشي حد
        $check_stmt = $pdo->prepare("SELECT assigned_to FROM tickets WHERE id = ?");
        $check_stmt->execute([$ticket_id]);
        $current_assigned = $check_stmt->fetchColumn();

        if (empty($current_assigned)) { // إذا كانت غير معينة
            $stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = 'pending' WHERE id = ?");
            $stmt->execute([$tech_id, $ticket_id]);
            logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Ticket', $ticket_id, "Technician assigned ticket #$ticket_id to themselves.");

            $ticket_title = $pdo->query("SELECT title FROM tickets WHERE id = " . (int)$ticket_id)->fetchColumn();
            $notif = $pdo->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'ticket_update', ?)");
            $notif->execute([
                $tech_id,
                "You claimed ticket #$ticket_id: " . (string)$ticket_title,
                "view_ticket.php?id=" . $ticket_id
            ]);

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
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $ticket_id = $_POST['ticket_id'];
    $resolution_note = htmlspecialchars($_POST['resolution_note']);
    $resolved_by = $_SESSION['user_id']; // The user resolving the ticket

    if (!canManageTicket($pdo, (int) $ticket_id, (int) $resolved_by, (int) $_SESSION['role_id'])) {
        http_response_code(403);
        exit('You cannot resolve this ticket.');
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE tickets SET status = 'awaiting_feedback', resolution_notes = ?, resolved_by = ?, resolved_at = NOW() WHERE id = ?");
        $stmt->execute([$resolution_note, $resolved_by, $ticket_id]);
        logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Ticket', $ticket_id, "Marked ticket #$ticket_id as 'awaiting_feedback'. Resolution: $resolution_note");

        // يمكنك هنا إضافة منطق لإرسال إشعار لصاحب التذكرة بأن تذكرته قد تم حلها
        // (كما هو الحال في pages/update_ticket_status.php الذي سنقوم بإزالته)

        $pdo->commit();
        header("Location: ../pages/view_ticket.php?id=$ticket_id&msg=resolved_with_note");
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Ticket resolution failed for ticket #' . $ticket_id . ': ' . $e->getMessage());
        header("Location: ../pages/view_ticket.php?id=$ticket_id&error=resolve_failed");
    }
    exit();
}

// 4. عملية تحديث الحالة العامة (Status update) - تستخدم لـ Cancel Resolved, Close, Reopen
if (isset($_GET['action']) && $_GET['action'] == 'update_status') {
    $ticket_id = $_GET['id'];
    $new_status = $_GET['status'];

    $allowedStatuses = ['open', 'pending', 'awaiting_feedback', 'closed'];
    if (!in_array($new_status, $allowedStatuses, true) || !canManageTicket($pdo, (int) $ticket_id, (int) $_SESSION['user_id'], (int) $_SESSION['role_id'])) {
        http_response_code(403);
        exit('You cannot update this ticket status.');
    }
    
    if ($stmt = $pdo->prepare("UPDATE tickets SET status = ? WHERE id = ?")) {
        $stmt->execute([$new_status, $ticket_id]);
        logAction($pdo, $_SESSION['user_id'], 'UPDATE', 'Ticket Status', $ticket_id, "Changed status of ticket #$ticket_id to: $new_status");
    }
    
    $back = $_SERVER['HTTP_REFERER'] ?? '../pages/tickets.php';
    header("Location: " . $back);
    exit();
}

if (isset($_POST['add_comment'])) {
    // CSRF Verification
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Token validation failed.");
    }

    $ticket_id = $_POST['ticket_id'];
    $message = htmlspecialchars($_POST['message']); // تنظيف الميساج
    $supplier_id = $_POST['supplier_id'];
    $manual_supplier = htmlspecialchars($_POST['manual_supplier']); // تنظيف الاسم اليدوي
    $user_id = $_SESSION['user_id'];

    $accessStmt = $pdo->prepare('SELECT created_by, assigned_to FROM tickets WHERE id = ?');
    $accessStmt->execute([$ticket_id]);
    $ticketAccess = $accessStmt->fetch();
    if (!$ticketAccess || ((int) $_SESSION['role_id'] !== 1 && (int) $ticketAccess['created_by'] !== (int) $user_id && (int) $ticketAccess['assigned_to'] !== (int) $user_id)) {
        http_response_code(403);
        exit('You cannot comment on this ticket.');
    }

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

    if ($stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, message) VALUES (?, ?, ?)")) {
        $stmt->execute([$ticket_id, $user_id, $final_message]);
        logAction($pdo, $_SESSION['user_id'], 'CREATE', 'Ticket Comment', $ticket_id, "Added comment to ticket #$ticket_id: $final_message");
    }

    header("Location: ../pages/view_ticket.php?id=$ticket_id&msg=updated");
    exit();
}
?>
