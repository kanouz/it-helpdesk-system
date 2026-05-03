<?php
session_start();
require_once '../config/db.php';

// 1. التأكد من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// 2. جلب ID التذكرة من الرابط
if (!isset($_GET['id'])) {
    header("Location: tickets.php");
    exit();
}

$ticket_id = $_GET['id'];
$user_id = $_SESSION['user_id'];
$role_id = $_SESSION['role_id'];
// جلب قائمة المزودين لاستعمالها في الـ Form
$suppliers_stmt = $pdo->query("SELECT id, name FROM suppliers ORDER BY name ASC");
$suppliers_list = $suppliers_stmt->fetchAll();
try {
    // 3. جلب معلومات التذكرة مع بيانات صاحبها
    $stmt = $pdo->prepare("
        SELECT t.*, u.name as creator_name, u.email as creator_email, tech.name as technician_name 
        FROM tickets t 
        JOIN users u ON t.created_by = u.id 
        LEFT JOIN users tech ON t.assigned_to = tech.id 
        WHERE t.id = ?
    ");
    $stmt->execute([$ticket_id]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        die("<div class='alert alert-danger m-5'>Ticket not found!</div>");
    }

    // 4. الحماية: الموظف العادي كيشوف غير التذاكر ديالو
    if ($role_id != 1 && $ticket['created_by'] != $user_id && $ticket['assigned_to'] != $user_id) {
        die("<div class='alert alert-warning m-5'>Access Denied! You don't have permission to view this ticket.</div>");
    }

    // 5. جلب التعليقات مع اسم المستخدم واسم المورد (إن وجد)
    $comments_stmt = $pdo->prepare("
        SELECT c.*, u.name as user_name, u.role_id, s.name as supplier_name 
        FROM ticket_comments c 
        JOIN users u ON c.user_id = u.id 
        LEFT JOIN suppliers s ON c.supplier_id = s.id 
        WHERE c.ticket_id = ? 
        ORDER BY c.id DESC
    ");
    $comments_stmt->execute([$ticket_id]);
    $comments = $comments_stmt->fetchAll();

    // 6. جلب قائمة الموردين للـ Dropdown
    $suppliers = $pdo->query("SELECT id, name FROM suppliers ORDER BY name ASC")->fetchAll();

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo $ticket['id']; ?> - IT Helpdesk</title>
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
            <div class="mb-4 d-flex justify-content-between align-items-start">
                <div>
                    <a href="tickets.php" class="btn btn-sm btn-outline-secondary mb-3">
                        <i class="fas fa-arrow-left me-1"></i> Back to All Tickets
                    </a>
                    <h3 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($ticket['title']); ?></h3>
                    <p class="text-muted mb-0">Submitted by <strong><?php echo htmlspecialchars($ticket['creator_name']); ?></strong> on <?php echo date('M d, Y at H:i', strtotime($ticket['created_at'])); ?></p>
                </div>
                <div class="text-end">
                    <span class="badge bg-white text-dark border shadow-sm px-3 py-2 rounded-3">Ticket ID: #<?php echo $ticket['id']; ?></span>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                            <i class="fas fa-align-left text-primary me-2"></i>
                            <h6 class="mb-0 fw-bold">Description</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="p-3 bg-light rounded-3 text-dark border-start border-4 border-primary" style="white-space: pre-line; min-height: 150px;">
                                <?php echo htmlspecialchars($ticket['description']); ?>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm rounded-4 border-top border-5 border-info">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3 small"><i class="fas fa-history me-2"></i>Progress Updates & Supplier Log</h6>
                            
                            <!-- Form to add comment (Admin & Technician) -->
                            <?php if ($role_id == 1 || $role_id == 2): ?>
                            <form action="../actions/handle_tickets.php" method="POST" class="mb-4 bg-light p-3 rounded-3 border">
                                <input type="hidden" name="ticket_id" value="<?php echo $ticket_id; ?>">
                                
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                      <label class="small fw-bold mb-1">Related Supplier (Optional)</label>
                                      <select name="supplier_id" id="supplierSelect" class="form-select form-select-sm border-0 bg-light" onchange="toggleManualSupplier(this.value)">
                                          <option value="">-- No Supplier --</option>
                                          
                                          <?php foreach ($suppliers_list as $sup): ?>
                                              <option value="<?php echo $sup['id']; ?>"><?php echo htmlspecialchars($sup['name']); ?></option>
                                          <?php endforeach; ?>
                                          
                                          <option value="other">+ Other (Manual Entry)</option>
                                      </select>
                                    </div>
                                    <div class="col-md-6" id="manualSupplierDiv" style="display: none;">
                                        <label class="small fw-bold mb-1">Supplier Name</label>
                                        <input type="text" name="manual_supplier" class="form-control form-control-sm border-0 bg-light" placeholder="Enter name...">
                                    </div>
                                </div>

                                <div class="input-group">
                                    <textarea name="message" class="form-control border-0 shadow-sm" rows="2" placeholder="Describe progress or manual supplier details..." required></textarea>
                                    <button type="submit" name="add_comment" class="btn btn-primary px-3">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </div>
                            </form>
                            <?php endif; ?>

                            <!-- Timeline -->
                            <div class="comment-timeline">
                                <?php if (empty($comments)): ?>
                                    <p class="text-muted small italic text-center py-3">No updates recorded yet.</p>
                                <?php else: ?>
                                    <?php foreach ($comments as $comment): ?>
                                    <div class="mb-3 p-3 bg-white rounded-3 shadow-sm border-start border-4 <?php echo ($comment['role_id'] == 1) ? 'border-primary' : 'border-info'; ?>">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <span class="fw-bold small text-dark"><?php echo htmlspecialchars($comment['user_name']); ?></span>
                                                <?php if ($comment['supplier_name']): ?>
                                                    <span class="badge bg-warning-light text-warning ms-1" style="font-size: 0.65rem;">
                                                        <i class="fas fa-truck-moving me-1"></i> <?php echo htmlspecialchars($comment['supplier_name']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="text-muted" style="font-size: 0.65rem;"><?php echo date('M d, H:i', strtotime($comment['created_at'])); ?></span>
                                        </div>
                                        <p class="mb-0 text-muted small" style="white-space: pre-line;"><?php echo htmlspecialchars($comment['message']); ?></p>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                        <div class="card-header bg-white py-3 border-bottom text-center">
                            <h6 class="mb-0 fw-bold">Ticket Information</h6>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm mb-0 small">
                                <tbody>
                                    <tr class="border-bottom">
                                        <td class="p-3 text-muted">Current Status</td>
                                        <td class="p-3 text-end">
                                            <?php 
                                            $status_colors = ['open' => 'primary', 'pending' => 'warning text-dark', 'resolved' => 'success', 'closed' => 'secondary'];
                                            ?>
                                            <span class="badge bg-<?php echo $status_colors[$ticket['status']]; ?> rounded-pill px-3">
                                                <?php echo ucfirst($ticket['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr class="border-bottom">
                                        <td class="p-3 text-muted">Priority Level</td>
                                        <td class="p-3 text-end text-danger fw-bold">
                                            <i class="fas fa-bolt me-1"></i> <?php echo ucfirst($ticket['priority']); ?>
                                        </td>
                                    </tr>
                                    <tr class="border-bottom">
                                        <td class="p-3 text-muted">Category</td>
                                        <td class="p-3 text-end fw-bold"><?php echo $ticket['category']; ?></td>
                                    </tr>
                                    <tr>
                                        <td class="p-3 text-muted">Assigned To</td>
                                        <td class="p-3 text-end">
                                            <span class="fw-bold">
                                                <?php if ($ticket['technician_name']): ?>
                                                    <i class="fas fa-user-check text-success me-1"></i><?php echo htmlspecialchars($ticket['technician_name']); ?>
                                                <?php else: ?>
                                                    <span class="text-muted italic">Unassigned</span>
                                                <?php endif; ?>
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <?php if ($role_id == 1 || $role_id == 2 || $ticket['created_by'] == $user_id || $ticket['assigned_to'] == $user_id): ?>
                    <div class="card border-0 shadow-sm rounded-4 bg-dark text-white p-3">
                        <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing: 1px;">Ticket Actions</h6>
                        <div class="d-grid gap-2">
                            
                            <?php if ($ticket['status'] !== 'resolved'): ?>
                                <a href="../actions/handle_tickets.php?action=update_status&id=<?php echo $ticket['id']; ?>&status=resolved" 
                                   class="btn btn-success btn-sm fw-bold shadow-sm"
                                   onclick="return confirm('Are you sure you want to mark this ticket as resolved?')">
                                    <i class="fas fa-check me-2"></i>Mark as Resolved
                                </a>

                                <?php if (($role_id == 1 || $ticket['assigned_to'] == $user_id) && $ticket['status'] == 'open'): ?>
                                <!-- Manual Set to Pending / Start Working -->
                                <a href="../actions/handle_tickets.php?action=update_status&id=<?php echo $ticket['id']; ?>&status=pending" 
                                   class="btn btn-warning btn-sm fw-bold text-dark mt-1">
                                    <i class="fas fa-play me-2"></i>Start Working
                                </a>
                                <?php endif; ?>

                                <?php if ($role_id == 2 && !$ticket['assigned_to'] && $ticket['status'] == 'open'): ?>
                                <!-- Assign to Me Button for Technicians -->
                                <a href="../actions/handle_tickets.php?action=assign_to_me&id=<?php echo $ticket['id']; ?>"
                                   class="btn btn-info btn-sm fw-bold mt-1"
                                   onclick="return confirm('Assign this ticket to yourself?')">
                                    <i class="fas fa-user-check me-2"></i>Assign to Me
                                </a>
                                <?php endif; ?>

                                <?php if ($role_id == 1): ?>
                                <button class="btn btn-outline-light btn-sm fw-bold mt-1" data-bs-toggle="modal" data-bs-target="#assignModal">
                                    <i class="fas fa-user-tag me-2"></i>Assign to Tech
                                </button>
                                <?php endif; ?>

                            <?php elseif ($ticket['status'] == 'resolved'): ?>
                                <div class="text-center py-2 mb-2 bg-success bg-opacity-25 rounded border border-success">
                                    <i class="fas fa-check-circle text-success"></i> 
                                    <span class="small text-success fw-bold ms-1">Mission Completed</span>
                                </div>
                                
                                <a href="../actions/handle_tickets.php?action=update_status&id=<?php echo $ticket['id']; ?>&status=pending" 
                                   class="btn btn-outline-danger btn-sm fw-bold"
                                   onclick="return confirm('Are you sure you want to revert this ticket to pending status?')">
                                    <i class="fas fa-undo me-2"></i>Cancel Resolved
                                </a>

                                <?php if ($role_id == 1 || $role_id == 2): // Admin or Technician can close ?>
                                <!-- Close Ticket Button -->
                                <a href="../actions/handle_tickets.php?action=update_status&id=<?php echo $ticket['id']; ?>&status=closed"
                                   class="btn btn-secondary btn-sm fw-bold mt-1"
                                   onclick="return confirm('Are you sure you want to close this ticket? It will be archived.')">
                                    <i class="fas fa-archive me-2"></i>Close Ticket
                                </a>
                                <?php endif; ?>

                            <?php elseif ($ticket['status'] === 'closed'): ?>
                                <div class="text-center py-2 mb-2 bg-secondary bg-opacity-25 rounded border border-secondary">
                                    <i class="fas fa-archive text-secondary"></i>
                                    <span class="small text-secondary fw-bold ms-1">Ticket Closed</span>
                                </div>
                                <?php if ($role_id == 1 || $role_id == 2): // Admin or Technician can reopen closed ?>
                                <a href="../actions/handle_tickets.php?action=update_status&id=<?php echo $ticket['id']; ?>&status=open"
                                   class="btn btn-outline-primary btn-sm fw-bold mt-1"
                                   onclick="return confirm('Are you sure you want to reopen this ticket?')">
                                    <i class="fas fa-folder-open me-2"></i>Reopen Ticket
                                </a>
                                <?php endif; ?>
                            <?php endif; ?>

                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleManualSupplier(val) {
    const div = document.getElementById('manualSupplierDiv');
    div.style.display = (val === 'other') ? 'block' : 'none';
}
</script>
<!-- Modal for Assigning Technician -->
<div class="modal fade" id="assignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="../actions/handle_tickets.php" method="POST" class="modal-content text-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Assign Ticket #<?php echo $ticket['id']; ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                <label for="modal_tech_select" class="small fw-bold mb-2">Select Technician</label>
                <select id="modal_tech_select" name="technician_id" class="form-select" required>
                    <option value="">-- Choose --</option>
                    <?php
                    $techs = $pdo->query("SELECT id, name FROM users WHERE role_id = 2")->fetchAll();
                    foreach($techs as $t) {
                        echo "<option value='{$t['id']}'>{$t['name']}</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="submit" name="submit_assign" class="btn btn-primary btn-sm px-4">Confirm Assignment</button>
            </div>
        </form>
    </div>
</div>

<!-- NEW: Modal for Resolving Ticket with Notes -->
<div class="modal fade" id="resolveTicketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="../actions/handle_tickets.php" method="POST" class="modal-content text-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Resolve Ticket #<?php echo $ticket['id']; ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                <div class="mb-3">
                    <label for="resolution_note" class="form-label small fw-bold">Resolution Notes</label>
                    <textarea id="resolution_note" name="resolution_note" class="form-control" rows="4" placeholder="Describe the solution applied..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="submit_resolve_with_note" class="btn btn-primary btn-sm px-4">Confirm Resolution</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>