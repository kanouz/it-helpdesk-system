<div class="modal fade" id="addAssetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <form action="../actions/process_asset.php" method="POST" class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <!-- Modern Header -->
            <div class="modal-header border-0 bg-dark text-white py-3">
                <div class="d-flex align-items-center">
                    <div class="bg-primary p-2 rounded-3 me-3">
                        <i class="fas fa-laptop-medical fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0">Register New IT Asset</h5>
                        <small class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 1px;">Hardware & Software Inventory Entry</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <div class="modal-body p-0">
                <div class="row g-0">
                    <!-- Left Section: Identification & Type -->
                    <div class="col-lg-6 border-end">
                        <div class="p-4">
                            <h6 class="text-primary fw-bold mb-3 small text-uppercase d-flex align-items-center">
                                <span class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center me-2" style="width:20px; height:20px; font-size:10px;">1</span>
                                Asset Identification
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Asset Name *</label>
                                    <input type="text" name="name" class="form-control bg-light border-0 py-2 shadow-sm" required placeholder="ex: MacBook Pro M2 - John">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Model Number</label>
                                    <input type="text" name="model_number" class="form-control bg-light border-0 py-2 shadow-sm" placeholder="ex: A2779">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Serial Number</label>
                                    <input type="text" name="serial_number" class="form-control bg-light border-0 py-2 shadow-sm" placeholder="ex: C02FT1... ">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Category / Asset Type *</label>
                                    <select name="asset_type_id" class="form-select bg-light border-0 py-2 shadow-sm" required>
                                        <option value="">-- Select a type --</option>
                                        <?php foreach ($types as $type): ?>
                                            <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 bg-light bg-opacity-50">
                            <h6 class="text-primary fw-bold mb-3 small text-uppercase d-flex align-items-center">
                                <span class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center me-2" style="width:20px; height:20px; font-size:10px;">2</span>
                                Storage & Location
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Quantity *</label>
                                    <input type="number" name="quantity" class="form-control bg-white border-0 py-2 shadow-sm" value="1" required min="1">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Stock Alert</label>
                                    <input type="number" name="min_stock_level" class="form-control bg-white border-0 py-2 shadow-sm" value="1">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold">Location</label>
                                    <select name="location_id" class="form-select bg-white border-0 py-2 shadow-sm">
                                        <option value="">-- Default Stock --</option>
                                        <?php foreach ($locations as $loc): ?>
                                            <option value="<?php echo $loc['id']; ?>"><?php echo htmlspecialchars($loc['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Section: Financial & Assignment -->
                    <div class="col-lg-6">
                        <div class="p-4">
                            <h6 class="text-primary fw-bold mb-3 small text-uppercase d-flex align-items-center">
                                <span class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center me-2" style="width:20px; height:20px; font-size:10px;">3</span>
                                Acquisition & Supplier
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Supplier</label>
                                    <select name="supplier_id" class="form-select bg-light border-0 py-2 shadow-sm">
                                        <option value="">-- Choose a supplier --</option>
                                        <?php foreach ($suppliers as $sup): ?>
                                            <option value="<?php echo $sup['id']; ?>"><?php echo htmlspecialchars($sup['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label small fw-bold">Purchase Cost (Tax Excl.)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-0 py-2 shadow-sm">DH</span>
                                        <input type="number" step="0.01" name="purchase_cost" class="form-control bg-white border-0 py-2 shadow-sm" placeholder="0.00">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Purchase Date</label>
                                    <input type="date" name="purchase_date" class="form-control bg-light border-0 py-2 shadow-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Warranty Expiry</label>
                                    <input type="date" name="warranty_expiry" class="form-control bg-light border-0 py-2 shadow-sm">
                                </div>
                            </div>
                        </div>

                        <div class="p-4 bg-primary bg-opacity-10">
                            <h6 class="text-primary fw-bold mb-3 small text-uppercase d-flex align-items-center">
                                <span class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center me-2" style="width:20px; height:20px; font-size:10px;">4</span>
                                Status & Assignment
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Asset Status</label>
                                    <select name="status" class="form-select bg-white border-0 py-2 shadow-sm fw-bold text-primary">
                                        <option value="Available">Available (In Stock)</option>
                                        <option value="Deployed">Deployed (In Use)</option>
                                        <option value="In Repair">In Repair</option>
                                        <option value="Broken">Out of Service</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold">Assign to (User)</label>
                                    <select name="assigned_to" class="form-select bg-white border-0 py-2 shadow-sm">
                                        <option value="">-- Unassigned --</option>
                                        <?php foreach ($users as $u): ?>
                                            <option value="<?php echo $u['id']; ?>"><?php echo htmlspecialchars($u['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Professional Footer -->
            <div class="modal-footer border-0 bg-white p-3">
                <button type="button" class="btn btn-light px-4 fw-bold text-muted" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" name="add_asset" class="btn btn-primary px-5 fw-bold shadow">
                    <i class="fas fa-save me-2"></i>Save Asset
                </button>
            </div>
        </form>
    </div>
</div>