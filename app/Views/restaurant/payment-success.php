<?php
// NO LAYOUT - Standalone HTML
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .success-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 600px;
            width: 100%;
        }
        .success-icon {
            font-size: 5rem;
            color: #28a745;
            margin-bottom: 20px;
            animation: bounce 0.6s;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        .btn-action {
            margin-top: 10px;
            min-width: 200px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <!-- Success Icon -->
        <div class="text-center">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>

        <!-- Message -->
        <h2 class="text-center text-success mb-2">Payment Successful!</h2>
        <p class="text-center text-muted">Your payment has been processed.</p>

        <hr>

        <!-- Order Details -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title mb-3">Order Details</h5>
                <table class="table table-sm table-borderless">
                    <tr>
                        <td><strong>Order Number:</strong></td>
                        <td><?php echo htmlspecialchars($order->order_number ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Total Amount:</strong></td>
                        <td><strong class="text-success">₱<?php echo number_format($order->total_amount ?? 0, 2); ?></strong></td>
                    </tr>
                    <tr>
                        <td><strong>Payment Method:</strong></td>
                        <td><?php echo ucfirst($order->payment_method ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>
                            <?php if($order->payment_status === 'paid'): ?>
                                <span class="badge bg-success">PAID</span>
                            <?php else: ?>
                                <span class="badge bg-warning">PENDING</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="d-grid gap-2 d-sm-flex justify-content-center">
            <a href="<?php echo base_url("restaurant/{$tenant_slug}/pos"); ?>" class="btn btn-primary btn-lg btn-action">
                <i class="fas fa-home"></i> Back to POS
            </a>
            <a href="<?php echo base_url("restaurant/{$tenant_slug}/print-receipt/{$order->id}"); ?>" class="btn btn-outline-primary btn-lg btn-action" target="_blank">
                <i class="fas fa-print"></i> Print Receipt
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>