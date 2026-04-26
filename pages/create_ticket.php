<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $category = $_POST['category'];
    $priority = $_POST['priority'];
    $description = $_POST['description'];

    try {
        $pdo->beginTransaction();

        // 1. تسجيل التذكرة في جدول tickets
        $sql = "INSERT INTO tickets (title, category, priority, description, created_by) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $category, $priority, $description, $user_id]);
        
        $ticket_id = $pdo->lastInsertId(); // كنجيبو ID ديال التذكرة اللي عاد تكريات

        // 2. خلق إشعار للـ Admin (نفترض أن الـ Admin عنده Role_id = 1)
        // أولا كنجيبو الـ IDs ديال كاع الـ Admins
        $admin_stmt = $pdo->query("SELECT id FROM users WHERE role_id = 1");
        $admins = $admin_stmt->fetchAll();

        foreach ($admins as $admin) {
            $msg = "New ticket created by " . $_SESSION['user_name'] . ": " . $title;
            $link = "view_ticket.php?id=" . $ticket_id;
            
            $notif_sql = "INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, 'new_ticket', ?)";
            $notif_stmt = $pdo->prepare($notif_sql);
            $notif_stmt->execute([$admin['id'], $msg, $link]);
        }

        $pdo->commit();
        header("Location: tickets.php?success=Ticket created and Admin notified!");
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Ticket - IT Helpdesk</title>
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
                <a href="tickets.php" class="btn btn-sm btn-outline-secondary mb-2">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>
                <h4 class="fw-bold">Create New Ticket</h4>
                <p class="text-muted">Describe your technical issue and we will help you shortly.</p>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <form action="" method="POST">
                            <div class="mb-3">
                                <label for="title" class="form-label fw-bold">Issue Title</label>
                                <input type="text" id="title" name="title" class="form-control" placeholder="Briefly describe the issue" required>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="category" class="form-label fw-bold">Category</label>
                                    <select id="category" name="category" class="form-select" required>
                                        <option value="Hardware">Hardware</option>
                                        <option value="Software">Software</option>
                                        <option value="Network">Network</option>
                                        <option value="Access Request">Access Request</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="priority" class="form-label fw-bold">Priority</label>
                                    <select id="priority" name="priority" class="form-select" required>
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                        <option value="urgent">Urgent</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label fw-bold">Detailed Description</label>
                                <textarea id="description" name="description" class="form-control" rows="5" placeholder="Explain the problem in detail..." required></textarea>
                            </div>

                            <div class="text-end">
                                <button type="submit" class="btn btn-primary px-5 py-2 fw-bold shadow-sm">
                                    Submit Ticket <i class="fas fa-paper-plane ms-2"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card border-0 bg-primary text-white p-4 rounded-4 shadow-sm h-100">
                        <h5><i class="fas fa-lightbulb me-2"></i> Quick Tips</h5>
                        <hr class="border-white opacity-25">
                        <ul class="small list-unstyled">
                            <li class="mb-3"><i class="fas fa-check-circle me-2"></i> Be specific about the error message.</li>
                            <li class="mb-3"><i class="fas fa-check-circle me-2"></i> Mention when the problem started.</li>
                            <li class="mb-3"><i class="fas fa-check-circle me-2"></i> Attach screenshots if possible (Coming soon).</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>