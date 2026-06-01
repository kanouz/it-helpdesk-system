<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role_id = $_SESSION['role_id'];

// جلب قائمة التقنيين لاستخدامها في الـ Modal (فقط للـ Admin)
$technicians = [];
if ($role_id == 1) {
    $tech_stmt = $pdo->query("SELECT id, name FROM users WHERE role_id = 2");
    $technicians = $tech_stmt->fetchAll();
}

// Default filter
$status_filter = $_GET['filter'] ?? 'open_pending'; 

// منطق جلب التذاكر على حسب الرتبة
try {
    $sql_base = "SELECT t.*, u.name as creator_name, tech.name as technician_name 
                 FROM tickets t 
                 JOIN users u ON t.created_by = u.id 
                 LEFT JOIN users tech ON t.assigned_to = tech.id";
    $sql_where = "";
    $params = [];

    if ($role_id == 1) { 
        if ($status_filter == 'open_pending') {
            $sql_where = " WHERE t.status IN ('open', 'pending')";
        } elseif ($status_filter == 'resolved') {
            $sql_where = " WHERE t.status = 'resolved'";
        } elseif ($status_filter == 'closed') {
            $sql_where = " WHERE t.status = 'closed'";
        }
        // If 'all', no additional WHERE clause for status
        $stmt = $pdo->query($sql_base . $sql_where . " ORDER BY t.created_at DESC");
    } elseif ($role_id == 2) {
        $sql_where_tech = " WHERE (t.assigned_to = ? OR t.created_by = ?)";
        $params_tech = [$user_id, $user_id];

        if ($status_filter == 'open_pending') {
            $sql_where_tech .= " AND t.status IN ('open', 'pending')";
        } elseif ($status_filter == 'resolved') {
            $sql_where_tech .= " AND t.status = 'resolved'";
        } elseif ($status_filter == 'closed') {
            $sql_where_tech .= " AND t.status = 'closed'";
        }
        $stmt = $pdo->prepare($sql_base . $sql_where_tech . " ORDER BY t.created_at DESC");
        $stmt->execute($params_tech);
    } else {
        $sql_where_emp = " WHERE t.created_by = ?";
        $params_emp = [$user_id];

        if ($status_filter == 'open_pending') {
            $sql_where_emp .= " AND t.status IN ('open', 'pending')";
        } elseif ($status_filter == 'resolved') {
            $sql_where_emp .= " AND t.status = 'resolved'";
        } elseif ($status_filter == 'closed') {
            $sql_where_emp .= " AND t.status = 'closed'";
        }
        $stmt = $pdo->prepare($sql_base . $sql_where_emp . " ORDER BY t.created_at DESC");
        $stmt->execute($params_emp);
    }
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tickets - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .status-badge { padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; }
        .status-open { background-color: #e7f3ff; color: #007bff; }
        .status-pending { background-color: #fff4e5; color: #ff9800; }
        .status-resolved { background-color: #e6fcf5; color: #00c853; }
        .status-closed { background-color: #f8f9fa; color: #6c757d; }
        .action-btn { width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; margin-left: 4px; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" id="wrapper">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content w-100" id="content">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-0">Ticket Management</h4>
                    <p class="text-muted small mb-0">View and track support requests</p>
                </div>
                <div class="d-flex align-items-center">
                    <div class="dropdown me-3">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="statusFilterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            Show: <?php 
                                if ($status_filter == 'open_pending') echo 'Open & Pending';
                                elseif ($status_filter == 'resolved') echo 'Resolved';
                                elseif ($status_filter == 'closed') echo 'Closed';
                                else echo 'All Tickets';
                            ?>
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="statusFilterDropdown">
                            <li><a class="dropdown-item <?php echo ($status_filter == 'all') ? 'active' : ''; ?>" href="tickets.php?filter=all">All Tickets</a></li>
                            <li><a class="dropdown-item <?php echo ($status_filter == 'open_pending') ? 'active' : ''; ?>" href="tickets.php?filter=open_pending">Open & Pending</a></li>
                            <li><a class="dropdown-item <?php echo ($status_filter == 'resolved') ? 'active' : ''; ?>" href="tickets.php?filter=resolved">Resolved</a></li>
                            <li><a class="dropdown-item <?php echo ($status_filter == 'closed') ? 'active' : ''; ?>" href="tickets.php?filter=closed">Closed</a></li>
                        </ul>
                    </div>
                    <a href="create_ticket.php" class="btn btn-primary shadow-sm rounded-3">
                        <i class="fas fa-plus-circle me-2"></i>New Ticket
                    </a>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small">
                                <tr>
                                    <th class="ps-4">Ticket ID</th>
                                    <th>Subject & Category</th>
                                    <th>Requester</th>
                                    <th>Assigned To</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
    <?php foreach ($tickets as $ticket): ?>
    <tr>
        <td class="ps-4">
            <span class="badge bg-light text-primary border">#<?php echo $ticket['id']; ?></span>
        </td>
        <td>
            <div class="fw-bold text-dark"><?php echo htmlspecialchars($ticket['title']); ?></div>
            <div class="text-muted small"><i class="fas fa-tag me-1"></i><?php echo $ticket['category']; ?></div>
        </td>
        <td><div class="small fw-semibold"><?php echo htmlspecialchars($ticket['creator_name']); ?></div></td>
        <td>
            <div class="small">
                <?php if ($ticket['technician_name']): ?>
                    <span class="text-dark fw-bold"><i class="fas fa-user-cog me-1 text-muted"></i><?php echo htmlspecialchars($ticket['technician_name']); ?></span>
                <?php else: ?>
                    <span class="text-muted italic">Unassigned</span>
                <?php endif; ?>
            </div>
        </td>
        <td>
            <?php
            $p_colors = ['low' => 'bg-info', 'medium' => 'bg-primary', 'high' => 'bg-warning', 'urgent' => 'bg-danger'];
            $color = $p_colors[$ticket['priority']] ?? 'bg-secondary';
            ?>
            <span class="badge <?php echo $color; ?> rounded-pill px-3" style="font-size: 0.65rem;">
                <?php echo strtoupper($ticket['priority']); ?>
            </span>
        </td>
        <td>
            <?php
            $s_map = ['open' => 'status-open', 'pending' => 'status-pending', 'resolved' => 'status-resolved', 'closed' => 'status-closed'];
            $current_class = $s_map[$ticket['status']] ?? 'status-closed';
            ?>
            <span class="status-badge <?php echo $current_class; ?>">
                <i class="fas fa-circle me-1" style="font-size: 6px;"></i>
                <?php 
                if ($ticket['status'] == 'resolved' && $ticket['created_by'] == $user_id) {
                    echo "Awaiting Review";
                } else {
                    echo ucfirst($ticket['status']);
                }
                ?>
            </span>
        </td>
        <td class="text-muted small"><?php echo date('M d, Y', strtotime($ticket['created_at'])); ?></td>
        
        <td class="text-end pe-4">
            <a href="view_ticket.php?id=<?php echo $ticket['id']; ?>" class="btn btn-outline-primary action-btn" title="View Ticket">
                <i class="fas fa-eye"></i>
            </a>

            <?php if ($ticket['status'] !== 'resolved' && $ticket['status'] !== 'closed'): ?>
                <!-- Admin: Assign Button -->
                <?php if ($role_id == 1): ?>
                <button type="button" class="btn btn-outline-info action-btn" data-bs-toggle="modal" data-bs-target="#assignModal<?php echo $ticket['id']; ?>" title="Assign Technician">
                    <i class="fas fa-user-plus"></i>
                </button>
                <?php endif; ?>

                <!-- Tech: Claim Button (if unassigned) -->
                <?php if ($role_id == 2 && !$ticket['assigned_to']): ?>
                <a href="../actions/handle_tickets.php?action=assign_to_me&id=<?php echo $ticket['id']; ?>" class="btn btn-outline-success action-btn" title="Claim Ticket">
                    <i class="fas fa-hand-holding-hand"></i>
                </a>
                <?php endif; ?>

                <!-- Admin/Assigned Tech: Quick Resolve -->
                <?php if (($role_id == 1 || ($role_id == 2 && $ticket['assigned_to'] == $user_id)) && $ticket['status'] == 'pending'): ?>
                <button type="button" class="btn btn-outline-success action-btn" data-bs-toggle="modal" data-bs-target="#resolveModal<?php echo $ticket['id']; ?>" title="Resolve Ticket">
                    <i class="fas fa-check-double"></i>
                </button>
                <?php endif; ?>
            <?php endif; ?>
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

    <?php foreach ($tickets as $ticket): ?>
    <?php if ($role_id == 1): ?>
    <div class="modal fade" id="assignModal<?php echo $ticket['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="../actions/handle_tickets.php" method="POST">
                    <div class="modal-header bg-light">
                        <h6 class="modal-title fw-bold">Assign Ticket #<?php echo $ticket['id']; ?></h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 text-start">
                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                        <div class="mb-3">
                            <label for="tech_select_<?php echo $ticket['id']; ?>" class="form-label small fw-bold">Select Technician</label>
                            <select id="tech_select_<?php echo $ticket['id']; ?>" name="technician_id" class="form-select" required>
                                <option value="">-- Choose Technician --</option>
                                <?php foreach ($technicians as $tech): ?>
                                    <option value="<?php echo $tech['id']; ?>" <?php echo ($ticket['assigned_to'] == $tech['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($tech['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="text-muted small">Setting a technician will automatically change status to <b>Pending</b>.</p>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="submit_assign" class="btn btn-sm btn-primary px-4">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endforeach; ?>

    <!-- Modal for Resolving Ticket with Notes (Quick Action) -->
    <?php foreach ($tickets as $ticket): ?>
    <?php if ($role_id == 1 || ($role_id == 2 && $ticket['assigned_to'] == $user_id)): ?>
    <div class="modal fade" id="resolveModal<?php echo $ticket['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="../actions/handle_tickets.php" method="POST">
                    <div class="modal-header bg-success text-white">
                        <h6 class="modal-title fw-bold">Resolve Ticket #<?php echo $ticket['id']; ?></h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 text-start">
                        <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                        <div class="mb-3">
                            <label for="res_note_<?php echo $ticket['id']; ?>" class="form-label small fw-bold">Resolution Notes</label>
                            <textarea id="res_note_<?php echo $ticket['id']; ?>" name="resolution_note" class="form-control" rows="3" placeholder="How was this fixed?" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light border-0">
                        <button type="submit" name="submit_resolve_with_note" class="btn btn-sm btn-success px-4">Confirm Resolution</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endforeach; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('sidebarCollapse')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('hidden');
        document.getElementById('content').classList.toggle('expanded');
    });
</script>
</body>
</html>