<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

$user_id = $_SESSION['user_id'];

// Pre-fill logic from GET parameters
$pre_asset_id = isset($_GET['asset_id']) ? (int)$_GET['asset_id'] : null;
$pre_subject = isset($_GET['subject']) ? htmlspecialchars($_GET['subject']) : '';
$back_url = (isset($_GET['from']) && $_GET['from'] == 'assets') ? 'assets.php' : 'tickets.php';

// Fetch assets for the dropdown
try {
    $assets = $pdo->query("SELECT id, name, serial_number FROM assets ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    // Log error or handle gracefully
    $assets = [];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        http_response_code(403);
        exit('Invalid request. Please go back and try again.');
    }

    $title = htmlspecialchars(trim($_POST['title']));
    $category = trim($_POST['category']);
    $priority = trim($_POST['priority']);
    $description = htmlspecialchars(trim($_POST['description']));
    $asset_id = !empty($_POST['asset_id']) ? (int)$_POST['asset_id'] : null;

    $allowedCategories = ['Hardware', 'Software', 'Network', 'Access Request', 'Data Correction', 'Other'];
    $allowedPriorities = ['low', 'medium', 'high', 'urgent'];
    if ($title === '' || $description === '' || !in_array($category, $allowedCategories, true) || !in_array($priority, $allowedPriorities, true)) {
        $error = 'Invalid ticket data.';
    }
    
    // Handle File Upload
    $attachment = null;
    if (empty($error) && isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['attachment']['error'] !== UPLOAD_ERR_OK || $_FILES['attachment']['size'] > 5 * 1024 * 1024) {
            $error = 'Attachment upload failed or exceeds the 5 MB limit.';
        }

        $allowedFiles = [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
        ];
        if (empty($error)) {
            $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['attachment']['tmp_name']);
            if (!isset($allowedFiles[$mimeType])) {
                $error = 'Only PDF, JPG, and PNG attachments are allowed.';
            }
        }

        if (empty($error)) {
        $target_dir = "../assets/uploads/tickets/";
        if (!is_dir($target_dir) && !mkdir($target_dir, 0755, true)) {
            $error = 'Unable to prepare the attachment directory.';
        }
        
        $attachment = "ticket_" . bin2hex(random_bytes(16)) . "." . $allowedFiles[$mimeType];
        $target_file = $target_dir . $attachment;
        
        if (empty($error) && !move_uploaded_file($_FILES["attachment"]["tmp_name"], $target_file)) {
            $attachment = null;
            $error = 'Unable to save the attachment.';
        }
        }
    }

    if (empty($error)) try {
        $pdo->beginTransaction();

        // 1. تسجيل التذكرة في جدول tickets
        $sql = "INSERT INTO tickets (title, category, priority, description, created_by, asset_id, attachment) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $category, $priority, $description, $user_id, $asset_id, $attachment]);
        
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
        header("Location: " . $back_url . "?success=Request submitted successfully!");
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

<div id="wrapper">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content" id="content">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-4">
            <div class="mb-4">
                <a href="<?php echo $back_url; ?>" class="btn btn-sm btn-outline-secondary mb-2">
                    <i class="fas fa-arrow-left me-1"></i> Back to List
                </a>
                <h4 class="fw-bold"><?php echo !empty($pre_subject) ? $pre_subject : 'Create New Ticket'; ?></h4>
                <p class="text-muted">Describe your technical issue and we will help you shortly.</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger border-0 shadow-sm"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <form action="" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <div class="mb-3">
                                <label for="title" class="form-label fw-bold">Issue Title</label>
                                <input type="text" id="title" name="title" class="form-control" placeholder="Briefly describe the issue" value="<?php echo $pre_subject; ?>" required autocomplete="off">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="category" class="form-label fw-bold">Category</label>
                                    <select id="category" name="category" class="form-select" required>
                                        <option value="Hardware" <?php echo ($pre_subject == 'Edit Request') ? '' : 'selected'; ?>>Hardware</option>
                                        <option value="Software">Software</option>
                                        <option value="Network">Network</option>
                                        <option value="Access Request">Access Request</option>
                                        <option value="Data Correction" <?php echo ($pre_subject == 'Edit Request') ? 'selected' : ''; ?>>Data Correction</option>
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

                            <div class="mb-3">
                                <label for="asset_id" class="form-label fw-bold">Related Asset (Optional)</label>
                                <select id="asset_id" name="asset_id" class="form-select">
                                    <option value="">-- Select an Asset --</option>
                                    <?php if (!empty($assets)): ?>
                                        <?php foreach ($assets as $asset): ?>
                                            <option value="<?php echo $asset['id']; ?>" <?php echo ($pre_asset_id == $asset['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($asset['name']) . " (SN: " . htmlspecialchars($asset['serial_number']) . ")"; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label for="description" class="form-label fw-bold">Detailed Description</label>
                                <textarea id="description" name="description" class="form-control" rows="5" placeholder="Explain the problem in detail..." required autocomplete="off"></textarea>
                            </div>

                            <div class="mb-4">
                                <label for="attachment" class="form-label fw-bold">Attachment (Optional)</label>
                                <input type="file" id="attachment" name="attachment" class="form-control bg-light border-0" accept=".pdf,.jpg,.jpeg,.png">
                                <div class="form-text">PDF, JPG, or PNG only — maximum 5 MB.</div>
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
