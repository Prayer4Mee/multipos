<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Services\Xendit\XenditWebhookHandler;

class Payment extends BaseRestaurantController
{
    protected $orderModel;
    
    public function test($orderId)
    {
        // URL에서 직접 orderId 추출
        if (!$orderId || $orderId === $this->tenantId) {
            $uri = $this->request->getUri();
            $segments = $uri->getSegments();
            
            if (count($segments) >= 4 && $segments[2] === 'payment') {
                $orderId = $segments[3];
            }
        }
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <title>Payment - Order #' . $orderId . '</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
                <h1><i class="fas fa-credit-card"></i> Payment Page</h1>
                <p>Order ID: ' . $orderId . '</p>
                <p>This is a working payment page.</p>
                <a href="/restaurant/jollibee/pos" class="btn btn-primary">Back to POS</a>
            </div>
        </div>
    </div>
</body>
</html>';
        
        return $this->response->setBody($html);
    }
    // Remove the constructor entirely, or use this:
    // public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    // {
    //     parent::initController($request, $response, $logger);
        
    //     // Now you can use $this->tenantDb
    //     $this->orderModel = new \App\Models\Tenant\OrderModel();
    //     $this->orderModel->setDB($this->tenantDb);
    // }
    
    /**
     * 결제 페이지
     */
    public function index($orderId)
    {
         log_message('debug', "Payment index called with orderId: " . var_export($orderId, true));
        try {
            // URL에서 직접 orderId 추출 (라우트 매개변수 문제 해결)
            $order = $this->tenantDb->table('orders as o')
                                    ->select('o.*, o.vat_amount,rt.table_number')
                                    ->join('restaurant_tables as rt', 'o.table_id = rt.id', 'left')
                                    ->where('o.id', $orderId)
                                    ->get()
                                    ->getRow();
                                    
                if (!$order) {
                throw new \Exception('Order not found');
                }
                
                                     
            // FIX: Ensure these properties exist so the view doesn't crash
            $order->vat_amount = $order->vat_amount ?? 0;
            $order->total_amount = $order->total_amount ?? 0;
            $order->order_number = $order->order_number ?? 'N/A';
            // Get Order Items
            $order->items = $this->tenantDb->table('order_items')
                                    ->where('order_id', $orderId)
                                    ->get()
                                    ->getResult();
            $order->items = $order->items ?? [];
            $data = [
                'title' => 'Payment - ' . $order->order_number,
                'page_title' => 'Payment',
                'tenant' => (object) [
                    'slug' => $this->tenantId,
                    'tenant_slug' => $this->tenantId,
                    'restaurant_name' => $this->tenantConfig->restaurant_name ?? 'Jollibee',
                    'theme_color' => $this->tenantConfig->theme_color,  // ← ADD THIS
                ],
                'tenant_slug' => $this->tenantId,
                'current_user' => $this->currentUser,
                'order' => $order,
                'items' => $order->items, //Added this
                'base_url' => base_url()

                
            ];
            
            return $this->loadTenantView('restaurant/payment', $data);
            
        } catch (\Exception $e) {
            log_message('error', 'Payment index error: ' . $e->getMessage());
            return redirect()->to(base_url("restaurant/{$this->tenantId}/pos"))
                ->with('error', 'Failed to load payment page');
        }
    }
    
    /**
     * 영수증 인쇄
     */
    public function printReceipt($orderId)
    {
        try {
            // Debug logging
            log_message('info', "🖨️ PrintReceipt - Order ID: {$orderId}, Tenant: {$this->tenantId}");

            // Validate order ID
            if (!$orderId || !is_numeric($orderId)) {
                log_message('error', "❌ Invalid order ID: {$orderId}");
                return redirect()->to(base_url("restaurant/{$this->tenantId}/pos"))
                    ->with('error', 'Invalid order ID');
            }
        
            // Added JOIN so that the table_id will show
            $order = $this->tenantDb->table('orders as o')
                                    ->select('o.*, rt.table_number')
                                    ->join('restaurant_tables as rt', 'o.table_id = rt.id', 'left')
                                    ->where('o.id', $orderId)
                                    ->get()
                                    ->getRow();

            // Join Xenditt here
            $payment = $this->tenantDb->table('payments')
                ->where('order_id', $orderId)
                ->where('status', 'paid')
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRow();

            $order->xendit_ref = $payment->xendit_payment_request_id ?? null;
            $order->payment_channel = $payment->payment_channel ?? null;
            
            if (!$order) {
                return redirect()->to(base_url("restaurant/{$this->tenantId}/pos"))
                    ->with('error', 'Order not found');
            }            
            // Get Order Items
            // 주문 아이템 가져오기
            // No join needed - item_name is already in order_items
            $order->items = $this->tenantDb->table('order_items')
                            ->where('order_id', $orderId)
                            ->get()
                            ->getResult();
            // Set defaults
            // $order->items = $order->items ?? [];
            // $order->vat_amount = $order->vat_amount ?? 0;
            // $order->service_charge = $order->service_charge ?? 0;
            // $order->cashier_name = $order->cashier_name ?? 'System';

            $data = [
                'order' => $order,
                'tenant' => (object) [
                    'restaurant_name' => $this->tenantConfig->restaurant_name ?? 'Restaurant',
                    'business_address' => $this->tenantConfig->business_address ?? '',
                    'owner_phone' => $this->tenantConfig->owner_phone ?? '',
                    'owner_email' => $this->tenantConfig->owner_email ?? '',
                    'receipt_header' => $this->tenantConfig->receipt_header ?? '',
                    'receipt_footer' => $this->tenantConfig->receipt_footer ?? '',
                    // 'theme_color' => $this->tenantConfig->theme_color ?? '#667eea'
                ],
                'tenant_slug' => $this->tenantId
            ];
            log_message('info', "✅ Rendering receipt view");
            // Get Receipt view 
            return $this->loadTenantView('restaurant/receipt', $data);
            
        } catch (\Exception $e) {
            log_message('error', 'Payment printReceipt error: ' . $e->getMessage());
            log_message('error', "❌ Stack: " . $e->getTraceAsString());
            return redirect()->to(base_url("restaurant/{$this->tenantId}/pos"))
                ->with('error', 'Failed to print receipt');
        }
    }



    // ADD Xendit here!
    /**
     * Process payment
     */
    public function processPayment()
    {
        $this->requireRole(['manager', 'cashier']);

        $rules = [
            'order_id' => 'required|integer',
            'payment_method' => 'required|in_list[cash,card,gcash,maya,mixed]',
            'amount_received' => 'required|decimal',
            'total_amount' => 'required|decimal',
            // Added this 
            'discount_type' => 'permit_empty|string',
            'discount_amount' => 'permit_empty|decimal',
            'voucher_code' => 'permit_empty|string'  
        ];
        $discountType   = $this->request->getPost('discount_type');
        $discountAmount = $this->request->getPost('discount_amount') ?? 0;

        if (!$this->validate($rules)) {
            return $this->jsonResponse(['error' => $this->validator->getErrors()], 400);
        }

        $orderId = $this->request->getPost('order_id');
        $paymentMethod = $this->request->getPost('payment_method');
        $amountReceived = $this->request->getPost('amount_received');
        $totalAmount = $this->request->getPost('total_amount');
        $discountType = $this->request->getPost('discount_type'); // I added this
        $discountAmount = $this->request->getPost('discount_amount') ?? 0; // Same with this
        $voucherCode = $this->request->getPost('voucher_code') ?? '';  // Voucher and the likes
        $changeAmount = $amountReceived - $totalAmount;

        try {
            // 주문 존재 확인
            // ============================================================================
            // FIX: Use tenantDb directly to get OBJECT, not array
            // OLD: $order = $this->orderModel->find($orderId); Returns array
            // NEW: $this->tenantDb->table(...)->getRow(); Returns object
            // ============================================================================
            $order = $this->tenantDb->table('orders')
                                    ->where('id', $orderId)
                                    ->get()
                                    ->getRow();  // This returns an object, not array!

            if (!$order) {
                return $this->jsonResponse(['error' => 'Order not found'], 404);
            }
            // Routing to correct payment method
            if ($paymentMethod === 'cash') {
                return $this->handleCashPayment($orderId, $order, $amountReceived, $totalAmount, $changeAmount, $discountType, $discountAmount, $voucherCode);
            } elseif ($paymentMethod === 'card') {
                return $this->handleCardPayment($orderId, $order, $amountReceived, $totalAmount, $changeAmount, $discountType, $discountAmount, $voucherCode);
            } elseif ($paymentMethod === 'gcash'){
                return $this->handleGCashPayment($orderId, $order, $amountReceived, $totalAmount, $changeAmount, $discountType, $discountAmount, $voucherCode);
            } elseif ($paymentMethod === 'maya'){
                return $this->handlePayMayaPayment($orderId, $order, $amountReceived, $totalAmount, $changeAmount, $discountType, $discountAmount, $voucherCode);
            } else {
                return $this->jsonResponse(['error' => 'Unknown payment method'], 400);
            }

        } catch (\Exception $e) {
            $this->tenantDb->transRollback();
            log_message('error', 'Payment processPayment error: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }
    

    /**
     * Process cash payment
     */
    private function handleCashPayment($orderId, $order, $amountReceived, $totalAmount, $changeAmount, $discountType, $discountAmount, $voucherCode = '')
    {
        $this->tenantDb->transStart();
        // 1. Create payment record
        $this->tenantDb->table('payments')->insert([
            'order_id' => $orderId,
            'payment_method' => 'cash',
            'amount' => $totalAmount,
            'status' => 'paid',
            'paid_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s')
        ]);

        // Determine new status based on current status
        if ($order->status === 'served') {
            $newStatus = 'completed';
        } elseif ($order->status === 'created') {
            $newStatus = 'pending';
        } else {
            $newStatus = $order->status;  // Keep current status
        }

        // 2. Update Order
        $updateData = [
            'payment_method' => 'cash',
            'amount_received' => $amountReceived,
            'change_amount' => $changeAmount,
            'payment_status' => 'paid', // Immediately paid for cash
            'completed_at' => date('Y-m-d H:i:s'),
            'discount_type' => $discountType,
            'discount_amount' => $discountAmount,
            'voucher_code' => $voucherCode,  // SAVE THE CODE
            'status' => $newStatus 
        ];
        
        // $this->orderModel->update($orderId, $updateData);
        $this->tenantDb->table('orders')
                    ->where('id', $orderId)
                    ->update($updateData);

        $this->tenantDb->transComplete();

        if ($this->tenantDb->transStatus() === false) {
            throw new \Exception('Transaction Failed');
        }
        // Result after all that logic

        log_message('info', "✅ Cash payment processed for Order #{$orderId}");

        return $this->jsonResponse([
            'success' => true,
            'message' => 'Cash payment processed',
            'change_amount' => $changeAmount,
            'order_id' => $orderId
        ]);
    }

    /**
     * Handle Card Payment (Synchronous)
     * Process card payment
     * WHY: Card reader is local/terminal, no external API needed
     */
    private function handleCardPayment($orderId, $order, $amountReceived, $totalAmount, $changeAmount, $discountType, $discountAmount, $voucherCode = '')
    {
         $this->tenantDb->transStart();
        // No more simulation
        // 1. Create payment record
        $this->tenantDb->table('payments')->insert([
            'order_id' => $orderId,
            'payment_method' => 'card',
            'amount' => $totalAmount,
            'status' => 'paid',
            'paid_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s')
        ]);
        // Determine new status based on current status
        if ($order->status === 'served') {
            $newStatus = 'completed';
        } elseif ($order->status === 'created') {
            $newStatus = 'pending';
        } else {
            $newStatus = $order->status;  // Keep current status
        }
        // 2. Update Order
        $updateData = [
            'payment_method' => 'card',
            'amount_received' => $amountReceived,
            'change_amount' => $changeAmount,
            'payment_status' => 'paid',  // Immediately 'paid' for card
            'completed_at' => date('Y-m-d H:i:s'),
            'discount_type' => $discountType,
            'discount_amount' => $discountAmount,
            'voucher_code' => $voucherCode,  // SAVE THE CODE
            'card_auth_code' => 'AUTH' . time(),  // Generate auth code
            'status' => $newStatus  
            
        ];

        // $this->orderModel->update($orderId, $updateData);
        // Use the model or direct update
        $this->tenantDb->table('orders')
                    ->where('id', $orderId)
                    ->update($updateData);

        $this->tenantDb->transComplete();   

        if ($this->tenantDb->transStatus() === false) {
            throw new \Exception('Transaction failed');
        }

        log_message('info', "✅ Card payment processed for Order #{$orderId}");

        return $this->jsonResponse([
            'success' => true,
            'message' => 'Card payment processed',
            'change_amount' => $changeAmount,
            'order_id' => $orderId
        ]);


    }

    /**
     * Handle GCash Payment (Asynchronous via Xendit)
     * Process GCash payment
     * WHY: GCash is external, goes through Xendit API, payment status comes from webhook
     */
    private function handleGCashPayment($orderId, $order, $amountReceived, $totalAmount, $changeAmount, $discountType, $discountAmount, $voucherCode = '')
    {
        $externalId = 'ORDER-' . $orderId . '-' . time();

        // Determine new status based on current status
        if ($order->status === 'served') {
            $newStatus = 'completed';
        } elseif ($order->status === 'created') {
            $newStatus = 'pending';
        } else {
            $newStatus = $order->status;  // Keep current status
        }

        // Create Xendit invoice for GCash (External Id in payload)
        $xenditPayload = [
            'external_id' => $externalId,  // Use variable, not new timestamp
            'amount' => (int)$totalAmount,
            'payer_email' => $order->customer_email ?? 'customer@example.com',
            'description' => "GCash Payment - Order #{$order->order_number}",
            'payment_methods' => ['GCASH'],  //  Xendit payment method
            'success_redirect_url' => base_url("restaurant/{$this->tenantId}/payment/success/{$orderId}"),
            'failure_redirect_url' => base_url("restaurant/{$this->tenantId}/payment/failed/{$orderId}"),
        ];
        log_message('info', "💳 Processing PayMaya payment for Order #{$orderId}, Amount: ₱{$totalAmount}");

        // Call Xendit API
        $response = $this->callXenditAPI('invoices', $xenditPayload);

        if ($response && isset($response['invoice_url'])) {
            // Mark as pending (will be confirmed by webhook)
            // Generate QR code from invoice URL
            $qrCodeBase64 = $this->generateQRCode($response['invoice_url']);

            $this->tenantDb->transStart();

            // 1. Create payment record in payments table
            $this->tenantDb->table('payments')->insert([
                'order_id' => $orderId,
                'payment_method' => 'gcash',
                'amount' => $totalAmount,
                'status' => 'pending',
                'xendit_payment_request_id' => $response['id'],  // This is the Xendit invoice ID
                'external_id' => $externalId,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // 2. Update order with payment pending status
            $this->tenantDb->table('orders')
                        ->where('id', $orderId)
                        ->update([
                            'payment_method' => 'gcash',
                            'payment_status' => 'pending',
                            'discount_type' => $discountType,
                            'discount_amount' => $discountAmount,
                            'voucher_code' => $voucherCode,
                            'status' => $newStatus
                        ]);

            $this->tenantDb->transComplete();
            log_message('info', "✅ PayMaya payment initiated for Order #{$orderId}");

            // Redirect QR code and redirect to GCash payment page
            return $this->jsonResponse([
                'success' => true,
                // ✅ Return QR code to show on POS
                'qr_code' => $qrCodeBase64,
                'redirect_url' => $response['invoice_url'],
                'message' => 'Redirecting to GCash...'
            ]);
        }
        log_message('error', "❌ Failed to create PayMaya payment for Order #{$orderId}");
        return $this->jsonResponse(['error' => 'Failed to create GCash payment'], 500);
    }

    /**
     * Handle PayMaya Payment (Asynchronous via Xendit)
     * Process Maya payment
     * WHY: Same as GCash - external, goes through Xendit, webhook confirms payment
     */
    private function handlePayMayaPayment($orderId, $order, $amountReceived, $totalAmount, $changeAmount, $discountType, $discountAmount, $voucherCode = '')
    {
        // Maya API integration
        $externalId = 'ORDER-' . $orderId . '-' . time();

        // Determine new status based on current status
        if ($order->status === 'served') {
            $newStatus = 'completed';
        } elseif ($order->status === 'created') {
            $newStatus = 'pending';
        } else {
            $newStatus = $order->status;  // Keep current status
        }

        // Create Xendit invoice for PayMaya
        $xenditPayload = [
            'external_id' => $externalId,
            'amount' => (int)$totalAmount,
            'payer_email' => $order->customer_email ?? 'customer@example.com',
            'description' => "PayMaya Payment - Order #{$order->order_number}",
            'payment_methods' => ['PAYMAYA'],  //  Xendit payment method for PayMaya
            'success_redirect_url' => base_url("restaurant/{$this->tenantId}/payment/success/{$orderId}"),
            'failure_redirect_url' => base_url("restaurant/{$this->tenantId}/payment/failed/{$orderId}"),
        ];
        log_message('info', "💳 Processing PayMaya payment for Order #{$orderId}, Amount: ₱{$totalAmount}");

        // Call Xendit API
        $response = $this->callXenditAPI('invoices', $xenditPayload);

        if ($response && isset($response['invoice_url'])) {
            // Generate QR code
            $qrCodeBase64 = $this->generateQRCode($response['invoice_url']);

            // Mark as pending (will be confirmed by webhook)
            $this->tenantDb->transStart();

            // 1. Create payment record for PayMaya
            $this->tenantDb->table('payments')->insert([
                'order_id' => $orderId,
                'payment_method' => 'maya',
                'amount' => $totalAmount,
                'status' => 'pending',
                'xendit_payment_request_id' => $response['id'],  // Webhook will find this
                'external_id' => $externalId,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // 2. Update order
            $this->tenantDb->table('orders')
                ->where('id', $orderId)
                ->update([
                    'payment_method' => 'maya',
                    'payment_status' => 'pending',  // Waiting for webhook
                    'discount_type' => $discountType,
                    'discount_amount' => $discountAmount,
                    'voucher_code' => $voucherCode,  // SAVE THE CODE
                    'status' => $newStatus 
                ]);

            $this->tenantDb->transComplete();
            
            log_message('info', "✅ PayMaya payment initiated for Order #{$orderId}");

            // Redirect user to PayMaya payment page
            return $this->jsonResponse([
                'success' => true,
                'qr_code' => $qrCodeBase64,
                'redirect_url' => $response['invoice_url'],
                'message' => 'Redirecting to PayMaya...'
            ]);
        }
        log_message('error', "❌ Failed to create PayMaya payment for Order #{$orderId}");
        return $this->jsonResponse(['error' => 'Failed to create PayMaya payment'], 500);

    }
    /**
     * Check payment status (for polling in async payments)
     */
    public function checkPaymentStatus()
    {
        try {
            $orderId = $this->request->getGet('order_id');
            if (!$orderId) {
                return $this->jsonResponse(['error' => 'Order Id required'], 400);
            }

            $order = $this->tenantDb->table('orders')
                                    ->where('id', $orderId)
                                    // ->orderBy('id', 'DESC') // Get the latest payment attempt
                                    ->get()
                                    ->getRow();

            if (!$order) {
                return $this->jsonResponse(['error' => 'Order not found'], 404);
            }
            
            log_message('debug', "Checking payment status for Order #{$orderId}: {$order->payment_status}");

            return $this->jsonResponse([
                    'success' => true,
                    'order_id' => $orderId,
                    'payment_status' => $order->payment_status,
                    'payment_method' => $order->payment_method,
                    'completed_at' => $order->completed_at,
                    'total_amount' => $order->total_amount,
                    'discount_type' => $order->discount_type,
                    'discount_amount' => $order->discount_amount,
                    'order' => $order  // Include full order
        ]);
        } catch (\Exception $e) {
            log_message('error', 'checkPaymentStatus error: ' . $e->getMessage());
            return $this->jsonResponse(['error' => $e->getMessage()], 500);
        }
    }
    /**
     * Payment Success Redirect (called after customer completes payment)
     */
    public function paymentSuccess($orderId)
    {
        try {
            log_message('info', "✅ Payment Success - Order: {$orderId}");
            
            $order = $this->tenantDb->table('orders')
                                    ->where('id', $orderId)
                                    ->get()
                                    ->getRow();
            
            if (!$order) {
                return redirect()->to(base_url("restaurant/{$this->tenantId}/pos"))
                    ->with('error', 'Order not found');
            }
            
            // If still pending, wait for webhook
            if ($order->payment_status === 'pending') {
                sleep(2);
                $order = $this->tenantDb->table('orders')
                                        ->where('id', $orderId)
                                        ->get()
                                        ->getRow();
            }
            
            $data = [
                'order' => $order,
                'tenant_slug' => $this->tenantId,
                'tenant' => $this->tenantConfig
            ];
            
            return $this->loadTenantView('restaurant/payment-success', $data);
            
        } catch (\Exception $e) {
            log_message('error', 'Payment Success Error: ' . $e->getMessage());
            return redirect()->to(base_url("restaurant/{$this->tenantId}/pos"))
                ->with('error', 'An error occurred');
        }
    }

    /**
     * Payment Failed Redirect (called if customer cancels payment)
     */
    public function paymentFailed($orderId)
    {
        try {
            log_message('info', "❌ Payment Failed - Order: {$orderId}");
            
            $order = $this->tenantDb->table('orders')
                                    ->where('id', $orderId)
                                    ->get()
                                    ->getRow();
            
            if (!$order) {
                return redirect()->to(base_url("restaurant/{$this->tenantId}/pos"))
                    ->with('error', 'Order not found');
            }
            
            $data = [
                'order' => $order,
                'tenant_slug' => $this->tenantId,
                'tenant' => $this->tenantConfig
            ];
            
            return $this->loadTenantView('restaurant/payment-failed', $data);
            
        } catch (\Exception $e) {
            log_message('error', 'Payment Failed Error: ' . $e->getMessage());
            return redirect()->to(base_url("restaurant/{$this->tenantId}/pos"))
                ->with('error', 'An error occurred');
        }
    }

    /**
     * Generate BIR receipt number
     */
    private function generateReceiptNumber(): string
    {
        $prefix = $this->tenantConfig->receipt_prefix ?? 'OR';
        $date = date('Ymd');
        
        $lastReceipt = $this->tenantDb->table('payments')
                                     ->where('official_receipt_number LIKE', "{$prefix}{$date}%")
                                     ->orderBy('official_receipt_number', 'DESC')
                                     ->limit(1)
                                     ->get()
                                     ->getRow();

        if ($lastReceipt) {
            $lastNumber = intval(substr($lastReceipt->official_receipt_number, -6));
            $newNumber = str_pad($lastNumber + 1, 6, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '000001';
        }

        return $prefix . $date . $newNumber;
    }
    
    /**
     * Xendit Webhook Callback Handler
     * Route: post('restaurant/(:segment)/payment/xendit-callback', 'Payment::xenditCallback/$1')
     */
    
    public function xenditCallback($tenantSlug)
    {
        // Bypass CSRF for webhooks
        $this->request->csrf_ignore = true;
        
        try {
        // Get webhook payload
        $payload = $this->request->getJSON(true) ?? [];
        
        log_message('info', '📨 [XENDIT] Webhook received for tenant: ' . $tenantSlug);
        log_message('debug', '📦 [XENDIT] Payload: ' . json_encode($payload));
        
        // Delegate to webhook handler service
        $handler = new XenditWebhookHandler($this->tenantDb, $tenantSlug);
        $result = $handler->process($payload);
        
        // Return appropriate status code
        return $this->response->setStatusCode($result['status'])->setJSON([
            'success' => $result['success'],
            'message' => $result['message']
        ]);
        
        } catch (\Exception $e) {
            log_message('error', '❌ [XENDIT] Exception: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['error' => $e->getMessage()]);
        }
    }
    // QR GENERATOR LMAO
    private function generateQRCode($url, $size = 300)
    {
        try {
            // Use Google Charts QR Code API (completely free, no library needed)
            $encodedUrl = urlencode($url);
            $qrImageUrl = "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$encodedUrl}";
            
            // Fetch the QR image and convert to base64
            $qrImage = file_get_contents($qrImageUrl);
            if ($qrImage === false) {
                log_message('error', 'Failed to fetch QR code from QR server');
                return null;
            }
            $base64 = base64_encode($qrImage);
            
            log_message('info', '✅ QR Code generated from Google Charts');
            
            return 'data:image/png;base64,' . $base64;
            
        } catch (\Exception $e) {
            log_message('error', '❌ QR Code generation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Call Xendit API
     * WHY: Centralized API calling (easier to debug, reusable)
     */
    private function callXenditAPI($endpoint, $data)
    {
        $apiKey = getenv('XENDIT_SECRET_KEY');
        if (!$apiKey) {
            log_message('error', '[XENDIT] No API key configured in .env');
            return null;
        }

        $apiUrl = 'https://api.xendit.co/' . $endpoint;
        log_message('debug', "[XENDIT] Calling {$endpoint} with data: " . json_encode($data));
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $apiUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode($apiKey . ':')
            ],
            CURLOPT_SSL_VERIFYPEER => false,  // For development - remove in production | disables SSL certificate verification, allowing connections to untrusted or self-signed servers
            CURLOPT_TIMEOUT => 30,
        ]);

        $response = curl_exec($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $curlError = curl_error($curl);
        curl_close($curl);

        log_message('debug', "[XENDIT] API Response (HTTP {$httpCode}): " . $response);

        $decodedResponse = json_decode($response, true);

        if ($httpCode >= 400)
            log_message("error", "[XENDIT] API Error {$httpCode}: ". json_encode($decodedResponse));

        return $decodedResponse;
    }

//     public function xenditCallback($tenantSlug)
// {
//     log_message('info', 'Xendit callback hit for tenant: ' . $tenantSlug);

//     return $this->response->setJSON([
//         'success' => true
//     ]);
// }
    

}