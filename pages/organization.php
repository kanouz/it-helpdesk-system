<?php
require_once '../config/session_guard.php';
require_once '../config/db.php';

// Access Control: Only Admins
if ($_SESSION['role_id'] != 1) {
    header("Location: dashboard.php");
    exit();
}

// Fetch Departments
$deps = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();

// Fetch Locations with Department Name
$locs = $pdo->query("SELECT l.*, d.name as dep_name 
                     FROM locations l 
                     LEFT JOIN departments d ON l.department_id = d.id 
                     ORDER BY l.name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Company Setup - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        .status-pill { font-size: 0.75rem; padding: 0.3rem 0.8rem; border-radius: 50px; }
        .stock-alert { border-left: 4px solid #dc3545; background-color: #fff5f5; }
    </style>
</head>
<body class="bg-light">

<div id="wrapper">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content" id="content">
        <?php include '../includes/navbar.php'; ?>
        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4"></div>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="fw-bold text-dark">Company Setup</h4>
            </div>

            <?php if(isset($_GET['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
                    <i class="fas fa-check-circle me-2"></i> <?php echo htmlspecialchars($_GET['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if(isset($_GET['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i> <?php echo htmlspecialchars($_GET['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

<div class="row">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between">
                <h6 class="fw-bold mb-0">Departments</h6>
                <button class="btn btn-sm btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#addDepModal">+</button>
            </div>
            <div class="card-body p-0">
                <table class="table small">
                    <thead class="bg-light"><tr><th>Name</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach($deps as $d): ?>
                        <tr>
                            <td class="ps-3"><?php echo htmlspecialchars($d['name']); ?></td>
                            <td class="text-end">
                                <button class="btn btn-link btn-sm text-primary p-0 me-2" data-bs-toggle="modal" data-bs-target="#editDepModal<?php echo $d['id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="../actions/process_organization.php?action=delete_department&id=<?php echo $d['id']; ?>" class="btn btn-link btn-sm text-danger" onclick="return confirm('Delete this department?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Edit Department Modal -->
                        <div class="modal fade" id="editDepModal<?php echo $d['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-sm modal-dialog-centered">
                                <form action="../actions/process_organization.php" method="POST" class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-0">
                                        <h6 class="fw-bold mb-0">Edit Department</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body py-0">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="dept_id" value="<?php echo $d['id']; ?>">
                                        <div class="mb-3">
                                            <label for="edit_dept_name_<?php echo $d['id']; ?>" class="form-label small">Name</label>
                                            <input type="text" id="edit_dept_name_<?php echo $d['id']; ?>" name="name" class="form-control" value="<?php echo htmlspecialchars($d['name']); ?>" required autocomplete="off">
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0">
                                        <button type="submit" name="update_department" class="btn btn-primary btn-sm w-100">Update</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 py-3 d-flex justify-content-between">
                <h6 class="fw-bold mb-0">Locations & Branches</h6>
                <button class="btn btn-sm btn-primary rounded-pill" data-bs-toggle="modal" data-bs-target="#addLocModal">+</button>
            </div>
            <div class="card-body p-0">
                <table class="table small">
                    <thead class="bg-light"><tr><th>Location</th><th>Department</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach($locs as $l): ?>
                        <tr>
                            <td class="ps-3 fw-bold"><?php echo htmlspecialchars($l['name']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($l['dep_name'] ?? 'General'); ?></span></td>
                            <td class="text-end">
                                <button class="btn btn-link btn-sm text-primary p-0 me-2" data-bs-toggle="modal" data-bs-target="#editLocModal<?php echo $l['id']; ?>">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="../actions/process_organization.php?action=delete_location&id=<?php echo $l['id']; ?>" class="btn btn-link btn-sm text-danger" onclick="return confirm('Delete this location?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Edit Location Modal -->
                        <div class="modal fade" id="editLocModal<?php echo $l['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <form action="../actions/process_organization.php" method="POST" class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-0">
                                        <h6 class="fw-bold mb-0">Edit Location</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="location_id" value="<?php echo $l['id']; ?>">
                                        <div class="mb-3">
                                            <label for="edit_loc_name_<?php echo $l['id']; ?>" class="form-label small">Location Name</label>
                                            <input type="text" id="edit_loc_name_<?php echo $l['id']; ?>" name="name" class="form-control" value="<?php echo htmlspecialchars($l['name']); ?>" required autocomplete="off">
                                        </div>
                                        <div class="mb-3">
                                            <label for="edit_loc_dept_<?php echo $l['id']; ?>" class="form-label small">Link to Department</label>
                                            <select id="edit_loc_dept_<?php echo $l['id']; ?>" name="department_id" class="form-select">
                                                <option value="">General</option>
                                                <?php foreach($deps as $dept_opt): ?>
                                                    <option value="<?php echo $dept_opt['id']; ?>" <?php echo ($l['department_id'] == $dept_opt['id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($dept_opt['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-0">
                                        <button type="submit" name="update_location" class="btn btn-primary btn-sm px-4">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Add Department -->
<div class="modal fade" id="addDepModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="../actions/process_organization.php" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Department</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <label for="add_dept_name" class="form-label">Department Name</label>
                <input type="text" id="add_dept_name" name="name" class="form-control" required autocomplete="off">
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_department" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Add Location -->
<div class="modal fade" id="addLocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="../actions/process_organization.php" method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">New Location</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="mb-3">
                    <label for="add_loc_name" class="form-label">Location Name</label>
                    <input type="text" id="add_loc_name" name="name" class="form-control" required autocomplete="off">
                </div>
                <div class="mb-3">
                    <label for="add_loc_dept" class="form-label">Linked Department</label>
                    <select id="add_loc_dept" name="department_id" class="form-select">
                        <option value="">General</option>
                        <?php foreach($deps as $d): ?>
                            <option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_location" class="btn btn-primary">Save</button>
            </div>
        </form>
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