<?php
session_start();
require_once '../config/db.php';

// جلب المستهلكات
$stmt = $pdo->query("SELECT * FROM consumables ORDER BY name ASC");
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Consommables - IT Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <style>
        /* التنسيقات الخاصة بالمستهلكات */
        .status-pill { font-size: 0.75rem; padding: 0.3rem 0.8rem; border-radius: 50px; }
        .low-stock-row { border-left: 4px solid #dc3545 !important; background-color: #fff5f5; }
        .qty-input { width: 60px !important; text-align: center; border-radius: 8px; }
        .main-content { transition: all 0.3s; }
    </style>
</head>
<body class="bg-light">

<div class="d-flex" id="wrapper">
    <?php include '../includes/sidebar.php'; ?>

    <div class="main-content w-100">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-0 text-dark">Stock des Consommables</h4>
                    <p class="text-muted small">Gestion des toners, câbles et petits matériels</p>
                </div>
                <button class="btn btn-primary rounded-3 shadow-sm px-4" data-bs-toggle="modal" data-bs-target="#addConsumableModal">
                    <i class="fas fa-plus me-2"></i>Nouveau Article
                </button>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small text-uppercase">
                                <tr>
                                    <th class="ps-4 py-3">Désignation</th>
                                    <th>Quantité Actuelle</th>
                                    <th>Ajustement Rapide (+ / -)</th>
                                    <th class="text-end pe-4">Historique</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): 
                                    $is_low = ($item['quantity'] <= $item['min_threshold']);
                                ?>
                                <tr class="<?php echo $is_low ? 'low-stock-row' : ''; ?>">
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <small class="text-muted">Unité: <span class="badge bg-light text-dark border-0"><?php echo $item['unit']; ?></span></small>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $is_low ? 'bg-danger' : 'bg-success'; ?> rounded-pill px-3 shadow-sm">
                                            <?php echo $item['quantity']; ?>
                                        </span>
                                        <?php if($is_low): ?>
                                            <i class="fas fa-exclamation-triangle text-danger ms-1" title="Stock Faible"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form action="../actions/handle_consumables.php" method="POST" class="d-flex gap-2 align-items-center">
                                            <input type="hidden" name="consumable_id" value="<?php echo $item['id']; ?>">
                                            
                                            <div class="input-group input-group-sm bg-light rounded-3 p-1" style="width: 140px; border: 1px solid #eee;">
                                                <button name="type" value="sub" class="btn btn-link text-danger p-0 px-2 shadow-none"><i class="fas fa-minus"></i></button>
                                                <input type="number" name="qty_change" value="1" class="form-control qty-input border-0 bg-transparent fw-bold" min="1">
                                                <button name="type" value="add" class="btn btn-link text-success p-0 px-2 shadow-none"><i class="fas fa-plus"></i></button>
                                            </div>

                                            <div class="input-group input-group-sm" style="width: 130px;">
                                                <span class="input-group-text bg-white border-end-0 text-muted small">#</span>
                                                <input type="number" name="ticket_id" class="form-control bg-white border-start-0 ps-0" placeholder="Ticket" style="font-size: 0.8rem;">
                                            </div>
                                            
                                            <button type="submit" name="quick_update" class="btn btn-sm btn-dark rounded-3 px-3 shadow-sm">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="consumable_logs.php?id=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-secondary border-0 rounded-circle">
                                            <i class="fas fa-history"></i>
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
</div>

<div class="modal fade" id="addConsumableModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="../actions/handle_consumables.php" method="POST">
                <div class="modal-header border-0 bg-light py-3">
                    <h6 class="modal-title fw-bold text-dark"><i class="fas fa-plus-circle me-2 text-primary"></i>Nouvel Article Consommable</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Nom de l'article *</label>
                        <input type="text" name="name" class="form-control bg-light border-0 py-2" placeholder="Ex: Toner HP Laserjet 85A" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Quantité Initiale</label>
                            <input type="number" name="quantity" class="form-control bg-light border-0 py-2" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Seuil d'alerte</label>
                            <input type="number" name="min_threshold" class="form-control bg-light border-0 py-2" value="5">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Unité de mesure</label>
                            <select name="unit" class="form-select bg-light border-0 py-2">
                                <option value="Pièce">Pièce</option>
                                <option value="Boîte">Boîte</option>
                                <option value="Pack">Pack</option>
                                <option value="Unité">Unité</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm rounded-3 px-4" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="add_new" class="btn btn-primary btn-sm rounded-3 px-4">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>