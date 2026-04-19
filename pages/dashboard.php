<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$role_id = $_SESSION['role_id'];

try {
    if ($role_id == 1) { // ADMIN
        $open_tickets = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'")->fetchColumn();
        $urgent_tickets = $pdo->query("SELECT COUNT(*) FROM tickets WHERE priority = 'urgent'")->fetchColumn();
        $low_stock = $pdo->query("SELECT COUNT(*) FROM assets WHERE quantity <= min_stock_level")->fetchColumn();
        $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $recent_tickets = $pdo->query("SELECT * FROM tickets ORDER BY created_at DESC LIMIT 5")->fetchAll();
    } elseif ($role_id == 2) { // TECHNICIAN
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status != 'closed'");
        $stmt->execute([$user_id]);
        $open_tickets = $stmt->fetchColumn();

        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND priority = 'urgent'");
        $stmt2->execute([$user_id]);
        $urgent_tickets = $stmt2->fetchColumn();

        $stmt3 = $pdo->prepare("SELECT * FROM tickets WHERE assigned_to = ? ORDER BY created_at DESC LIMIT 5");
        $stmt3->execute([$user_id]);
        $recent_tickets = $stmt3->fetchAll();
    } else { // EMPLOYEE
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ?");
        $stmt->execute([$user_id]);
        $open_tickets = $stmt->fetchColumn();

        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ? AND status = 'resolved'");
        $stmt2->execute([$user_id]);
        $urgent_tickets = $stmt2->fetchColumn();

        $stmt3 = $pdo->prepare("SELECT * FROM tickets WHERE created_by = ? ORDER BY created_at DESC LIMIT 5");
        $stmt3->execute([$user_id]);
        $recent_tickets = $stmt3->fetchAll();
    }
} catch (PDOException $e) {
    $open_tickets = $urgent_tickets = $low_stock = $total_users = 0;
    $recent_tickets = [];
}

// Query to get Assets with Supplier Names
$sql = "SELECT assets.*, suppliers.name as supplier_name 
        FROM assets 
        LEFT JOIN suppliers ON assets.supplier_id = suppliers.id";

$assets = $pdo->query($sql)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - IT Helpdesk</title>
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
            <div class="row g-4 mb-5">
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body d-flex align-items-center bg-primary-light rounded p-4">
                            <div class="me-3 text-primary"><i class="fas fa-folder-open fa-2x"></i></div>
                            <div>
                                <h3 class="fw-bold mb-0"><?php echo $open_tickets; ?></h3>
                                <p class="mb-0 small text-uppercase fw-bold opacity-75">Open Tickets</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body d-flex align-items-center bg-danger-light rounded p-4">
                            <div class="me-3 text-danger"><i class="fas fa-fire fa-2x"></i></div>
                            <div>
                                <h3 class="fw-bold mb-0 text-danger"><?php echo $urgent_tickets; ?></h3>
                                <p class="mb-0 small text-uppercase fw-bold opacity-75">
                                    <?php echo ($role_id == 3) ? 'Resolved' : 'Urgent Cases'; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if($role_id == 1): ?>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body d-flex align-items-center bg-warning-light rounded p-4">
                            <div class="me-3 text-warning"><i class="fas fa-exclamation-triangle fa-2x"></i></div>
                            <div>
                                <h3 class="fw-bold mb-0 text-warning"><?php echo $low_stock; ?></h3>
                                <p class="mb-0 small text-uppercase fw-bold opacity-75">Low Stock</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body d-flex align-items-center bg-success-light rounded p-4">
                            <div class="me-3 text-success"><i class="fas fa-users fa-2x"></i></div>
                            <div>
                                <h3 class="fw-bold mb-0 text-success"><?php echo $total_users; ?></h3>
                                <p class="mb-0 small text-uppercase fw-bold opacity-75">Total Users</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-4 px-4 border-0">
                    <h5 class="fw-bold mb-0">Recent Activity Log</h5>
                </div>
                <div class="table-responsive px-4 pb-4">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Subject</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($recent_tickets)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="fas fa-check-circle fa-3x mb-3 text-success opacity-50"></i>
                                            <p class="h5">All caught up!</p>
                                            <p class="small">No pending tickets at the moment.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($recent_tickets as $ticket): ?>
                                    <tr>
                                        <td><span class="fw-bold text-primary">#<?php echo $ticket['id']; ?></span></td>
                                        <td><?php echo htmlspecialchars($ticket['title']); ?></td>
                                        <td>
                                            <span class="badge <?php echo ($ticket['priority'] == 'urgent') ? 'bg-danger' : 'bg-info'; ?>">
                                                <?php echo $ticket['priority']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php 
                                            // Status Colors Logic
                                            $statusClass = 'bg-secondary';
                                            if($ticket['status'] == 'open') $statusClass = 'bg-primary';
                                            if($ticket['status'] == 'resolved') $statusClass = 'bg-success';
                                            if($ticket['status'] == 'pending') $statusClass = 'bg-warning text-dark';
                                            ?>
                                            <span class="badge <?php echo $statusClass; ?>">
                                                <?php echo ucfirst($ticket['status']); ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted"><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarCollapse').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('hidden');
        document.getElementById('content').classList.toggle('expanded');
    });
</script>
</body>
</html>


