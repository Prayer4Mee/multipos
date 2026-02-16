<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<style>
    .payment-container {
        max-width: 900px;
        margin: 0 auto;
    }
    .order-summary {
        background-color: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
    }
    .discount-badge {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.85rem;
        font-weight: bold;
    }
    .discount-applied {
        background-color: #d4edda;
        color: #155724;
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container payment-container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <h1><i class="fas fa-credit-card"></i> Payment</h1>
                <a href="<?= base_url("restaurant/{$tenant->tenant_slug}/pos") ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to POS
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Order Summary -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Order Summary</h5>
                </div>
                <div class="card-body">
                    <div class="order-summary">
                        <h6 class="mb-3"><strong>Order #<?= $order->order_number ?></strong></h6>
                        
                        <div class="row mb-3">
                            <div class="col-6">
                                <p><strong>Table:</strong> <?= $order->table_number ?? 'N/A' ?></p>
                                <p><strong>Customer:</strong> <?= $order->customer_name ?? 'Walk-in' ?></p>
                            </div>
                            <div class="col-6 text-end">
                                <p><strong>Status:</strong> <span class="badge bg-warning"><?= ucfirst($order->status) ?></span></p>
                                <p><strong>Time:</strong> <?= date('H:i', strtotime($order->ordered_at)) ?></p>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <h6 class="mb-3"><strong>Order Items:</strong></h6>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Price</th>
                                        <th class="text-end">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($order->items)): ?>
                                        <?php foreach ($order->items as $item): ?>
                                            <tr>
                                                
                                                <td><?= $item->menu_item_name ?? $item->item_name ?></td>
                                                <td class="text-center"><?= $item->quantity ?></td>
                                                <td class="text-end">₱<?= number_format($item->unit_price, 2) ?></td>
                                                <td class="text-end">₱<?= number_format($item->total_price, 2) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center">No items found in this order.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <hr>
                        
                        <div class="d-flex justify-content-between mb-2">
                            <strong>Subtotal:</strong>
                            <strong id="subtotalDisplay">₱<?= number_format($order->subtotal, 2) ?></strong>
                        </div>
                        
                        <?php if ($order->service_charge > 0): ?>
                            <div class="d-flex justify-content-between mb-2">
                                <strong>Service Charge:</strong>
                                <strong>₱<?= number_format($order->service_charge, 2) ?></strong>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($order->vat_amount) && $order->vat_amount > 0): ?>
                            <div class="d-flex justify-content-between mb-3">
                                <strong>VAT:</strong>
                                <strong>₱<?= number_format($order->vat_amount, 2) ?></strong>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Discount Display -->
                        <div id="discountDisplay" style="display: none;">
                            <div class="d-flex justify-content-between mb-2 text-danger">
                                <strong>Discount (<span id="discountTypeDisplay">-</span>):</strong>
                                <strong>-₱<span id="discountAmountDisplay">0.00</span></strong>
                            </div>
                        </div>
                        
                        <hr class="my-2">
                        
                        <div class="d-flex justify-content-between">
                            <h5 class="mb-0"><strong>Total Amount:</strong></h5>
                            <h5 class="mb-0 text-primary"><strong>₱<span id="finalTotalDisplay"><?= number_format($order->total_amount, 2) ?></span></strong></h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Section -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">Payment Details</h5>
                </div>
                <div class="card-body">
                    <form id="paymentForm">
                        <input type="hidden" id="orderId" value="<?= $order->id ?>">
                        <input type="hidden" id="originalTotal" value="<?= $order->total_amount ?>">
                        <input type="hidden" id="totalAmount" value="<?= $order->total_amount ?>">
                        
                        <!-- Discount Section -->
                        <div class="mb-3">
                            <label class="form-label"><strong>Discount Type</strong></label>
                            <select class="form-select form-select-sm" id="discountSelect" name="discount">
                                <option value="none" selected>No Discount</option>
                                
                                <optgroup label="Statutory Discounts (20%)">
                                    <option value="senior">👴 Senior Citizen (20%)</option>
                                    <option value="pwd">♿ PWD - Persons with Disability (20%)</option>
                                </optgroup>
                                
                                <optgroup label="Promotional Discounts">
                                    <option value="general_promo">🎉 General Promo (10%)</option>
                                    <option value="time_promo">⏰ Time-Based Promo (15%)</option>
                                    <option value="event_loyalty">🎁 Event & Loyalty Promo (12%)</option>
                                    <option value="partnership">🤝 Partnership & Digital Promo (8%)</option>
                                </optgroup>
                                
                                <optgroup label="Other">
                                    <option value="voucher">🎟️ Voucher Code</option>
                                </optgroup>
                            </select>
                            <small class="text-muted d-block mt-1">
                                <span id="discountInfo">Select discount type if applicable</span>
                            </small>
                        </div>
                        
                        <!-- Voucher Code Input -->
                        <div class="mb-3" id="voucherCodeSection" style="display: none;">
                            <label class="form-label"><strong>Voucher Code</strong></label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control form-control-sm" id="voucherCode" 
                                       placeholder="Enter voucher code" autocomplete="off">
                                <button class="btn btn-primary btn-sm" type="button" id="applyVoucherBtn">
                                    <i class="fas fa-check"></i> Apply
                                </button>
                            </div>
                            <small class="text-muted d-block mt-1">
                                <span id="voucherStatus"></span>
                            </small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>Amount Received</strong></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₱</span>
                                <input type="number" class="form-control form-control-sm" id="amountReceived" 
                                       placeholder="0.00" step="0.01" min="0" required>
                            </div>
                            <small class="text-muted">Minimum: ₱<span id="minimumAmount"><?= number_format($order->total_amount, 2) ?></span></small>
                            
                            <div class="mt-2 d-grid gap-1" style="grid-template-columns: repeat(3, 1fr);">
                                <button type="button" class="btn btn-sm btn-outline-primary quick-amount" data-amount="20">₱20</button>
                                <button type="button" class="btn btn-sm btn-outline-primary quick-amount" data-amount="50">₱50</button>
                                <button type="button" class="btn btn-sm btn-outline-primary quick-amount" data-amount="100">₱100</button>
                                <button type="button" class="btn btn-sm btn-outline-primary quick-amount" data-amount="200">₱200</button>
                                <button type="button" class="btn btn-sm btn-outline-primary quick-amount" data-amount="500">₱500</button>
                                <button type="button" class="btn btn-sm btn-outline-primary quick-amount" data-amount="1000">₱1000</button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><strong>Payment Method</strong></label>
                            <select class="form-select form-select-sm" id="paymentMethod" name="payment_method" required>
                                <option value="" selected disabled>Select a payment method</option>
                                <option value="cash">💵 Cash</option>
                                <option value="card">💳 Card</option>
                                <option value="gcash">📱 GCash</option>
                                <option value="maya">🅿️🦆 PayMaya</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label"><strong>Change</strong></label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text">₱</span>
                                <input type="text" class="form-control form-control-sm" id="changeAmount" 
                                       value="0.00" readonly style="background-color: #f0f0f0;">
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fas fa-check-circle"></i> Complete Payment
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="printReceipt()">
                                <i class="fas fa-print"></i> Print Receipt
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add this BEFORE the success modal -->
<!-- Async Payment Modal (for GCash/PayMaya) -->
<div class="modal fade" id="asyncPaymentModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fas fa-mobile-alt me-2"></i>Payment Pending
                </h5>
            </div>
            <div class="modal-body text-center py-5">
                <p class="mb-4">Please ask customer to complete payment</p>
                
                <!-- QR Code will be shown here -->
                <div id="qrCodeContainer" class="mb-4">
                    <img id="qrCode" src="" alt="QR Code" style="max-width: 300px;">
                </div>
                
                <p class="text-muted">Waiting for payment confirmation...</p>
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" id="cancelAsyncPaymentBtn">
                        <i class="fas fa-times"></i> Cancel Payment
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Success Modal -->
<div class="modal fade" id="paymentSuccessModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white border-0">
                <h5 class="modal-title">
                    <i class="fas fa-check-circle me-2"></i>Payment Successful
                </h5>
            </div>
            <div class="modal-body text-center py-5">
                <div class="mb-4">
                    <i class="fas fa-check-circle text-success" style="font-size: 5rem;"></i>
                </div>
                <h4 class="mb-2">Payment Completed Successfully!</h4>
                <p class="text-muted mb-4">Order #<strong><?= $order->order_number ?></strong> has been paid</p>
                
                <div class="card bg-light border-0 mb-4">
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-6 text-start">
                                <small class="text-muted">Total Amount</small>
                                <p class="mb-0"><strong>₱<span id="successTotalAmount"><?= number_format($order->total_amount, 2) ?></span></strong></p>
                            </div>
                            <div class="col-6 text-start">
                                <small class="text-muted">Amount Received</small>
                                <p class="mb-0"><strong>₱<span id="successAmountReceived">0.00</span></strong></p>
                            </div>
                        </div>
                        
                        <div id="successDiscountRow" style="display: none;">
                            <div class="row mb-3">
                                <div class="col-6 text-start">
                                    <small class="text-muted">Discount Applied</small>
                                    <!-- <p class="mb-0 text-warning"><strong><span id="successDiscountType">-</span> (20%)</strong></p> -->
                                    <!-- dynamic version: -->
                                     <strong><span id="successDiscountType">-</span> <span id="successDiscountPercent"></span></strong>
                                </div>
                                <div class="col-6 text-start">
                                    <small class="text-muted">Discount Amount</small>
                                    <p class="mb-0 text-danger"><strong>-₱<span id="successDiscountAmount">0.00</span></strong></p>
                                </div>
                            </div>
                            <hr class="my-2">
                        </div>
                        
                        <div class="row">
                            <div class="col-6 text-start">
                                <small class="text-muted">Change</small>
                                <p class="mb-0 text-success"><strong>₱<span id="successChangeAmount">0.00</span></strong></p>
                            </div>
                            <div class="col-6 text-start">
                                <small class="text-muted">Payment Method</small>
                                <p class="mb-0"><strong><span id="successPaymentMethod">-</span></strong></p>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="text-muted small">Redirecting to POS Terminal in <span id="countdownTimer">3</span> seconds...</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-success w-100" id="backToPosBtn">
                    <i class="fas fa-arrow-left"></i> Back to POS
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(document).ready(function() {
    const originalTotal = parseFloat($('#originalTotal').val());
    let currentDiscount = 'none';
    let discountAmount = 0;
    let countdownInterval;
    let voucherApplied = false;
    let voucherDiscount = 0;
    let voucherCode = '';  // Track the voucher code
    
    // Discount types with their percentages
    const discountTypes = {
        'none': { label: 'No Discount', percent: 0 },
        'senior': { label: 'Senior Citizen', percent: 20 },
        'pwd': { label: 'PWD', percent: 20 },
        'general_promo': { label: 'General Promo', percent: 10 },
        'time_promo': { label: 'Time-Based Promo', percent: 15 },
        'event_loyalty': { label: 'Event & Loyalty Promo', percent: 12 },
        'partnership': { label: 'Partnership & Digital Promo', percent: 8 },
        'voucher': { label: 'Voucher Code', percent: 0 }
    };
    
    // Discount dropdown change
    $('#discountSelect').on('change', function() {
        
        currentDiscount = $(this).val();
        
        if (currentDiscount === 'voucher') {
            $('#voucherCodeSection').show();
            $('#voucherCode').focus();
            voucherApplied = false;
            voucherDiscount = 0;
            $('#discountDisplay').hide();
        } else {
            $('#voucherCodeSection').hide();
            voucherApplied = false;
            voucherDiscount = 0;
            applyDiscount(currentDiscount);
        }
    });
    
    // Apply Voucher Button
    $('#applyVoucherBtn').on('click', function() {
        const voucherCode = $('#voucherCode').val().trim();
        
        if (!voucherCode) {
            showVoucherStatus('Please enter a voucher code', 'warning');
            return;
        }
        
        // Simulate voucher validation (in real app, validate against backend)
        validateVoucher(voucherCode);
    });
    
    // Quick amount buttons - accumulate amounts
    $('.quick-amount').on('click', function(e) {
        e.preventDefault();
        const amount = parseFloat($(this).data('amount'));
        const currentAmount = parseFloat($('#amountReceived').val()) || 0;
        const newAmount = currentAmount + amount;
        
        $('#amountReceived').val(newAmount.toFixed(2));
        calculateChange();
    });
    
    // Manual amount input - calculate change
    $('#amountReceived').on('input', function() {
        calculateChange();
    });
    

    /***
    * Do not touch
    ***/
    // Form submission
    
    $('#paymentForm').on('submit', function(e) {
    e.preventDefault();

        const paymentMethod = $('#paymentMethod').val();
        const finalTotal = parseFloat($('#totalAmount').val());
        const amountReceived = parseFloat($('#amountReceived').val());
        const orderId = $('#orderId').val();
        
        if (!paymentMethod) {
            showAlert('Please select a payment method', 'warning');
            return;
        }
        
        // Check if synchronous or asynchronous
        if (paymentMethod === 'maya' || paymentMethod === 'gcash') {
            // ✅ ASYNC: Show waiting modal instead
            handleAsyncPayment(orderId, paymentMethod, finalTotal);
        } else {
            // ✅ SYNC: Use existing logic (cash/card)
            handleSyncPayment(orderId, paymentMethod, amountReceived, finalTotal);
        }
    });

    // NEW function for async payments
    // NEW (CORRECT):
function handleSyncPayment(orderId, paymentMethod, amountReceived, finalTotal) {
    const validationErrors = [];
    
    if (!paymentMethod) {
        validationErrors.push('Please select a payment method');
    }
    
    if (amountReceived < finalTotal) {
        validationErrors.push('Amount received must be at least ₱' + finalTotal.toFixed(2));
    }
    
    if (validationErrors.length > 0) {
        showAlert(validationErrors.join(', '), 'warning');
        return;
    }
    
    $('button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Processing...');
    
    //  SYNC payment (cash/card) - immediate response
    $.ajax({
        url: '<?= base_url("restaurant/{$tenant->tenant_slug}/process-payment") ?>',
        method: 'POST',
        data: {
            order_id: orderId,
            payment_method: paymentMethod,
            amount_received: amountReceived,
            total_amount: finalTotal,
            discount_type: currentDiscount,
            discount_amount: (parseFloat($('#originalTotal').val()) - finalTotal),
            voucher_code: voucherCode,  //  ADD THIS
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Update success modal with actual payment details
                $('#successTotalAmount').text(finalTotal.toFixed(2));
                $('#successAmountReceived').text(amountReceived.toFixed(2));
                $('#successChangeAmount').text((amountReceived - finalTotal).toFixed(2));
                $('#successPaymentMethod').text(capitalizeFirst(paymentMethod));
                
                // Show discount details if applied
                if (currentDiscount !== 'none') {
                    $('#successDiscountRow').show();
                    $('#successDiscountType').text(
                        currentDiscount === 'voucher' ? ('Voucher: ' + voucherCode) : (discountTypes[currentDiscount]?.label || 'Discount')
                    );  //  Show voucher code if used
                    $('#successDiscountAmount').text((parseFloat($('#originalTotal').val()) - finalTotal).toFixed(2));
                    
                    // Added this line:
                    $('#successDiscountPercent').text(
                        currentDiscount === 'voucher' ? '' : discountTypes[currentDiscount]?.percent + '%'
                    );
                } else {
                    $('#successDiscountRow').hide();
                }
                
                // Show success modal
                const modal = new bootstrap.Modal(document.getElementById('paymentSuccessModal'), {
                    backdrop: 'static',
                    keyboard: false
                });
                modal.show();
                
                // Auto-print receipt
                setTimeout(() => {
                    window.open('<?= base_url("restaurant/{$tenant->tenant_slug}/print-receipt/") ?>' + orderId, '_blank');
                }, 1500);

                // Countdown and redirect
                let countdown = 3;
                clearInterval(countdownInterval);
                countdownInterval = setInterval(() => {
                    countdown--;
                    $('#countdownTimer').text(countdown);
                    if (countdown === 0) {
                        clearInterval(countdownInterval);
                        redirectToPOS();
                    }
                }, 1000);
            } else {
                showAlert('Payment failed: ' + (response.error || 'Unknown error'), 'danger');
                $('button[type="submit"]').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Complete Payment');
            }
        },
        error: function(xhr, status, error) {
            showAlert('Error: ' + error, 'danger');
            $('button[type="submit"]').prop('disabled', false).html('<i class="fas fa-check-circle"></i> Complete Payment');
        }
    });
}

//  Also update async payments
function handleAsyncPayment(orderId, paymentMethod, amount) {
    $.ajax({
        url: '<?= base_url("restaurant/{$tenant->tenant_slug}/process-payment") ?>',
        method: 'POST',
        data: {
            order_id: orderId,
            payment_method: paymentMethod,
            amount_received: amount,
            total_amount: amount,
            discount_type: currentDiscount,
            discount_amount: (parseFloat($('#originalTotal').val()) - amount),
            voucher_code: voucherCode,  // ✅ ADD THIS
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                // Show QR code modal
                $('#qrCode').attr('src', response.qr_code || ''); 

                const modalEl = document.getElementById('asyncPaymentModal');
                const modalInstance = new bootstrap.Modal(modalEl, { backdrop: 'static', keyboard: false });
                modalInstance.show();
                
                // Poll for payment confirmation
                // pollForPaymentConfirmation(orderId);
                paymentPollInterval = setInterval(() => pollForPaymentConfirmation(orderId), 3000);

            } else {
                showAlert('Failed to initiate payment: ' + (response.error || 'Unknown error'), 'danger');
            }
        },
        error: function(xhr, status, error) {
            showAlert('Error: ' + error, 'danger');
        }
    });
}
    
    function pollForPaymentConfirmation(orderId) {
        $.ajax({
            url: '<?= base_url("restaurant/{$tenant->tenant_slug}/check-payment") ?>',
            method: 'GET',
            data: { order_id: orderId },
            dataType: 'json',
            success: function(response) {
                // Check if the order exists and status is "paid"
                if (response.success && response.order) {
                const paymentStatus = response.order.payment_status;
                
                    //  ONLY check for 'paid' in payment_status
                    // That's the ONLY completed state for payment_status enum
                    if (paymentStatus === 'paid') {
                        console.log("Payment confirmed! Status:", paymentStatus);
                        clearInterval(paymentPollInterval);
                        $('#asyncPaymentModal').modal('hide');
                        showPaymentSuccessModal(response.order);
                    } else {
                        console.log("⏳ Still waiting... Status:", paymentStatus);
                    }
                }
            },
            error: function() {
                // setTimeout(() => pollForPaymentConfirmation(orderId, attempts + 1), 3000);
                // do nothing, will try again next interval
                console.log("Polling error, retrying next interval...");
            }
        });
    }

function showPaymentSuccessModal(order) {
    $('#successTotalAmount').text(parseFloat(order.total_amount).toFixed(2));
    $('#successAmountReceived').text(parseFloat(order.total_amount).toFixed(2));
    $('#successChangeAmount').text('0.00'); 
    $('#successPaymentMethod').text(capitalizeFirst(order.payment_method));

    if (order.discount_type && order.discount_type !== 'none') {
        $('#successDiscountRow').show();
        $('#successDiscountType').text(
            order.discount_type === 'voucher' ? ('Voucher: ' + order.voucher_code) : (discountTypes[order.discount_type]?.label || 'Discount')
        );
        $('#successDiscountAmount').text(parseFloat(order.discount_amount).toFixed(2));

        // Added this line:
        $('#successDiscountPercent').text(
            order.discount_type === 'voucher' ? '' : discountTypes[order.discount_type]?.percent + '%'
        );
    } else {
        $('#successDiscountRow').hide();
    }

    const modal = new bootstrap.Modal(document.getElementById('paymentSuccessModal'), { backdrop: 'static', keyboard: false });
    modal.show();

    setTimeout(() => {
        window.open('<?= base_url("restaurant/{$tenant->tenant_slug}/print-receipt/") ?>/' + order.id, '_blank');
    }, 1500);

    let countdown = 3;
    clearInterval(countdownInterval);
    countdownInterval = setInterval(() => {
        countdown--;
        $('#countdownTimer').text(countdown);
        if (countdown === 0) {
            clearInterval(countdownInterval);
            redirectToPOS();
        }
    }, 1000);
}
$('#cancelAsyncPaymentBtn').on('click', function() {
    const modalEl = document.getElementById('asyncPaymentModal');
    let modalInstance = bootstrap.Modal.getInstance(modalEl);

    if (!modalInstance) {
        // If not initialized yet, create it
        modalInstance = new bootstrap.Modal(modalEl);
    }

    modalInstance.hide();  // close modal
    clearInterval(paymentPollInterval); // stop polling
    showAlert('Async payment canceled', 'warning');
});
    /***
    * Do not touch
    ***/
function validateVoucher(code) {
    // Dummy voucher validation
    // In real app, this would call backend API
    const validVouchers = {
        'SAVE10': 10,
        'SAVE20': 20,
        'SAVE50': 50,
        'WELCOME': 15,
        'PROMO2024': 25
    };
    
    const discountAmount = validVouchers[code.toUpperCase()];
    
    if (discountAmount) {
        voucherDiscount = discountAmount;
        voucherApplied = true;
        voucherCode = code.toUpperCase();  // SAVE THE CODE
        
        const originalTotal = parseFloat($('#originalTotal').val());
        const finalTotal = originalTotal - discountAmount;
        
        $('#totalAmount').val(finalTotal.toFixed(2));
        $('#finalTotalDisplay').text(finalTotal.toFixed(2));
        $('#minimumAmount').text(finalTotal.toFixed(2));
        
        $('#discountDisplay').show();
        $('#discountTypeDisplay').text('Voucher: ' + code.toUpperCase());
        $('#discountAmountDisplay').text(discountAmount.toFixed(2));
        
        showVoucherStatus('✓ Voucher applied successfully! Discount: ₱' + discountAmount.toFixed(2), 'success');
        
        $('#amountReceived').val('');
        calculateChange();
    } else {
        voucherApplied = false;
        voucherDiscount = 0;
        voucherCode = '';  // CLEAR THE CODE
        showVoucherStatus('✗ Invalid voucher code', 'danger');
        $('#discountDisplay').hide();
    }
}

function applyDiscount(discountType) {
    const originalTotal = parseFloat($('#originalTotal').val());
    
    let finalTotal = originalTotal;
    let discountAmount = 0;
    
    if (discountType !== 'none') {
        const discountPercent = discountTypes[discountType]?.percent || 0;
        discountAmount = originalTotal * (discountPercent / 100);
        finalTotal = originalTotal - discountAmount;
        
        $('#discountDisplay').show();
        $('#discountTypeDisplay').text(discountTypes[discountType].label);
        $('#discountAmountDisplay').text(discountAmount.toFixed(2));
        $('#discountInfo').text(`${discountTypes[discountType].percent}% discount applied - Save ₱${discountAmount.toFixed(2)}`);
    } else {
        $('#discountDisplay').hide();
        $('#discountInfo').text('Select discount type if applicable');
    }
    
    // Update totals
    $('#totalAmount').val(finalTotal.toFixed(2));
    $('#finalTotalDisplay').text(finalTotal.toFixed(2));
    $('#minimumAmount').text(finalTotal.toFixed(2));
    
    // Clear and recalculate
    $('#amountReceived').val('');
    calculateChange();
}
});

// End of Discount Logic




function calculateChange() {
    const totalAmount = parseFloat($('#totalAmount').val());
    const received = parseFloat($('#amountReceived').val()) || 0;
    const change = Math.max(received - totalAmount, 0);
    $('#changeAmount').val(change.toFixed(2));
}

function capitalizeFirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}

function showAlert(message, type = 'info') {
    const alertClass = type === 'success' ? 'alert-success' : 
                      type === 'warning' ? 'alert-warning' : 'alert-danger';
    
    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="fas fa-${type === 'warning' ? 'exclamation-circle' : 'check-circle'} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    $('#paymentForm').prepend(alertHtml);

    setTimeout(() => {
        $('.alert').fadeOut('slow', function() { $(this).remove(); });
    }, 4000);
}

function showVoucherStatus(message, type = 'info') {
    const statusClass = type === 'success' ? 'text-success' : 
                       type === 'warning' ? 'text-warning' : 'text-danger';
    
    $('#voucherStatus').html(`<span class="${statusClass}">${message}</span>`);
    
    if (type === 'danger' || type === 'warning') {
        setTimeout(() => {
            $('#voucherStatus').html('');
        }, 4000);
    }
}

function printReceipt() {
    const orderId = $('#orderId').val();
    window.open('<?= base_url("restaurant/{$tenant->tenant_slug}/print-receipt/") ?>/' + orderId,);
}

function redirectToPOS() {
    window.location.href = '<?= base_url("restaurant/{$tenant->tenant_slug}/pos") ?>';
}
</script>
<?= $this->endSection() ?>