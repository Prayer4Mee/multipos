<?php
// app/Views/restaurant/payment-success.php
$this->extend('restaurant/layout');
$this->section('content');
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <!-- Success Alert -->
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <div class="text-center mb-3">
                    <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745;"></i>
                </div>
                
                <h2 class="alert-heading text-center">
                    Payment Successful!
                </h2>
                
                <hr>
                
                <p class="text-center">
                    <strong>Order #<?php echo htmlspecialchars($order->order_number); ?></strong>
                </p>
                <p class="text-center text-muted">
                    Your payment has been processed successfully.
                </p>
                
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
                                <td><strong>Amount Paid:</strong></td>
                                <td><strong class="text-success">₱<?php echo number_format($order->total_amount, 2); ?></strong></td>
                            </tr>
                            <tr>
                                <td><strong>Payment Method:</strong></td>
                                <td><?php echo ucfirst($order->payment_method); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td><span class="badge bg-success"><?php echo ucfirst($order->status); ?></span></td>
                            </tr>
                            <tr>
                                <td><strong>Date & Time:</strong></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($order->completed_at ?? $order->updated_at)); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="mt-4 text-center">
                    <a href="<?php echo base_url("restaurant/{$tenant_slug}/pos"); ?>" class="btn btn-primary btn-lg me-2">
                        <i class="fas fa-home"></i> Back to POS
                    </a>
                    <a href="<?php echo base_url("restaurant/{$tenant_slug}/payment/{$order->id}/receipt"); ?>" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-receipt"></i> Print Receipt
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
        border: 1px solid #e0e0e0;
        border-radius: 8px;
    }
    
    .btn-lg {
        padding: 0.75rem 1.5rem;
        font-weight: 500;
    }
</style>

<?php $this->endSection(); ?>