<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // Fetch assigned assets
    $stmt_assets = $pdo->prepare("SELECT a.*, t.name as type_name FROM assets a 
                                 LEFT JOIN asset_types t ON a.asset_type_id = t.id 
                                 WHERE a.assigned_to = ?");
    $stmt_assets->execute([$user_id]);
    $my_assets = $stmt_assets->fetchAll();

    // Fetch my tickets
    $stmt_tickets = $pdo->prepare("SELECT * FROM tickets WHERE created_by = ? ORDER BY created_at DESC");
    $stmt_tickets->execute([$user_id]);
    $my_tickets = $stmt_tickets->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Workspace - IT Helpdesk</title>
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
                <h3 class="fw-bold text-dark">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
                <p class="text-muted">Manage your assigned equipment and support tickets.</p>
            </div>

            <div class="row">
                <!-- Assigned Assets -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white py-3 border-0">
                            <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-laptop me-2"></i>My Equipment</h6>
                        </div>
                        <div class="card-body p-0">
                            <?php if(empty($my_assets)): ?>
                                <p class="p-4 text-center text-muted small">No equipment assigned to you yet.</p>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach($my_assets as $asset): ?>
                                        <div class="list-group-item p-3 border-0 border-bottom">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <span class="fw-bold d-block"><?php echo htmlspecialchars($asset['name']); ?></span>
                                                    <small class="text-muted">SN: <?php echo htmlspecialchars($asset['serial_number']); ?></small>
                                                </div>
                                                <span class="badge bg-light text-primary border"><?php echo $asset['type_name']; ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Support Tickets -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold mb-0 text-primary"><i class="fas fa-ticket-alt me-2"></i>My Recent Tickets</h6>
                            <a href="create_ticket.php" class="btn btn-sm btn-primary rounded-pill px-3">New Ticket</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 small">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-3">Subject</th>
                                        <th>Status</th>
                                        <th class="text-end pe-3">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($my_tickets as $ticket): ?>
                                        <tr>
                                            <td class="ps-3">
                                                <div class="fw-bold"><?php echo htmlspecialchars($ticket['title']); ?></div>
                                                <div class="text-muted" style="font-size: 0.7rem;">#<?php echo $ticket['id']; ?> - <?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></div>
                                            </td>
                                            <td>
                                                <?php 
                                                $statusClass = ['open' => 'bg-primary', 'pending' => 'bg-warning text-dark', 'resolved' => 'bg-success', 'closed' => 'bg-secondary'];
                                                ?>
                                                <span class="badge <?php echo $statusClass[$ticket['status']] ?? 'bg-secondary'; ?> rounded-pill">
                                                    <?php 
                                                    if ($ticket['status'] == 'resolved') {
                                                        echo "Action Required";
                                                    } else {
                                                        echo ucfirst($ticket['status']);
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td class="text-end pe-3">
                                                <a href="view_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-sm btn-outline-primary border-0"><i class="fas fa-eye"></i></a>
                                            </td>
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
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>