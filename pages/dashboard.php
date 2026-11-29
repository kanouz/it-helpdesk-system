<?php
/**
 * IT Helpdesk & Asset Management System
 * Dashboard — Role-Based Overview
 *
 * Roles:  1 = Admin | 2 = Technician | 3 = Employee
 * Styles: ../assets/css/dashboard.css  (separate, clean stylesheet)
 */

require_once '../config/session_guard.php';
require_once '../config/db.php';

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$role_id   = $_SESSION['role_id'];

// ── Initialise all KPI variables ────────────────────────────────
$open_tickets          = 0;
$urgent_tickets        = 0;
$low_stock             = 0;
$total_users           = 0;
$unassigned_tickets    = 0;
$expiring_warranty     = 0;
$correction_requests   = 0;
$total_inventory_value = 0;
$resolved_tickets      = 0;
$total_assets          = 0;
$deployed_assets       = 0;
$in_repair_assets      = 0;
$avg_rating            = 0;
$overdue_tickets       = 0;
$avg_resolution_hours  = 0;

// Chart data arrays
$asset_cat_labels  = []; $asset_cat_values  = [];
$infra_labels      = []; $infra_available   = []; $infra_low_stock = [];
$timeline_labels   = []; $timeline_open     = []; $timeline_resolved = [];
$tech_labels       = []; $tech_resolved     = [];

$recent_tickets = [];

try {
    // ── Admin & Technician shared queries ─────────────────────
    if ($role_id == 1 || $role_id == 2) {
        $total_users        = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
        $unassigned_tickets = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE assigned_to IS NULL AND status IN ('open', 'pending')")->fetchColumn();
        $total_assets       = (int) $pdo->query("SELECT COUNT(*) FROM assets")->fetchColumn();
        $deployed_assets    = (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'Deployed'")->fetchColumn();
        $in_repair_assets   = (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'In Repair'")->fetchColumn();

        $asset_low = (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE quantity <= min_stock_level")->fetchColumn();
        $cons_low  = (int) $pdo->query("SELECT COUNT(*) FROM consumables WHERE quantity <= min_threshold")->fetchColumn();
        $low_stock = $asset_low + $cons_low;

        $expiring_warranty = (int) $pdo->query(
            "SELECT COUNT(*) FROM assets WHERE warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)"
        )->fetchColumn();

        // ── CHART 1: Asset Value by Category (Thin Doughnut) ──
        $asset_cat_data = $pdo->query(
            "SELECT t.name as category_name, SUM(a.purchase_cost) as total_value
             FROM assets a
             JOIN asset_types t ON a.asset_type_id = t.id
             GROUP BY t.name
             ORDER BY total_value DESC
             LIMIT 7"
        )->fetchAll();
        foreach ($asset_cat_data as $row) {
            $asset_cat_labels[] = $row['category_name'];
            $asset_cat_values[] = (float) $row['total_value'];
        }

        // ── CHART 2: Infrastructure Health (Horizontal Bar) ───
        $infra_data = $pdo->query(
            "SELECT
                t.name as category_name,
                SUM(CASE WHEN a.status = 'Available' THEN 1 ELSE 0 END) as available_count,
                SUM(CASE WHEN a.quantity <= a.min_stock_level THEN 1 ELSE 0 END) as low_stock_count
             FROM assets a
             JOIN asset_types t ON a.asset_type_id = t.id
             GROUP BY t.name
             ORDER BY available_count DESC
             LIMIT 6"
        )->fetchAll();
        foreach ($infra_data as $row) {
            $infra_labels[]    = $row['category_name'];
            $infra_available[] = (int) $row['available_count'];
            $infra_low_stock[] = (int) $row['low_stock_count'];
        }

        // ── CHART 3: Ticket Load vs Resolution (Area/Line, 6mo) ──
        $timeline_data = $pdo->query(
            "SELECT
                DATE_FORMAT(created_at, '%b %Y') as month_label,
                COUNT(*) as total_opened,
                SUM(CASE WHEN status IN ('awaiting_feedback','closed') THEN 1 ELSE 0 END) as total_resolved
             FROM tickets
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY DATE_FORMAT(created_at, '%Y-%m') ASC"
        )->fetchAll();
        foreach ($timeline_data as $row) {
            $timeline_labels[]   = $row['month_label'];
            $timeline_open[]     = (int) $row['total_opened'];
            $timeline_resolved[] = (int) $row['total_resolved'];
        }

        // ── CHART 4: Technician Performance (Top Resolvers) ──
        $tech_perf_data = $pdo->query(
            "SELECT u.name, COUNT(t.id) as resolved_count 
             FROM users u 
             JOIN tickets t ON u.id = t.assigned_to 
             WHERE t.status IN ('resolved', 'closed') 
             GROUP BY u.id ORDER BY resolved_count DESC LIMIT 5"
        )->fetchAll();
        foreach ($tech_perf_data as $row) {
            $tech_labels[]   = $row['name'];
            $tech_resolved[] = (int) $row['resolved_count'];
        }
    }

    // ── Admin-only queries ────────────────────────────────────
    if ($role_id == 1) {
        $open_tickets          = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('open', 'pending')")->fetchColumn();
        $urgent_tickets        = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE priority = 'urgent' AND status IN ('open', 'pending')")->fetchColumn();
        $resolved_tickets      = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('resolved', 'awaiting_feedback')")->fetchColumn();
        $correction_requests   = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE category = 'Data Correction' AND status != 'closed'")->fetchColumn();
        $total_inventory_value = (float) ($pdo->query("SELECT COALESCE(SUM(purchase_cost), 0) FROM assets")->fetchColumn());
        $overdue_tickets       = (int) $pdo->query("SELECT COUNT(*) FROM tickets WHERE status IN ('open', 'pending') AND created_at <= DATE_SUB(NOW(), INTERVAL 3 DAY)")->fetchColumn();
        $avg_resolution_hours  = (float) $pdo->query("SELECT COALESCE(AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) / 60, 0) FROM tickets WHERE resolved_at IS NOT NULL AND status IN ('awaiting_feedback', 'closed')")->fetchColumn();
        $avg_resolution_hours  = round($avg_resolution_hours, 1);
        
        // CSAT Score Query
        $avg_rating = (float) $pdo->query("SELECT AVG(rating) FROM tickets WHERE rating IS NOT NULL")->fetchColumn();
        $avg_rating = round($avg_rating, 1);

        $recent_tickets = $pdo->query(
            "SELECT t.*, u.name as creator_name
             FROM tickets t
             LEFT JOIN users u ON t.created_by = u.id
             ORDER BY t.created_at DESC LIMIT 5"
        )->fetchAll();

    // ── Technician-only queries ───────────────────────────────
    } elseif ($role_id == 2) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status IN ('open', 'pending')");
        $stmt->execute([$user_id]);
        $open_tickets = (int) $stmt->fetchColumn();

        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND priority = 'urgent' AND status IN ('open', 'pending')");
        $stmt2->execute([$user_id]);
        $urgent_tickets = (int) $stmt2->fetchColumn();

        $stmt_overdue = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status IN ('open', 'pending') AND created_at <= DATE_SUB(NOW(), INTERVAL 3 DAY)");
        $stmt_overdue->execute([$user_id]);
        $overdue_tickets = (int) $stmt_overdue->fetchColumn();

        $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'awaiting_feedback'");
        $stmt3->execute([$user_id]);
        $resolved_tickets = (int) $stmt3->fetchColumn();

        $stmt4 = $pdo->prepare("SELECT * FROM tickets WHERE assigned_to = ? ORDER BY created_at DESC LIMIT 5");
        $stmt4->execute([$user_id]);
        $recent_tickets = $stmt4->fetchAll();

    // ── Employee-only queries ─────────────────────────────────
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ? AND status IN ('open', 'pending')");
        $stmt->execute([$user_id]);
        $open_tickets = (int) $stmt->fetchColumn();

        $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ? AND status = 'awaiting_feedback'");
        $stmt2->execute([$user_id]);
        $urgent_tickets = (int) $stmt2->fetchColumn();

        $stmt_overdue = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_by = ? AND status IN ('open', 'pending') AND created_at <= DATE_SUB(NOW(), INTERVAL 3 DAY)");
        $stmt_overdue->execute([$user_id]);
        $overdue_tickets = (int) $stmt_overdue->fetchColumn();

        $stmt3 = $pdo->prepare("SELECT * FROM tickets WHERE created_by = ? ORDER BY created_at DESC LIMIT 5");
        $stmt3->execute([$user_id]);
        $recent_tickets = $stmt3->fetchAll();

        // Count assets assigned to this specific employee
        $stmt4 = $pdo->prepare("SELECT COUNT(*) FROM assets WHERE assigned_to = ?");
        $stmt4->execute([$user_id]);
        $total_assets = (int) $stmt4->fetchColumn();
    }

} catch (PDOException $e) {
    error_log('Dashboard PDO Error: ' . $e->getMessage());
}

// ── Role metadata ────────────────────────────────────────────
$role_meta = [
    1 => ['label' => 'Administrator', 'class' => 'role-admin',    'icon' => 'fa-crown'],
    2 => ['label' => 'Technician',    'class' => 'role-tech',     'icon' => 'fa-wrench'],
    3 => ['label' => 'Employee',      'class' => 'role-employee', 'icon' => 'fa-user'],
];
$rm = $role_meta[$role_id] ?? $role_meta[3];

$hour          = (int) date('H');
$greeting_word = $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening');
$first_name    = htmlspecialchars(explode(' ', trim($user_name))[0]);

$page_title = "Dashboard — IT Helpdesk";
$extra_css = '
    <link rel="stylesheet" href="../assets/css/dashboardd.css">
    <link rel="stylesheet" href="../assets/css/print.css" media="print">
    <style>
        .kpi-card { padding: 1rem; }
        .kpi-value { font-size: 1.5rem; }
        .chart-card { padding: 1rem; }
    </style>';

include '../includes/header.php';
?>

        <div class="page-body">

            <!-- ══ PAGE HEADER ════════════════════════════════ -->
            <div class="page-header">
                <div class="page-header-left">
                    <!-- Screen greeting (hidden on print) -->
                    <?php if ($role_id == 3): ?>
                        <h1 class="page-greeting d-print-none">
                            Good <?php echo $greeting_word; ?>, <?php echo $first_name; ?> 👋
                        </h1>
                    <?php else: ?>
                                    <h1 class="page-greeting d-print-none fw-bold"><?php echo $role_id == 2 ? 'Technician Work Queue' : 'IT Operations Dashboard'; ?></h1>
                    <?php endif; ?>
                    <!-- Print-only title (hidden on screen) -->
                    <h1 class="d-none d-print-block fw-bold" style="font-size:1.25rem;color:#0f172a;margin:0;">
                        IT Operations Report
                        <small style="font-size:0.75rem;font-weight:500;color:#64748b;display:block;">
                            Generated on <?php echo date('l, F j, Y \a\t H:i'); ?> by <?php echo htmlspecialchars($user_name); ?>
                        </small>
                    </h1>
                    <p class="page-subtitle">
                        <?php echo $role_id == 2 ? 'Your assigned support workload for ' : 'IT operations overview for '; ?><?php echo date('l, F j, Y'); ?>.
                    </p>
                </div>
                <div class="page-header-right d-print-none">
                    <button data-action="export-pdf"
                            class="btn btn-white shadow-sm border rounded-pill px-3 me-2 d-print-none">
                        <i class="fas fa-file-pdf text-danger me-2"></i>Export PDF
                    </button>
                    <span class="role-badge <?php echo $rm['class']; ?>">
                        <i class="fas <?php echo $rm['icon']; ?>"></i>
                        <?php echo $rm['label']; ?>
                    </span>
                    <span class="date-chip"><?php echo date('H:i'); ?> &nbsp;·&nbsp; <?php echo date('d M Y'); ?></span>
                </div>
            </div>

            <!-- ══ KPI CARDS ══════════════════════════════════ -->
            <p class="section-label">Key Performance Indicators</p>
            <div class="kpi-grid">

                <!-- Open Tickets -->
                <a href="tickets.php?filter=open_pending<?php echo $role_id == 2 ? '&amp;scope=assigned' : ''; ?>" class="kpi-card kpi-blue">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-folder-open"></i></div>
                        <span class="kpi-trend kpi-trend-neu"><?php echo $role_id == 2 ? 'Assigned' : 'Active'; ?></span>
                    </div>
                    <div class="kpi-value"><?php echo number_format($open_tickets); ?></div>
                    <div class="kpi-label"><?php echo $role_id == 3 ? 'My Active Tickets' : ($role_id == 2 ? 'My Assigned Tickets' : 'Active Tickets'); ?></div>
                </a>

                <!-- Urgent Cases / Resolved (role-sensitive second card) -->
                <?php if ($role_id == 3): ?>
                <a href="tickets.php?filter=awaiting_feedback" class="kpi-card kpi-green">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-check-circle"></i></div>
                        <span class="kpi-trend kpi-trend-neu">Action needed</span>
                    </div>
                    <div class="kpi-value"><?php echo number_format($urgent_tickets); ?></div>
                    <div class="kpi-label">Awaiting Your Review</div>
                </a>

                <!-- My Equipment Card — Personal inventory for the employee -->
                <a href="my_workspace.php" class="kpi-card kpi-violet">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-laptop"></i></div>
                        <span class="kpi-trend kpi-trend-neu">Assigned</span>
                    </div>
                    <div class="kpi-value"><?php echo number_format($total_assets); ?></div>
                    <div class="kpi-label">My Equipment</div>
                </a>
                <a href="tickets.php?filter=overdue" class="kpi-card kpi-amber">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-hourglass-half"></i></div>
                        <?php if ($overdue_tickets > 0): ?>
                            <span class="kpi-trend kpi-trend-down">Follow up</span>
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend-up">On track</span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($overdue_tickets); ?></div>
                    <div class="kpi-label">My Active Requests Older Than 3 Days</div>
                </a>
                <?php else: ?>
                <a href="tickets.php?filter=open_pending&amp;priority=urgent<?php echo $role_id == 2 ? '&amp;scope=assigned' : ''; ?>" class="kpi-card kpi-red">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-fire-alt"></i></div>
                        <?php if ($urgent_tickets > 0): ?>
                            <span class="kpi-trend kpi-trend-down">Action Needed</span>
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend-up">All Clear</span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($urgent_tickets); ?></div>
                    <div class="kpi-label">Urgent Cases</div>
                </a>
                <?php if ($role_id == 2): ?>
                <a href="tickets.php?filter=overdue&amp;scope=assigned" class="kpi-card kpi-rose">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-clock"></i></div>
                        <?php if ($overdue_tickets > 0): ?>
                            <span class="kpi-trend kpi-trend-down">Needs attention</span>
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend-up">On track</span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($overdue_tickets); ?></div>
                    <div class="kpi-label">My Tickets Older Than 3 Days</div>
                </a>
                <?php endif; ?>
                <?php endif; ?>

                <?php if ($role_id == 1 || $role_id == 2): ?>

                <!-- Low Stock Alert -->
                <a href="stock_alerts.php" class="kpi-card kpi-amber">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-boxes-stacked"></i></div>
                        <?php if ($low_stock > 0): ?>
                            <span class="kpi-trend kpi-trend-down">Reorder</span>
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend-up">OK</span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($low_stock); ?></div>
                    <div class="kpi-label">Low Stock Items</div>
                </a>

                <!-- Warranty Alert -->
                <a href="assets.php?filter=expiring" class="kpi-card kpi-sky">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-shield-halved"></i></div>
                        <?php if ($expiring_warranty > 0): ?>
                            <span class="kpi-trend kpi-trend-down">Expiring</span>
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend-up">All Valid</span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($expiring_warranty); ?></div>
                    <div class="kpi-label">Warranty Alerts <small style="font-size:0.6rem;opacity:.7">(30d)</small></div>
                </a>

                <!-- Total Assets -->
                <a href="assets.php" class="kpi-card kpi-violet">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-server"></i></div>
                        <span class="kpi-trend kpi-trend-neu"><?php echo $deployed_assets; ?> deployed</span>
                    </div>
                    <div class="kpi-value"><?php echo number_format($total_assets); ?></div>
                    <div class="kpi-label">Total IT Assets</div>
                </a>

                <!-- Unassigned Tickets -->
                <?php if ($role_id == 1): ?>
                <a href="tickets.php?filter=unassigned" class="kpi-card kpi-rose">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-circle-question"></i></div>
                        <?php if ($unassigned_tickets > 0): ?>
                            <span class="kpi-trend kpi-trend-down">Assign</span>
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend-up">None</span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($unassigned_tickets); ?></div>
                    <div class="kpi-label">Unassigned Tickets</div>
                </a>
                <a href="tickets.php?filter=overdue" class="kpi-card kpi-red">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-clock"></i></div>
                        <?php if ($overdue_tickets > 0): ?>
                            <span class="kpi-trend kpi-trend-down">Needs attention</span>
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend-up">On track</span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($overdue_tickets); ?></div>
                    <div class="kpi-label">Active Tickets Older Than 3 Days</div>
                </a>

                <!-- Total Users -->
                <a href="users.php" class="kpi-card kpi-teal">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-users"></i></div>
                        <span class="kpi-trend kpi-trend-neu">Active</span>
                    </div>
                    <div class="kpi-value"><?php echo number_format($total_users); ?></div>
                    <div class="kpi-label">System Users</div>
                </a>
                <?php endif; ?>

                <?php if ($role_id == 1): ?>
                <!-- CSAT Score -->
                <div class="kpi-card kpi-amber kpi-card-static">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-star"></i></div>
                        <span class="kpi-trend kpi-trend-up">CSAT Score</span>
                    </div>
                    <div class="kpi-value"><?php echo $avg_rating; ?> / 5</div>
                    <div class="kpi-label">Customer Satisfaction</div>
                </div>
                <?php endif; ?>

                <?php endif; ?>

                <?php if ($role_id == 1): ?>

                <!-- Data Correction Requests -->
                <a href="tickets.php?filter=all&amp;category=<?php echo urlencode('Data Correction'); ?>" class="kpi-card kpi-slate">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-database"></i></div>
                        <?php if ($correction_requests > 0): ?>
                            <span class="kpi-trend kpi-trend-down">Pending</span>
                        <?php else: ?>
                            <span class="kpi-trend kpi-trend-up">Clear</span>
                        <?php endif; ?>
                    </div>
                    <div class="kpi-value"><?php echo number_format($correction_requests); ?></div>
                    <div class="kpi-label">Unclosed Correction Requests</div>
                </a>

                <div class="kpi-card kpi-sky kpi-card-static">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-stopwatch"></i></div>
                        <span class="kpi-trend kpi-trend-neu">Resolved tickets</span>
                    </div>
                    <div class="kpi-value"><?php echo number_format($avg_resolution_hours, 1); ?> h</div>
                    <div class="kpi-label">Average Time to Resolution</div>
                </div>

                <!-- Total Asset Value (non-link) -->
                <div class="kpi-card kpi-green kpi-card-static">
                    <div class="kpi-top">
                        <div class="kpi-icon-wrap"><i class="fas fa-coins"></i></div>
                        <span class="kpi-trend kpi-trend-neu">Portfolio</span>
                    </div>
                    <div class="kpi-value money"><?php echo number_format($total_inventory_value, 2); ?> DH</div>
                    <div class="kpi-label">Total Asset Value</div>
                </div>

                <?php endif; ?>
            </div><!-- /kpi-grid -->


            <!-- ══ GLOBAL ANALYTICS (Admin only) ══════════════ -->
            <?php if ($role_id == 1): ?>
            <p class="section-label">Analytics &amp; Infrastructure Intelligence</p>

            <div class="row g-3 charts-section">

                <!-- Chart 1: Asset Value by Category — Thin Doughnut -->
                <div class="col-xl-4 col-lg-5 col-12">
                    <div class="chart-card">
                        <div class="chart-header">
                            <div class="chart-title-group">
                                <div class="chart-icon-pill cip-blue"><i class="fas fa-chart-pie"></i></div>
                                <div>
                                    <div class="chart-title">Asset Budget Allocation</div>
                                    <div class="chart-subtitle">Purchase cost by equipment category</div>
                                </div>
                            </div>
                            <span class="chart-meta-badge">Financial</span>
                        </div>
                        <div class="chart-canvas-wrap">
                            <canvas id="assetValueChart"></canvas>
                        </div>
                        <div class="chart-summary-bar">
                            <div class="csb-item">
                                <span class="csb-value"><?php echo number_format($total_inventory_value / 1000, 1); ?>K</span>
                                <span class="csb-label">Total DH</span>
                            </div>
                            <div class="csb-item">
                                <span class="csb-value"><?php echo count($asset_cat_labels); ?></span>
                                <span class="csb-label">Categories</span>
                            </div>
                            <div class="csb-item">
                                <span class="csb-value"><?php echo number_format($total_assets); ?></span>
                                <span class="csb-label">Assets</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart 2: Infrastructure Health — Horizontal Bar -->
                <div class="col-xl-4 col-lg-7 col-12">
                    <div class="chart-card">
                        <div class="chart-header">
                            <div class="chart-title-group">
                                <div class="chart-icon-pill cip-green"><i class="fas fa-heartbeat"></i></div>
                                <div>
                                    <div class="chart-title">Infrastructure Health</div>
                                    <div class="chart-subtitle">Available assets vs low stock by category</div>
                                </div>
                            </div>
                            <span class="chart-meta-badge">Operational</span>
                        </div>
                        <div class="chart-canvas-wrap">
                            <canvas id="infraHealthChart"></canvas>
                        </div>
                        <div class="chart-summary-bar">
                            <div class="csb-item">
                                <span class="csb-value" style="color:var(--green)"><?php echo number_format($deployed_assets); ?></span>
                                <span class="csb-label">Deployed</span>
                            </div>
                            <div class="csb-item">
                                <span class="csb-value" style="color:var(--amber)"><?php echo number_format($in_repair_assets); ?></span>
                                <span class="csb-label">In Repair</span>
                            </div>
                            <div class="csb-item">
                                <span class="csb-value" style="color:var(--red)"><?php echo number_format($low_stock); ?></span>
                                <span class="csb-label">Low Stock</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart 3: Ticket Throughput — Smooth Area / Line -->
                <div class="col-xl-4 col-12">
                    <div class="chart-card">
                        <div class="chart-header">
                            <div class="chart-title-group">
                                <div class="chart-icon-pill cip-violet"><i class="fas fa-wave-square"></i></div>
                                <div>
                                    <div class="chart-title">Ticket Throughput</div>
                                    <div class="chart-subtitle">Open load vs resolution rate · 6 months</div>
                                </div>
                            </div>
                            <span class="chart-meta-badge">Trend</span>
                        </div>
                        <div class="chart-canvas-wrap">
                            <canvas id="ticketTimelineChart"></canvas>
                        </div>
                        <div class="chart-summary-bar">
                            <div class="csb-item">
                                <span class="csb-value" style="color:var(--blue)"><?php echo array_sum($timeline_open); ?></span>
                                <span class="csb-label">Opened</span>
                            </div>
                            <div class="csb-item">
                                <span class="csb-value" style="color:var(--green)"><?php echo array_sum($timeline_resolved); ?></span>
                                <span class="csb-label">Resolved</span>
                            </div>
                            <?php
                                $t_open = array_sum($timeline_open);
                                $t_res  = array_sum($timeline_resolved);
                                $rate   = $t_open > 0 ? round(($t_res / $t_open) * 100) : 0;
                            ?>
                            <div class="csb-item">
                                <span class="csb-value" style="color:var(--violet)"><?php echo $rate; ?>%</span>
                                <span class="csb-label">Resolution Rate</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart 4: Tech Performance -->
                <div class="col-xl-4 col-12">
                    <div class="chart-card">
                        <div class="chart-header">
                            <div class="chart-title-group">
                                <div class="chart-icon-pill cip-amber"><i class="fas fa-medal"></i></div>
                                <div>
                                    <div class="chart-title">Top Technicians</div>
                                    <div class="chart-subtitle">Resolved tickets per person</div>
                                </div>
                            </div>
                        </div>
                        <div class="chart-canvas-wrap">
                            <canvas id="techPerformanceChart"></canvas>
                        </div>
                    </div>
                </div>

            </div><!-- /charts row -->
            <?php endif; ?>


            <!-- ══ RECENT ACTIVITY LOG ═════════════════════════ -->
            <p class="section-label">Recent Activity</p>
            <div class="activity-card activity-section">
                <div class="activity-card-header">
                    <h5 class="activity-card-title">
                        <i class="fas fa-clock-rotate-left me-2" style="color:var(--slate-400);font-size:.875rem;"></i>
                        Activity Log
                    </h5>
                    <div class="activity-card-actions">
                        <span class="live-pill"><span class="live-dot"></span>Live</span>
                        <a href="tickets.php?filter=<?php echo $role_id == 2 ? 'open_pending&amp;scope=assigned' : 'all'; ?>" class="view-all-link">View all →</a>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="activity-table">
                        <thead>
                            <tr>
                                <th>Ticket</th>
                                <th>Subject &amp; Category</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recent_tickets)): ?>
                            <tr>
                                <td colspan="5" style="padding:0;">
                                    <div class="empty-state">
                                        <div class="empty-icon-ring">
                                            <i class="fas fa-check-double"></i>
                                        </div>
                                        <p class="empty-state-title">All caught up!</p>
                                        <p class="empty-state-sub">No pending tickets at the moment. The queue is clear — great work.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_tickets as $ticket):
                                $statusPill = match($ticket['status']) {
                                    'open'     => 'pill-open',
                                    'resolved' => 'pill-resolved',
                                    'awaiting_feedback' => 'pill-resolved',
                                    'pending'  => 'pill-pending',
                                    'closed'   => 'pill-closed',
                                    default    => 'pill-closed',
                                };
                                $priorityPill = match($ticket['priority'] ?? 'normal') {
                                    'urgent' => 'pill-urgent',
                                    'high'   => 'pill-high',
                                    default  => 'pill-normal',
                                };
                            ?>
                            <tr>
                                <td>
                                    <span class="ticket-id">#<?php echo (int) $ticket['id']; ?></span>
                                </td>
                                <td>
                                    <span class="ticket-title"><?php echo htmlspecialchars($ticket['title']); ?></span>
                                    <?php if (!empty($ticket['category'])): ?>
                                        <span class="ticket-category-tag">
                                            <i class="fas fa-tag" style="font-size:.5rem;margin-right:2px;"></i>
                                            <?php echo htmlspecialchars($ticket['category']); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="pill <?php echo $priorityPill; ?>">
                                        <span class="pill-dot"></span>
                                        <?php echo ucfirst(htmlspecialchars($ticket['priority'] ?? 'normal')); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="pill <?php echo $statusPill; ?>">
                                        <span class="pill-dot"></span>
                                        <?php echo $ticket['status'] === 'awaiting_feedback' ? 'Awaiting Feedback' : ucfirst(htmlspecialchars($ticket['status'])); ?>
                                    </span>
                                </td>
                                <td class="ticket-date">
                                    <?php echo date('d M Y', strtotime($ticket['created_at'])); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div><!-- /activity-card -->

        </div><!-- /page-body -->
    </div><!-- /main-content -->
</div><!-- /d-flex -->

<!-- ══ QUICK ACTIONS FAB ═══════════════════════════════ -->
<div class="fab-wrapper d-print-none">
    <input type="checkbox" id="fab-checkbox" class="fab-checkbox">
    <label class="fab-button shadow-lg" for="fab-checkbox">
        <i class="fas fa-plus"></i>
    </label>
    <div class="fab-menu">
        <a href="create_ticket.php" class="fab-item" data-label="New Ticket">
            <i class="fas fa-ticket-alt"></i>
        </a>
        <?php if ($role_id == 1 || $role_id == 2): ?>
        <a href="assets.php" class="fab-item" data-label="Add Asset" data-bs-toggle="modal" data-bs-target="#addAssetModal">
            <i class="fas fa-laptop"></i>
        </a>
        <a href="consumables.php" class="fab-item" data-label="Inventory">
            <i class="fas fa-boxes"></i>
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($role_id == 1 || $role_id == 2) include 'add_asset_modal.php'; ?>

<?php 
ob_start(); // Capture custom scripts
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="../assets/js/print-helper.js"></script>
<script>
<?php if ($role_id == 1 || $role_id == 2): ?>
/* ══════════════════════════════════════════════════════════════
   Chart.js — Global Config & Advanced Charts
   Three distinct chart types, all production-ready.
   ══════════════════════════════════════════════════════════════ */

Chart.defaults.font.family  = "'Figtree', system-ui, sans-serif";
Chart.defaults.font.size    = 12;
Chart.defaults.color        = '#94a3b8';
Chart.defaults.animation    = { duration: 700, easing: 'easeOutQuart' };

/* Shared design palette (mirrors CSS custom properties) */
const C = {
    blue:    '#3b82f6', blueMid: '#60a5fa',
    green:   '#10b981', greenM:  '#a7f3d0',
    amber:   '#f59e0b', red:     '#ef4444',
    violet:  '#7c3aed', teal:    '#14b8a6',
    sky:     '#0ea5e9', rose:    '#f43f5e',
    slate5:  '#64748b', slate4:  '#94a3b8',
    slate2:  '#e2e8f0', slate1:  '#f1f5f9',
    white:   '#ffffff',
};

/* Shared tooltip style */
const TOOLTIP = {
    backgroundColor: '#1e293b',
    titleColor:      '#f1f5f9',
    bodyColor:       '#94a3b8',
    padding:         { top: 10, right: 14, bottom: 10, left: 14 },
    cornerRadius:    10,
    displayColors:   true,
    boxWidth:        8, boxHeight: 8, boxPadding: 4,
    borderColor:     '#334155', borderWidth: 1,
};

/* ── Chart 1: Asset Value by Category — Thin Elegant Doughnut ── */
(function () {
    const labels = <?php echo json_encode($asset_cat_labels); ?>;
    const values = <?php echo json_encode($asset_cat_values); ?>;
    if (!labels.length) return;

    const colors = [C.blue, C.teal, C.violet, C.amber, C.rose, C.green, C.sky];
    const total  = values.reduce((a, b) => a + b, 0);

    new Chart(document.getElementById('assetValueChart'), {
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data:             values,
                backgroundColor:  colors,
                borderColor:      C.white,
                borderWidth:      3,
                hoverBorderWidth: 3,
                hoverOffset:      12,
            }]
        },
        options: {
            responsive:          true,
            maintainAspectRatio: false,
            cutout:              '78%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 14, usePointStyle: true,
                        pointStyle: 'circle', pointStyleWidth: 8,
                        font: { size: 11, weight: '600' }, color: C.slate5,
                        generateLabels(chart) {
                            return chart.data.labels.map((lbl, i) => ({
                                text:        `${lbl} — ${total ? ((values[i]/total)*100).toFixed(1) : 0}%`,
                                fillStyle:   colors[i % colors.length],
                                strokeStyle: colors[i % colors.length],
                                hidden: false, index: i,
                            }));
                        }
                    }
                },
                tooltip: {
                    ...TOOLTIP,
                    callbacks: {
                        label: ctx => {
                            const pct = total ? ((ctx.parsed/total)*100).toFixed(1) : 0;
                            return `  ${Number(ctx.parsed).toLocaleString('fr-MA')} DH  (${pct}%)`;
                        }
                    }
                }
            }
        }
    });
})();

/* ── Chart 2: Infrastructure Health — Rounded Horizontal Bar ─── */
(function () {
    const labels    = <?php echo json_encode($infra_labels); ?>;
    const available = <?php echo json_encode($infra_available); ?>;
    const lowStock  = <?php echo json_encode($infra_low_stock); ?>;
    if (!labels.length) return;

    new Chart(document.getElementById('infraHealthChart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label:           'Available',
                    data:            available,
                    backgroundColor: C.green,
                    borderRadius:    { topRight: 6, bottomRight: 6 },
                    borderSkipped:   'left',
                    barThickness:    13,
                },
                {
                    label:           'Low Stock',
                    data:            lowStock,
                    backgroundColor: C.amber,
                    borderRadius:    { topRight: 6, bottomRight: 6 },
                    borderSkipped:   'left',
                    barThickness:    13,
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            indexAxis: 'y',
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 11 }, color: C.slate4 },
                    grid: { color: C.slate1 },
                    border: { display: false },
                },
                y: {
                    ticks: { font: { size: 11, weight: '500' }, color: C.slate5 },
                    grid: { display: false }, border: { display: false },
                }
            },
            plugins: {
                legend: {
                    position: 'top', align: 'end',
                    labels: {
                        usePointStyle: true, pointStyle: 'rectRounded',
                        pointStyleWidth: 12,
                        font: { size: 11, weight: '600' }, color: C.slate5, padding: 16,
                    }
                },
                tooltip: {
                    ...TOOLTIP,
                    callbacks: {
                        label: ctx => `  ${ctx.dataset.label}: ${ctx.parsed.x} unit${ctx.parsed.x !== 1 ? 's' : ''}`
                    }
                }
            }
        }
    });
})();

/* ── Chart 3: Ticket Throughput — Smooth Filled Area / Line ──── */
(function () {
    const labels   = <?php echo json_encode($timeline_labels); ?>;
    const opened   = <?php echo json_encode($timeline_open); ?>;
    const resolved = <?php echo json_encode($timeline_resolved); ?>;
    if (!labels.length) return;

    const canvas = document.getElementById('ticketTimelineChart');
    const ctx    = canvas.getContext('2d');

    const gradBlue  = ctx.createLinearGradient(0, 0, 0, 260);
    gradBlue.addColorStop(0, 'rgba(59, 130, 246, 0.28)');
    gradBlue.addColorStop(1, 'rgba(59, 130, 246, 0.00)');

    const gradGreen = ctx.createLinearGradient(0, 0, 0, 260);
    gradGreen.addColorStop(0, 'rgba(16, 185, 129, 0.22)');
    gradGreen.addColorStop(1, 'rgba(16, 185, 129, 0.00)');

    new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label:                'Opened',
                    data:                 opened,
                    borderColor:          C.blue,
                    backgroundColor:      gradBlue,
                    borderWidth:          2.5,
                    pointRadius:          4,
                    pointBackgroundColor: C.blue,
                    pointBorderColor:     C.white,
                    pointBorderWidth:     2,
                    pointHoverRadius:     7,
                    fill: true, tension: 0.42,
                },
                {
                    label:                'Resolved',
                    data:                 resolved,
                    borderColor:          C.green,
                    backgroundColor:      gradGreen,
                    borderWidth:          2.5,
                    pointRadius:          4,
                    pointBackgroundColor: C.green,
                    pointBorderColor:     C.white,
                    pointBorderWidth:     2,
                    pointHoverRadius:     7,
                    fill: true, tension: 0.42,
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 11 }, color: C.slate4 },
                    grid: { color: C.slate1 }, border: { display: false },
                },
                x: {
                    ticks: { font: { size: 11 }, color: C.slate5 },
                    grid: { display: false }, border: { display: false },
                }
            },
            plugins: {
                legend: {
                    position: 'top', align: 'end',
                    labels: {
                        usePointStyle: true, pointStyle: 'circle',
                        pointStyleWidth: 8,
                        font: { size: 11, weight: '600' }, color: C.slate5, padding: 16,
                    }
                },
                tooltip: {
                    ...TOOLTIP,
                    callbacks: {
                        label: ctx => `  ${ctx.dataset.label}: ${ctx.parsed.y} ticket${ctx.parsed.y !== 1 ? 's' : ''}`
                    }
                }
            }
        }
    });
})();

/* ── Chart 4: Tech Performance — Horizontal Bar ──── */
(function () {
    const labels = <?php echo json_encode($tech_labels); ?>;
    const values = <?php echo json_encode($tech_resolved); ?>;
    if (!labels.length) return;

    new Chart(document.getElementById('techPerformanceChart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Resolved',
                data: values,
                backgroundColor: C.amber,
                borderRadius: 5,
                barThickness: 15
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true, maintainAspectRatio: false,
            scales: {
                x: { display: false },
                y: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { color: C.slate5, font: { weight: '600' } }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...TOOLTIP,
                    callbacks: {
                        label: ctx => ` ${ctx.parsed.x} tickets resolved`
                    }
                }
            }
        }
    });
})();

<?php endif; ?>
</script>
<?php 
$extra_js = ob_get_clean(); 
?>

<!-- Print-only footer — hidden on screen -->
<div class="print-footer d-none" style="display:none;">
    IT Helpdesk &amp; Asset Management System &nbsp;·&nbsp;
    Confidential &nbsp;·&nbsp; <?php echo date('Y'); ?>
</div>

<?php include '../includes/footer.php'; ?>