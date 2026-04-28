<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

<style>
    .order-item:hover {
        background-color: #f8f9fa;
    }
    .order-item.selected {
        background-color: #e3f2fd;
        border-left: 4px solid #2196f3;
    }
    /* Order Type Badge Styling */
    .order-type-badge {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: 500;
        font-size: 0.9rem;
    }
    .order-type-dine_in {
        background-color: #d4edda;  /* Green */
        color: #155724;
    }
    .order-type-takeout {
        background-color: #d1ecf1;  /* Blue */
        color: #0c5460;
    }
    .order-type-delivery {
        background-color: #fff3cd;  /* Yellow */
        color: #856404;
    }
    .order-type-drive_through {
        background-color: #f8d7da;  /* Red */
        color: #721c24;
    }
    .status-btn {
    box-shadow: none !important;
    outline: none !important;
    
    }
    /* Status Button Base */
    .status-btn {
        box-shadow: none !important;
        outline: none !important;
    }

    /* FILLED buttons (when active) - white text! */
    .status-btn.btn-warning,
    .status-btn.btn-info,
    .status-btn.btn-success,
    .status-btn.btn-primary {
        color: white !important;
        font-weight: 400;
        border: none !important;
    }

    /* OUTLINE buttons (default) */
    .status-btn.btn-outline-warning,
    .status-btn.btn-outline-info,
    .status-btn.btn-outline-success,
    .status-btn.btn-outline-primary {
        color: inherit;
        font-weight: 400;
    }

    /* Selected state */
    .status-btn.selected {
        font-weight: 400 !important;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-cash-register"></i> POS Terminal</h1>
                <div>
                    <button class="btn btn-primary me-2" onclick="location.reload()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                    <!-- NEW: Print Paid Receipts Button -->
                    <button class="btn btn-info me-2" onclick="openPrintPaidReceiptsModal()">
                        <i class="fas fa-print"></i> Print Paid Receipts
                    </button>
                    <a href="<?= base_url("restaurant/{$tenant->tenant_slug}/new-order") ?>" class="btn btn-success">
                <i class="fas fa-plus"></i> New Order
                    </a>
                    </div>
                </div>
            </div>
        </div>

    <div class="row">
        <!-- Left Side: Current Orders -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Current Orders</h5>
                    <button class="btn btn-sm btn-outline-primary" onclick="refreshOrders()">
                        <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                <div class="card-body p-0" style="max-height: 600px; overflow-y: auto;">
                    <div id="currentOrdersList">
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                            <p>Loading orders...</p>
                </div>
            </div>
        </div>
    </div>
</div>

        <!-- Right Side: Order Details & Payment -->
        <div class="col-md-6">
                    <!-- Order Details -->
            <div id="orderDetailsSection">
                        <div class="card">
                            <div class="card-header">
                        <h5 class="card-title mb-0">Order Details</h5>
                            </div>
                    <div class="card-body text-center text-muted">
                        <i class="fas fa-hand-pointer fa-3x mb-3"></i>
                        <p>Select an order from the list to view details and process payment</p>
                                    </div>
                                    </div>
                                    </div>
                            </div>
                        </div>
                    </div>
                    
<!-- Print Paid Receipts Modal -->
<div class="modal fade" id="printPaidReceiptsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-print"></i> Print Paid Receipts
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <!-- Left: Paid Orders List -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Paid Orders</h6>
                            </div>
                            <div class="card-body p-0">
                                <!-- Search Box & Sort Box -->
                                <div class="p-3 border-bottom">
                                    <input type="text" 
                                           id="paidOrdersSearch" 
                                           class="form-control form-control-sm" 
                                           placeholder="Search order number..."
                                           onkeyup="searchPaidOrders()">
                                </div>
                                <!-- Sort Buttons -->
                                <div class="btn-group btn-group-sm w-100" role="group">
                                    <button type="button" class="btn btn-outline-success" onclick="sortPaidOrdersByDate('newest')" title="Newest first">
                                        <i class="fas fa-arrow-down"></i> Newest
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" onclick="sortPaidOrdersByDate('oldest')" title="Oldest first">
                                        <i class="fas fa-arrow-up"></i> Oldest
                                    </button>
                                </div>

                                <!-- Orders List -->
                                <div id="paidOrdersList" style="max-height: 500px; overflow-y: auto;">
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-spinner fa-spin fa-2x mb-2"></i>
                                        <p>Loading paid orders...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Order Details -->
                    <div class="col-md-6">
                        <div id="paidOrderDetailsSection">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Order Details</h6>
                                </div>
                                <div class="card-body text-center text-muted">
                                    <i class="fas fa-hand-pointer fa-3x mb-3"></i>
                                    <p>Select an order to view details</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Pass PHP/CI4 values to JS — keep this block minimal
    window.POS_CONFIG = {
        tenantSlug: '<?= esc($tenant->tenant_slug) ?>',
        baseUrl:    '<?= base_url() ?>',
        csrfToken:  '<?= csrf_token() ?>',
        csrfHash:   '<?= csrf_hash() ?>'
    };
</script>
<script src="<?= base_url('assets/js/pos.js') ?>"></script>
<?= $this->endSection() ?>
