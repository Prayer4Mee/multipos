// JS for Views/restaurant/payment.php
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

    // Helper: sync amount field based on currently selected payment method
    function syncAmountForMethod() {
        const method = $('#paymentMethod').val();
        const finalTotal = parseFloat($('#totalAmount').val());

        if (method === 'card' || method === 'gcash' || method === 'maya') {
            $('#amountReceived').val(finalTotal.toFixed(2));
            $('#amountReceived').prop('disabled', true);
            $('.quick-amount').prop('disabled', true);
            $('#autoFillNote').show();
        } else {
            // If user already manually typed something, preserve it
            if ($('#amountReceived').prop('disabled')) {
                $('#amountReceived').val('');
            }

            $('#amountReceived').prop('disabled', false);
            $('.quick-amount').prop('disabled', false);
            $('#autoFillNote').hide();
        }
        calculateChange();
    }
    // Disable Enter key form submission
    $(document).on('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });
    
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

    // Payment method change - auto-fill for non-cash methods
    $('#paymentMethod').on('change', function() {
        syncAmountForMethod();
    });

    // Run on page load to handle any pre-selected payment method
    syncAmountForMethod();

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
        url: PaymentConfig.urls.processPayment,
        method: 'POST',
        data: {
            order_id: orderId,
            payment_method: paymentMethod,
            amount_received: amountReceived,
            total_amount: finalTotal,
            discount_type: currentDiscount,
            discount_amount: (parseFloat($('#originalTotal').val()) - finalTotal),
            voucher_code: voucherCode,  //  ADD THIS
            [PaymentConfig.csrf.token]: PaymentConfig.csrf.hash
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
                    window.open(`${PaymentConfig.urls.printReceipt}/${orderId}`, '_blank');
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
        url: PaymentConfig.urls.processPayment,
        method: 'POST',
        data: {
            order_id: orderId,
            payment_method: paymentMethod,
            amount_received: amount,
            total_amount: amount,
            discount_type: currentDiscount,
            discount_amount: (parseFloat($('#originalTotal').val()) - amount),
            voucher_code: voucherCode,  // ADD THIS
            [PaymentConfig.csrf.token]: PaymentConfig.csrf.hash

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
            url: PaymentConfig.urls.checkPayment,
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
        window.open(`${PaymentConfig.urls.printReceipt}/${order.id}`, '_blank');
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
        
        // Re-sync amount field in case non-cash method is selected
        syncAmountForMethod();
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
    
    // Re-sync amount field in case non-cash method is already selected
    syncAmountForMethod();
}
});

// End of Discount Logic


// ------ Global Helpers I guess ------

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
    window.open(`${PaymentConfig.urls.printReceipt}/${orderId}`, '_blank');
}
function redirectToPOS() {
    window.location.href = PaymentConfig.urls.pos;
}