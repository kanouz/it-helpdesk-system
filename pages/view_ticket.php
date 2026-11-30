<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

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

    // 7. جلب المستهلكات المستخدمة في هذه التذكرة
    $used_cons_stmt = $pdo->prepare("SELECT cl.*, c.name FROM consumable_logs cl JOIN consumables c ON cl.consumable_id = c.id WHERE cl.ticket_id = ?");
    $used_cons_stmt->execute([$ticket_id]);
    $used_consumables = $used_cons_stmt->fetchAll();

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
    <style>body { font-size: 0.85rem; }</style>
</head>
<body class="bg-light">

<div id="wrapper">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content" id="content">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-4">
            <?php if (($_GET['msg'] ?? '') === 'resolved_with_note'): ?>
                <div class="alert alert-success border-0 shadow-sm" role="status">
                    Resolution saved. The ticket is now awaiting the employee's feedback.
                </div>
            <?php elseif (($_GET['error'] ?? '') === 'resolve_failed'): ?>
                <div class="alert alert-danger border-0 shadow-sm" role="alert">
                    The resolution could not be saved. Please try again or contact the administrator.
                </div>
            <?php endif; ?>

            <div class="mb-4 d-flex justify-content-between align-items-start">
                <div>
                    <a href="tickets.php" class="btn btn-sm btn-outline-secondary mb-3">
                        <i class="fas fa-arrow-left me-1"></i> Back to All Tickets
                    </a>
                    <h3 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($ticket['title']); ?></h3>
                    <p class="text-muted mb-0">
                        Submitted by <strong><?php echo ($ticket['created_by'] == $user_id) ? 'You' : htmlspecialchars($ticket['creator_name']); ?></strong> 
                        on <?php echo date('M d, Y at H:i', strtotime($ticket['created_at'])); ?>
                    </p>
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

                    <!-- NEW: Creator Review Section (Only for the person who created the ticket) -->
                    <?php if ($ticket['status'] == 'awaiting_feedback' && $ticket['created_by'] == $user_id): ?>
                    <div class="card border-0 shadow-sm rounded-4 border-top border-5 border-success mb-4">
                        <div class="card-body p-4 text-center">
                            <div class="mb-3">
                                <div class="bg-success-light d-inline-block p-3 rounded-circle mb-3">
                                    <i class="fas fa-check-double fa-2x text-success"></i>
                                </div>
                                <h5 class="fw-bold">Resolution Review</h5>
                                <p class="text-muted small">The technician has marked this issue as resolved. Please let us know if you are satisfied with the solution to close the ticket.</p>
                            </div>
                            
                            <form action="../actions/handle_tickets.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                                <input type="hidden" name="action" value="close_with_review">
                                
                                <div class="mb-3">
                                    <label class="form-label small fw-bold d-block">How would you rate the service?</label>
                                    <div class="btn-group w-100" role="group">
                                        <?php for($i=1; $i<=5; $i++): ?>
                                            <input type="radio" class="btn-check" name="rating" id="rate<?php echo $i; ?>" value="<?php echo $i; ?>" required>
                                            <label class="btn btn-outline-warning py-2" for="rate<?php echo $i; ?>">
                                                <?php echo $i; ?> <i class="fas fa-star ms-1"></i>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="closure_notes" class="form-label small fw-bold">Resolution Feedback</label>
                                    <textarea id="closure_notes" name="closure_notes" class="form-control bg-light border-0" rows="3" placeholder="Additional feedback (optional)..."></textarea>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-success w-100 fw-bold py-2 shadow-sm">Confirm & Close Ticket</button>
                                    <a href="../actions/handle_tickets.php?action=update_status&id=<?php echo $ticket['id']; ?>&status=pending" class="btn btn-outline-danger w-50 py-2">Not Resolved</a>
                                </div>
                            </form>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Used Consumables Section -->
                    <?php if (!empty($used_consumables)): ?>
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                            <i class="fas fa-microchip text-success me-2"></i>
                            <h6 class="mb-0 fw-bold">Materials Used</h6>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-sm table-hover mb-0">
                                <thead class="table-light small">
                                    <tr><th class="ps-3">Item</th><th class="text-center">Qty</th><th class="text-end pe-3">Date</th></tr>
                                </thead>
                                <tbody class="small">
                                    <?php foreach ($used_consumables as $uc): ?>
                                    <tr>
                                        <td class="ps-3 fw-bold"><?php echo htmlspecialchars($uc['name']); ?></td>
                                        <td class="text-center"><span class="badge bg-light text-dark"><?php echo abs($uc['quantity_changed']); ?></span></td>
                                        <td class="text-end pe-3 text-muted"><?php echo date('M d, H:i', strtotime($uc['log_date'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="card border-0 shadow-sm rounded-4 border-top border-5 border-info">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3 small"><i class="fas fa-history me-2"></i>Progress Updates & Supplier Log</h6>
                            
                            <!-- Form to add comment (Admin & Technician) -->
                            <?php if ($role_id == 1 || $role_id == 2): ?>
                            <form action="../actions/handle_tickets.php" method="POST" class="mb-4 bg-light p-3 rounded-3 border">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                <input type="hidden" name="ticket_id" value="<?php echo $ticket_id; ?>">
                                
                                <div class="row g-2 mb-2">
                                    <div class="col-md-6">
                                      <label for="supplierSelect" class="small fw-bold mb-1">Related Supplier (Optional)</label>
                                      <select name="supplier_id" id="supplierSelect" class="form-select form-select-sm border-0 bg-light" onchange="toggleManualSupplier(this.value)">
                                          <option value="">-- No Supplier --</option>
                                          
                                          <?php foreach ($suppliers_list as $sup): ?>
                                              <option value="<?php echo $sup['id']; ?>"><?php echo htmlspecialchars($sup['name']); ?></option>
                                          <?php endforeach; ?>
                                          
                                          <option value="other">+ Other (Manual Entry)</option>
                                      </select>
                                    </div>
                                    <div class="col-md-6" id="manualSupplierDiv" style="display: none;">
                                        <label for="manual_supplier" class="small fw-bold mb-1">Supplier Name</label>
                                        <input type="text" id="manual_supplier" name="manual_supplier" class="form-control form-control-sm border-0 bg-light" placeholder="Enter name...">
                                    </div>
                                </div>

                                <div class="input-group">
                                    <label for="comment_message" class="visually-hidden">Progress Message</label>
                                    <textarea id="comment_message" name="message" class="form-control border-0 shadow-sm" rows="2" placeholder="Describe progress or manual supplier details..." required></textarea>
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
                                            $status_colors = ['open' => 'primary', 'pending' => 'warning text-dark', 'awaiting_feedback' => 'success', 'resolved' => 'success', 'closed' => 'secondary'];
                                            ?>
                                            <span class="badge bg-<?php echo $status_colors[$ticket['status']]; ?> rounded-pill px-3">
                                                <?php 
                                                if ($ticket['status'] == 'awaiting_feedback' && $ticket['created_by'] == $user_id) {
                                                    echo "Waiting Approval";
                                                } else {
                                                    echo ucfirst(str_replace('_', ' ', $ticket['status']));
                                                }
                                                ?>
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

                    <?php 
                    // Only Admin and the Assigned Technician can see the Actions Card
                    if ($role_id == 1 || ($role_id == 2 && $ticket['assigned_to'] == $user_id)): 
                    ?>
                    <div class="card border-0 shadow-sm rounded-4 bg-dark text-white p-3">
                        <h6 class="fw-bold mb-3 small text-uppercase" style="letter-spacing: 1px;">Technician Actions</h6>
                        <div class="d-grid gap-2">
                            
                            <!-- Modify Ticket Button (Admin Only) -->
                            <?php if ($role_id == 1): ?>
                            <button type="button" class="btn btn-warning btn-sm fw-bold mb-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modifyTicketModal">
                                <i class="fas fa-edit me-2"></i>Modify Ticket
                            </button>
                            <?php endif; ?>
                            
                            <?php if ($ticket['status'] !== 'awaiting_feedback' && $ticket['status'] !== 'closed'): ?>
                                <button type="button" class="btn btn-success btn-sm fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#resolveTicketModal">
                                    <i class="fas fa-check me-2"></i>Mark as Resolved
                                </button>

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

                                <?php if (($role_id == 1 || $ticket['assigned_to'] == $user_id) && $ticket['status'] != 'closed'): ?>
                                <a href="consumables.php?ticket_id=<?php echo $ticket['id']; ?>" class="btn btn-outline-light btn-sm fw-bold mt-1">
                                    <i class="fas fa-tint me-2"></i>Use Consumable
                                </a>
                                <?php endif; ?>

                                <?php if ($role_id == 1): ?>
                                <button class="btn btn-outline-light btn-sm fw-bold mt-1" data-bs-toggle="modal" data-bs-target="#assignModal">
                                    <i class="fas fa-user-tag me-2"></i>Assign to Tech
                                </button>
                                <?php endif; ?>

                            <?php elseif ($ticket['status'] == 'awaiting_feedback'): ?>
                                <div class="text-center py-2 mb-2 bg-success bg-opacity-25 rounded border border-success">
                                    <i class="fas fa-check-circle text-success"></i> 
                                    <span class="small text-success fw-bold ms-1"><?php echo ($ticket['created_by'] == $user_id) ? 'Awaiting your review' : 'Waiting for User Approval'; ?></span>
                                </div>
                                
                                <a href="../actions/handle_tickets.php?action=update_status&id=<?php echo $ticket['id']; ?>&status=pending" 
                                   class="btn btn-outline-danger btn-sm fw-bold"
                                   onclick="return confirm('Revert to pending?')">
                                    <i class="fas fa-undo me-2"></i>Cancel Resolved
                                </a>

                                <?php if ($role_id == 1): ?>
                                <a href="../actions/handle_tickets.php?action=update_status&id=<?php echo $ticket['id']; ?>&status=closed"
                                   class="btn btn-secondary btn-sm fw-bold mt-1"
                                   onclick="return confirm('Force close without user review?')">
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

            <!-- NEW: Customer Rating & Feedback Section for Closed Tickets -->
            <?php if ($ticket['status'] === 'closed' && $ticket['rating'] !== null): ?>
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white py-3 border-0">
                    <h6 class="fw-bold mb-0"><i class="fas fa-star text-warning me-2"></i>Employee Rating & Feedback</h6>
                </div>
                <div class="card-body px-4 pb-4">
                    <div class="d-flex align-items-center mb-2">
                        <strong class="me-2"><?php echo (int)$ticket['rating']; ?>/5</strong>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?php echo $i <= (int)$ticket['rating'] ? 'text-warning' : 'text-muted'; ?> me-1"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="bg-light rounded-3 p-3 small">
                        <?php echo $ticket['closure_notes'] !== '' ? nl2br(htmlspecialchars($ticket['closure_notes'])) : 'No written feedback provided.'; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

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
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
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

<!-- Modal for Modifying Ticket (Admin Only) -->
<?php if ($role_id == 1): ?>
<div class="modal fade" id="modifyTicketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="../actions/handle_tickets.php" method="POST" class="modal-content text-dark border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 bg-light">
                <h6 class="modal-title fw-bold">Modify Ticket #<?php echo $ticket['id']; ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                <input type="hidden" name="action" value="edit_ticket">
                <input type="hidden" name="back_url" value="../pages/view_ticket.php?id=<?php echo $ticket['id']; ?>">

                <div class="mb-3">
                    <label for="edit_title" class="form-label small fw-bold">Ticket Title</label>
                    <input type="text" id="edit_title" name="title" class="form-control" value="<?php echo htmlspecialchars($ticket['title']); ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="edit_category" class="form-label small fw-bold">Category</label>
                        <select id="edit_category" name="category" class="form-select">
                            <option value="Hardware" <?php echo ($ticket['category'] == 'Hardware') ? 'selected' : ''; ?>>Hardware</option>
                            <option value="Software" <?php echo ($ticket['category'] == 'Software') ? 'selected' : ''; ?>>Software</option>
                            <option value="Network" <?php echo ($ticket['category'] == 'Network') ? 'selected' : ''; ?>>Network</option>
                            <option value="Data Correction" <?php echo ($ticket['category'] == 'Data Correction') ? 'selected' : ''; ?>>Data Correction</option>
                            <option value="Other" <?php echo ($ticket['category'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="edit_priority" class="form-label small fw-bold">Priority</label>
                        <select id="edit_priority" name="priority" class="form-select">
                            <option value="low" <?php echo ($ticket['priority'] == 'low') ? 'selected' : ''; ?>>Low</option>
                            <option value="medium" <?php echo ($ticket['priority'] == 'medium') ? 'selected' : ''; ?>>Medium</option>
                            <option value="high" <?php echo ($ticket['priority'] == 'high') ? 'selected' : ''; ?>>High</option>
                            <option value="urgent" <?php echo ($ticket['priority'] == 'urgent') ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light">
                <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm">Save Changes</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- NEW: Modal for Resolving Ticket with Notes -->
<div class="modal fade" id="resolveTicketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="../actions/handle_tickets.php" method="POST" class="modal-content text-dark">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Resolve Ticket #<?php echo $ticket['id']; ?></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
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