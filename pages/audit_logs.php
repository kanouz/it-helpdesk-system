<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

// Only Admins
if ($_SESSION['role_id'] != 1) {
    header("Location: dashboard.php");
    exit();
}

try {
    $stmt = $pdo->query("SELECT al.*, u.name as user_name 
                         FROM audit_logs al 
                         JOIN users u ON al.user_id = u.id 
                         ORDER BY al.created_at DESC");
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Audit Logs - IT Helpdesk</title>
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
                <h4 class="fw-bold"><i class="fas fa-history me-2 text-primary"></i>System Audit Logs</h4>
                <p class="text-muted small">Track every administrative action and system change.</p>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4">Timestamp</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Entity</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="ps-4 text-muted"><?php echo date('M d, Y H:i', strtotime($log['created_at'])); ?></td>
                                    <td class="fw-bold"><?php echo htmlspecialchars($log['user_name']); ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            echo match($log['action_type']) {
                                                'CREATE' => 'bg-success',
                                                'UPDATE' => 'bg-info',
                                                'DELETE' => 'bg-danger',
                                                default => 'bg-secondary'
                                            }; ?> rounded-pill">
                                            <?php echo $log['action_type']; ?>
                                        </span>
                                    </td>
                                    <td><span class="text-muted fw-bold"><?php echo $log['entity_type']; ?></span> <small>(#<?php echo $log['entity_id']; ?>)</small></td>
                                    <td class="text-wrap" style="max-width: 300px;"><?php echo htmlspecialchars($log['details']); ?></td>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>