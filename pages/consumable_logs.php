<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: consumables.php");
    exit();
}

$consumable_id = $_GET['id'];

try {
    // Fetch consumable info
    $stmt = $pdo->prepare("SELECT name FROM consumables WHERE id = ?");
    $stmt->execute([$consumable_id]);
    $consumable = $stmt->fetch();

    if (!$consumable) {
        die("Item not found.");
    }

    // Fetch logs with user info
    $query = "SELECT l.*, u.name as user_name 
              FROM consumable_logs l 
              JOIN users u ON l.user_id = u.id 
              WHERE l.consumable_id = ? 
              ORDER BY l.log_date DESC";
    
    $stmt_logs = $pdo->prepare($query);
    $stmt_logs->execute([$consumable_id]);
    $logs = $stmt_logs->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Consumable History - IT Helpdesk</title>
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
                <a href="consumables.php" class="btn btn-sm btn-outline-secondary mb-3"><i class="fas fa-arrow-left"></i> Back to Inventory</a>
                <h3 class="fw-bold">History: <?php echo htmlspecialchars($consumable['name']); ?></h3>
                <p class="text-muted small">Tracking all stock additions and withdrawals</p>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4 py-3">Date</th>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Quantity Change</th>
                                    <th>Related Ticket</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($logs)): ?>
                                    <tr><td colspan="5" class="text-center py-5 text-muted">No history found for this item.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td class="ps-4 small"><?php echo date('M d, Y - H:i', strtotime($log['log_date'])); ?></td>
                                        <td class="fw-bold"><?php echo htmlspecialchars($log['user_name']); ?></td>
                                        <td>
                                            <?php if ($log['action_type'] == 'Addition'): ?>
                                                <span class="badge bg-success-light text-success px-3 rounded-pill">Addition</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-light text-danger px-3 rounded-pill">Withdrawal</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold"><?php echo ($log['quantity_changed'] > 0 ? '+' : '') . $log['quantity_changed']; ?></td>
                                        <td>
                                            <?php if ($log['ticket_id']): ?>
                                                <a href="view_ticket.php?id=<?php echo $log['ticket_id']; ?>" class="badge bg-light text-primary border text-decoration-none">
                                                    #<?php echo $log['ticket_id']; ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">---</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarCollapse')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('hidden');
        document.getElementById('content').classList.toggle('expanded');
    });
</script>
</body>
</html>