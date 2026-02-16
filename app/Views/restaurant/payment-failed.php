<?php
// NO LAYOUT - Standalone HTML
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Failed</title>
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
        .failed-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            max-width: 600px;
            width: 100%;
        }
        .failed-icon {
            font-size: 5rem;
            color: #dc3545;
            margin-bottom: 20px;
        }
        .btn-action {
            margin-top: 10px;
            min-width: 200px;
        }
    </style>
</head>
<body>
    <div class="failed-container">
        <!-- Failed Icon -->
        <div class="text-center">
            <div class="failed-icon">
                <i class="fas fa-times-circle"></i>
            </div>
        </div>

        <!-- Message -->
        <h2 class="text-center text-danger mb-2">Payment Failed</h2>
        <p class="text-center text-muted">Unfortunately, your payment could not be processed.</p>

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
                        <td><strong>Amount:</strong></td>
                        <td>₱<?php echo number_format($order->total_amount ?? 0, 2); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Payment Method:</strong></td>
                        <td><?php echo ucfirst($order->payment_method ?? 'N/A'); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Message -->
        <div class="alert alert-warning text-center mb-4">
            <i class="fas fa-info-circle"></i> Please try again or use a different payment method.
        </div>

        <!-- Action Buttons -->
        <div class="d-grid gap-2 d-sm-flex justify-content-center">
            <a href="<?php echo base_url("restaurant/{$tenant_slug}/payment/{$order->id}"); ?>" class="btn btn-warning btn-lg btn-action">
                <i class="fas fa-redo"></i> Try Again
            </a>
            <a href="<?php echo base_url("restaurant/{$tenant_slug}/pos"); ?>" class="btn btn-secondary btn-lg btn-action">
                <i class="fas fa-home"></i> Back to POS
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>