<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

if ($_SESSION['role_id'] != 1) {
    header("Location: dashboard.php");
    exit();
}

$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

$query = "SELECT id, name, email, role_id, created_at FROM users";
$where = [];
$params = [];

if ($search) { $where[] = "(name LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($role_filter) { $where[] = "role_id = ?"; $params[] = $role_filter; }

if (!empty($where)) $query .= " WHERE " . implode(" AND ", $where);
$query .= " ORDER BY role_id ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body class="bg-light">
    <div id="wrapper">
        <?php include '../includes/sidebar.php'; ?>
        
        <div class="main-content" id="content">
            <?php include '../includes/navbar.php'; ?>
            <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $_GET['success']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-4 mb-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo $_GET['error']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
            
            <div class="p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold text-dark">User Administration</h4>
                    <button class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        <i class="fas fa-user-plus me-2"></i>Add New User
                    </button>
                </div>

                <!-- Filter Bar -->
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <form class="card-body row g-3 align-items-end">
                        <div class="col-md-5">
                            <label for="filter_search" class="form-label small fw-bold">Search User</label>
                            <input type="text" id="filter_search" name="search" class="form-control border-0 bg-light" placeholder="Name or email..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="filter_role" class="form-label small fw-bold">Role Filter</label>
                            <select id="filter_role" name="role" class="form-select border-0 bg-light">
                                <option value="">All Roles</option>
                                <option value="1" <?php echo $role_filter == '1' ? 'selected' : ''; ?>>Admin</option>
                                <option value="2" <?php echo $role_filter == '2' ? 'selected' : ''; ?>>Technician</option>
                                <option value="3" <?php echo $role_filter == '3' ? 'selected' : ''; ?>>Employee</option>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-dark w-100">Apply Filters</button>
                            <a href="users.php" class="btn btn-light border w-100">Reset</a>
                        </div>
                    </form>
                </div>

                <div class="card border-0 shadow-sm rounded-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small">
                                <tr>
                                    <th class="ps-4">User Details</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($u['name']); ?></div>
                                        <div class="small text-muted"><?php echo htmlspecialchars($u['email']); ?></div>
                                    </td>
                                    <td>
                                        <?php 
                                        $roles = [1 => 'Admin', 2 => 'Technician', 3 => 'Employee'];
                                        $colors = [1 => 'bg-danger', 2 => 'bg-primary', 3 => 'bg-success'];
                                        ?>
                                        <span class="badge <?php echo $colors[$u['role_id']]; ?> rounded-pill px-3">
                                            <?php echo $roles[$u['role_id']]; ?>
                                        </span>
                                    </td>
                                    <td class="text-muted small"><?php echo date('d M, Y', strtotime($u['created_at'])); ?></td>
                                    <td class="text-end pe-4">
                                        <button class="btn btn-sm btn-light border text-primary me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editUserModal<?php echo $u['id']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        
                                        <a href="process_user.php?delete_id=<?php echo $u['id']; ?>" 
                                           class="btn btn-sm btn-light border text-danger" 
                                           onclick="return confirm('Delete this user?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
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

    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0">
                    <h5 class="fw-bold">Create New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="process_user.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="add_name" class="form-label small fw-bold">Full Name</label>
                            <input type="text" id="add_name" name="name" class="form-control bg-light border-0" required autocomplete="name">
                        </div>
                        <div class="mb-3">
                            <label for="add_email" class="form-label small fw-bold">Email</label>
                            <input type="email" id="add_email" name="email" class="form-control bg-light border-0" required autocomplete="email">
                        </div>
                        <div class="mb-3">
                            <label for="add_password" class="form-label small fw-bold">Password</label>
                            <div class="input-group">
                                <input type="password" id="add_password" name="password" class="form-control bg-light border-0" required autocomplete="new-password">
                                <button class="btn btn-light border-0 bg-light" type="button" onclick="togglePassword('add_password', this)">
                                    <i class="fas fa-eye text-muted"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="add_role" class="form-label small fw-bold">Role</label>
                            <select id="add_role" name="role_id" class="form-select bg-light border-0">
                                <option value="3">Employee</option>
                                <option value="2">Technician</option>
                                <option value="1">Admin</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="add_user" class="btn btn-primary px-4">Save User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php foreach ($users as $u): ?>
    <div class="modal fade" id="editUserModal<?php echo $u['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-0">
                    <h5 class="fw-bold">Edit User: <?php echo htmlspecialchars($u['name']); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="process_user.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="edit_name_<?php echo $u['id']; ?>" class="form-label small fw-bold">Full Name</label>
                            <input type="text" id="edit_name_<?php echo $u['id']; ?>" name="name" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($u['name']); ?>" required autocomplete="name">
                        </div>
                        
                          <div class="mb-3">
                            <label for="edit_password_<?php echo $u['id']; ?>" class="form-label small fw-bold">New Password (Leave blank to keep current)</label>
                            <div class="input-group">
                                <input type="password" id="edit_password_<?php echo $u['id']; ?>" name="new_password" class="form-control bg-light border-0" placeholder="Enter new password if needed" autocomplete="new-password">
                                <button class="btn btn-light border-0 bg-light" type="button" onclick="togglePassword('edit_password_<?php echo $u['id']; ?>', this)">
                                    <i class="fas fa-eye text-muted"></i>
                                </button>
                            </div>
                          </div>
                          
                          <div class="mb-3">
                            <label for="edit_email_<?php echo $u['id']; ?>" class="form-label small fw-bold text-muted">Update Email</label>
                          <input type="email" id="edit_email_<?php echo $u['id']; ?>" name="email" class="form-control bg-light border-0" value="<?php echo htmlspecialchars($u['email']); ?>" required autocomplete="email">
                          </div>
                    
                    
                        <div class="mb-3">
                            <label for="edit_role_<?php echo $u['id']; ?>" class="form-label small fw-bold">Role</label>
                            <select id="edit_role_<?php echo $u['id']; ?>" name="role_id" class="form-select bg-light border-0">
                                <option value="1" <?php if($u['role_id']==1) echo 'selected'; ?>>Admin</option>
                                <option value="2" <?php if($u['role_id']==2) echo 'selected'; ?>>Technician</option>
                                <option value="3" <?php if($u['role_id']==3) echo 'selected'; ?>>Employee</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="submit" name="update_user" class="btn btn-primary px-4">Update Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('sidebarCollapse')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('hidden');
            document.getElementById('content').classList.toggle('expanded');
        });

        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>
</body>
</html>