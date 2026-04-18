<?php
session_start();
require_once '../config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$user_name = $_SESSION['user_name'];
$role_id = $_SESSION['role_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - IT Helpdesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>

    <div class="sidebar d-flex flex-column p-3">
        <h4>IT Helpdesk</h4>
        <hr>
        <ul class="nav nav-pills flex-column mb-auto">
            <li class="nav-item mb-2">
                <a href="#" class="nav-link active"><i class="fas fa-home me-2"></i> Dashboard</a>
            </li>
            <li class="mb-2">
                <a href="tickets.php" class="nav-link text-white"><i class="fas fa-ticket-alt me-2"></i> Tickets</a>
            </li>
            <li class="mb-2">
                <a href="assets.php" class="nav-link text-white"><i class="fas fa-laptop me-2"></i> Assets</a>
            </li>
        </ul>
        <hr>
        <div class="dropdown">
            <a href="../actions/logout.php" class="btn btn-danger w-100">Logout</a>
        </div>
    </div>

    <div class="main-content">
        <header class="d-flex justify-content-between align-items-center mb-4">
            <h2>Welcome, <?php echo htmlspecialchars($user_name); ?>!</h2>
            <span class="badge bg-primary fs-6">Role ID: <?php echo $role_id; ?></span>
        </header>

        <div class="row">
            <div class="col-md-4">
                <div class="card card-stats shadow-sm p-3 mb-4 bg-white rounded">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-ticket-alt fa-2x text-primary me-3"></i>
                        <div>
                            <h6 class="text-muted mb-0">Total Tickets</h6>
                            <h4 class="mb-0">12</h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-stats shadow-sm p-3 mb-4 bg-white rounded" style="border-left-color: #28a745;">
                    <i class="fas fa-check-circle fa-2x text-success me-3"></i>
                    <div>
                        <h6 class="text-muted mb-0">Solved Tickets</h6>
                        <h4 class="mb-0">8</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-stats shadow-sm p-3 mb-4 bg-white rounded" style="border-left-color: #ffc107;">
                    <i class="fas fa-laptop fa-2x text-warning me-3"></i>
                    <div>
                        <h6 class="text-muted mb-0">Total Assets</h6>
                        <h4 class="mb-0">45</h4>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>