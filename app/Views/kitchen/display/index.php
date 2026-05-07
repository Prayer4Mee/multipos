<?php
// ============================================================================
// Kitchen Display System View
// app/Views/kitchen/display/index.php
// ============================================================================
// A quick explanation: The list of orders? This is that file~
?>
<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<style>
    body {
        background-color: #1a1a1a;
        color: #ffffff;
    }
    .navbar {
        background-color: #333 !important;
    }
    .order-card {
        background: linear-gradient(135deg, #2d3748 0%, #4a5568 100%);
        border-left: 4px solid #4facfe;
        color: white;
        transition: all 0.3s ease;
        cursor: pointer;
        border-radius: 10px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    .order-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
    }
    .order-card.selected {
        border-left-color: #00ff88;
        box-shadow: 0 0 20px rgba(0, 255, 136, 0.3);
    }
    .order-card.urgent {
        border-left-color: #dc3545;
        animation: pulse 2s infinite;
    }
    .order-card.priority {
        border-left-color: #ffc107;
    }
    @keyframes pulse {
        0% { opacity: 1; }
        50% { opacity: 0.7; }
        100% { opacity: 1; }
    }
    .timer {
        font-family: 'Courier New', monospace;
        font-weight: bold;
        font-size: 1.1em;
    }
    .timer.warning {
        color: #ffc107;
    }
    .timer.danger {
        color: #dc3545;
    }
    .info-item {
        display: flex;
        align-items: center;
        gap: 5px;
        margin-bottom: 5px;
    }
    .info-item i {
        width: 16px;
    }
    .order-item {
        border-left: 3px solid #4facfe;
    }
    .item-name {
        font-weight: 500;
    }
    .kitchen-display-container {
        padding: 20px;
    }
    .card-header {
        background: rgba(255, 255, 255, 0.1);
        border-bottom: 1px solid rgba(255, 255, 255, 0.2);
    }
    .card-footer {
        background: rgba(255, 255, 255, 0.05);
        border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="kitchen-display-container">
    <!-- Header with Statistics -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-dark border-secondary">
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h3 class="text-primary" id="pending-count">0</h3>
                            <p class="mb-0">Pending Orders</p>
                        </div>
                        <div class="col-md-3">
                            <h3 class="text-warning" id="preparing-count">0</h3>
                            <p class="mb-0">Preparing</p>
                        </div>
                        <div class="col-md-3">
                            <h3 class="text-success" id="ready-count">0</h3>
                            <p class="mb-0">Ready</p>
                        </div>
                        <div class="col-md-3">
                            <h3 class="text-info timer" id="current-time"></h3>
                            <p class="mb-0">Current Time</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Orders Grid -->
    <div class="row" id="orders-grid">
        <!-- Orders will be loaded here via AJAX -->
    </div>
</div>

<!-- Order Detail Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header">
                <h5 class="modal-title">Order Details - #<span id="modal-order-number"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="order-detail-content">
                <!-- Order details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-warning" id="btn-start-preparing" onclick="updateOrderStatus('preparing', currentOrderId)">
                    <i class="fas fa-play"></i> Start Preparing
                </button>
                <button type="button" class="btn btn-success" id="btn-mark-ready" onclick="updateOrderStatus('ready', currentOrderId)">
                    <i class="fas fa-check"></i> Mark Ready
                </button>
                <button type="button" class="btn btn-primary" id="btn-mark-served" onclick="updateOrderStatus('served', currentOrderId)">
                    <i class="fas fa-check-double"></i> Mark Served
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    // PHP values the external JS file needs — no logic here
    window.KDS_CONFIG = {
        tenantSlug: '<?= esc($tenant->tenant_slug) ?>',
        baseUrl:    '<?= $base_url ?? base_url() ?>'
    };
</script>
<script src="<?= base_url('assets/js/kitchen_display.js') ?>"></script>
<?= $this->endSection() ?>
<?php
// End of file
?>