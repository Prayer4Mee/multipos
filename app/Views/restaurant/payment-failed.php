<?php
// app/Views/restaurant/payment-failed.php
$this->extend('restaurant/layout');
$this->section('content');
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Error Alert -->
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="text-center mb-3">
                    <i class="fas fa-times-circle" style="font-size: 4rem; color: #dc3545;"></i>
                </div>
                
                <h2 class="alert-heading text-center">
                    Payment Failed
                </h2>
                
                <hr>
                
                <p class="text-center">
                    <strong>Order #<?php echo htmlspecialchars($order->order_number); ?></strong>
                </p>
                <p class="text-center text-muted">
                    Unfortunately, your payment could not be processed.
                </p>
                
                <!-- Possible Reasons -->
                <div class="card mt-4 mb-4 border-danger">
                    <div class="card-body">
                        <h5 class="card-title">Possible Reasons:</h5>
                        <ul class="list-unstyled ms-3">
                            <li><i class="fas fa-circle-xmark text-danger"></i> Insufficient funds</li>
                            <li><i class="fas fa-circle-xmark text-danger"></i> Card was declined</li>
                            <li><i class="fas fa-circle-xmark text-danger"></i> Payment session expired</li>
                            <li><i class="fas fa-circle-xmark text-danger"></i> Network connection error</li>
                            <li><i class="fas fa-circle-xmark text-danger"></i> Invalid card details</li>
                        </ul>
                    </div>
                </div>
                
                <!-- Order Details -->
                <div class="card mt-4 mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Order Details</h5>
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td><strong>Order ID:</strong></td>
                                <td><?php echo htmlspecialchars($order->id); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Order Number:</strong></td>
                                <td><?php echo htmlspecialchars($order->order_number); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Amount:</strong></td>
                                <td><strong>₱<?php echo number_format($order->total_amount, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td><strong>Payment Method:</strong></td>
                                <td><?php echo ucfirst($order->payment_method ?? 'Not specified'); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td><span class="badge bg-danger">Payment Failed</span></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- What to Do Next -->
                <div class="card mt-4 mb-4 border-warning">
                    <div class="card-body bg-light">
                        <h5 class="card-title">What to do next:</h5>
                        <ol class="mb-0">
                            <li>Check your card details are correct</li>
                            <li>Make sure you have sufficient funds</li>
                            <li>Try a different payment method</li>
                            <li>Contact your bank if the problem persists</li>
                        </ol>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="mt-4 text-center">
                    <a href="<?php echo base_url("restaurant/{$tenant_slug}/payment/{$order->id}"); ?>" class="btn btn-warning btn-lg me-2">
                        <i class="fas fa-redo"></i> Try Again
                    </a>
                    <a href="<?php echo base_url("restaurant/{$tenant_slug}/pos"); ?>" class="btn btn-secondary btn-lg">
                        <i class="fas fa-home"></i> Back to POS
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .alert {
        border: none;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .card {
        border-radius: 8px;
    }
    
    .btn-lg {
        padding: 0.75rem 1.5rem;
        font-weight: 500;
    }
    
    ul li {
        margin-bottom: 0.5rem;
    }
    
    ol li {
        margin-bottom: 0.5rem;
    }
</style>

<?php $this->endSection(); ?>