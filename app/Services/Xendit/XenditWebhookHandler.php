<?php

namespace App\Services\Xendit;

use CodeIgniter\Database\BaseConnection;

/**
 * Xendit Webhook Handler Service
 * 
 * Handles webhook callbacks from Xendit payment gateway.
 * Separate from Payment controller for:
 * - Single Responsibility (only handles webhooks)
 * - Easy testing (can test independently)
 * - Easy debugging (dedicated webhook logic)
 * - Reusability (can be used by other controllers)
 */
class XenditWebhookHandler
{
    protected $db;
    protected $tenantId;
    protected $logger;
    
    public function __construct(BaseConnection $db, string $tenantId)
    {
        $this->db = $db;
        $this->tenantId = $tenantId;
    }
    
    /**
     * Process webhook payload from Xendit
     * 
     * @param array $payload Webhook payload from Xendit
     * @return array ['status' => HTTP_CODE, 'success' => bool, 'message' => string]
     */
    public function process(array $payload): array
    {
        try {
            log_message('info', '📨 [XENDIT] Raw Webhook: ' . json_encode($payload));
            
            // Handle TWO different webhook formats from Xendit
            $isNewFormat = isset($payload['event']) && isset($payload['data']);
            $isLegacyFormat = isset($payload['id']) && isset($payload['status']) && !isset($payload['event']);

            if ($isNewFormat){
                return $this->processNewFormat($payload);
            } else if ($isLegacyFormat) {
                return $this->processLegacyFormat($payload);
            } else {
                return [
                    'status' => 400,
                    'success' => false,
                    'message' => 'Unknown webhook format'
                ];
            }
        } catch (\Exception $e) {
            log_message('error', '[XENDIT] Exception: ' . $e->getMessage());
                return [
                    'status' => 500,
                    'success' => false,
                    'message' => $e->getMessage()
                ];
        }
    }
    /**
     * Process new format webhooks (payment.succeed)
     * Used for GCash, PayMaya, E-wallets, etc.
     */
    protected function processNewFormat(array $payload): array {
        if (!isset($payload['data'])) {
            return [
                'status' => 400,
                'success' => false,
                'message' => 'Missing data field'
            ];
        }
        $data = $payload['data'];

        // Use payment_id instead of id
        $paymentRequestId = $data['payment_request_id'] ?? $data['id'] ?? null;

        if (!$paymentRequestId) {
            log_message('error', '[XENDIT] No payment_request id or id found');
            return [
                'status' => 400,
                'success' => false,
                'message' => 'Missing payment_request_id'
            ];
        }
        log_message('info', "🔍 [XENDIT] Looking for payment: {$paymentRequestId}");

        // Find payment using payment_request_id
        $payment = $this->db->table('payments')
                            ->where('xendit_payment_request_id', $paymentRequestId)
                            ->get()
                            ->getRow();
        if (!$payment) {
            log_message('warning', "[XENDIT] Payment not found: {$paymentRequestId}");
            return [
                'status' => 404,
                'success' => false,
                'message' => 'Payment not found'
            ];
        }
        // Extract payment data
        $paymentData = [
            'paymentRequestId' => $paymentRequestId,
            'status' => strtoupper($data['status'] ?? ''), 
            // [ "ACCEPTING_PAYMENTS", "REQUIRES_ACTION", "AUTHORIZED", "CANCELED", "EXPIRED", "SUCCEEDED", "FAILED" ]
            'amount' => $data['amount'] ?? 0,
            'paidAmount' => $data['paid_amount'] ?? $data['amount'] ?? 0,
            'paidAt' => $data['created'] ?? date('Y-m-d H:i:s'),
            'paymentMethod' => $data['payment_method']['type'] ?? null,
            'paymentChannel' => $data['payment_method']['over_the_counter']['channel_code'] ?? null
        ];
        return $this->updatePaymentAndOrder($payment, $paymentData);
    }

    /**
     * Process Legacy Format webhooks (invoice.paid, invoice.expired)
     * Used for: Bank Transfer invoices
     */
    protected function processLegacyFormat(array $payload): array {
        $externalId = $payload['external_id'] ?? null;

        if (!$externalId) {
            log_message('warning', "[XENDIT] Payment not found: {$paymentRequestId}");
            return [
                'status' => 400,
                'succes' => false,
                'message' => 'Missing external_id'
            ];
        }
        // Find payment by external_id
        $payment = $this->db->table('payments')
                           ->where('external_id', $externalId)
                           ->get()
                           ->getRow();

         if (!$payment) {
            log_message('warning', "[XENDIT] Invoice not found: {$externalId}");
            return [
                'status' => 404,
                'success' => false,
                'message' => 'Invoice not found'
            ];
        }
        $paymentData = [
            'paymentRequestId' => $payload['id'],
            'status' => strtoupper($payload['status'] ?? ''),
            // [ "ACCEPTING_PAYMENTS", "REQUIRES_ACTION", "AUTHORIZED", "CANCELED", "EXPIRED", "SUCCEEDED", "FAILED" ]
            'amount' => $payload['amount'] ?? 0,
            'paidAmount' => $payload['paid_amount'] ?? $payload['amount'] ?? 0,
            'paidAt' => $payload['paid_at'] ?? date('Y-m-d H:i:s'),
            'paymentChannel' => $payload['payment_channel'] ?? null,
        ];
        return $this->updatePaymentAndOrder($payment, $paymentData);
    }

    /**
     * Update payment and order records
     */
    protected function updatePaymentAndOrder($payment, array $paymentData): array
    {
        $this->db->transStart();
        
        try {
            $paymentStatus = $this->mapXenditStatus($paymentData['status']);
            
            log_message('info', "🔄 [XENDIT] Updating payment. Status: {$paymentData['status']} → {$paymentStatus}");
            
            // Update payments table
            $this->db->table('payments')
                    ->where('id', $payment->id)
                    ->update([
                        'status' => $paymentStatus,
                        'xendit_status' => $paymentData['status'],
                        'paid_at' => $paymentData['paidAt'],
                        'payment_channel' => $paymentData['paymentChannel'] ?? null,
                        'updated_at' => date('Y-m-d H:i:s')
                    ]);
            
            // Update orders table
            $order = $this->db->table('orders')
                             ->where('id', $payment->order_id)
                             ->get()
                             ->getRow();
            
            if ($order) {
                $orderUpdate = [
                    'payment_status' => $paymentStatus,
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                if ($paymentStatus === 'paid' && $order->status === 'served') {
                    $orderUpdate['status'] = 'completed';
                    $orderUpdate['completed_at'] = date('Y-m-d H:i:s');
                }
                
                $this->db->table('orders')
                        ->where('id', $payment->order_id)
                        ->update($orderUpdate);
            }
            
            $this->db->transComplete();
            
            if ($this->db->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }
            
            log_message('info', "✅ [XENDIT] Payment updated - Order #{$payment->order_id} now {$paymentStatus}");
            
            return [
                'status' => 200,
                'success' => true,
                'message' => 'Webhook processed successfully'
            ];
            
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', '❌ [XENDIT] Update failed: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Map Xendit status to our status
     */
    protected function mapXenditStatus(string $xenditStatus): string
    {
        log_message('debug', "[XENDIT] Mapping status: {$xenditStatus}");
        return match($xenditStatus) {
            // Payment succeeded
            'PAID', 'SETTLED', 'INVOICE_PAID', 'SUCCESS', 'COMPLETED' => 'paid',
            // Payment failed
            'FAILED', 'EXPIRED', 'CANCELLED', 'REJECTED' => 'failed',
            // Still processing
            'PENDING', 'PROCESSING' => 'pending',
            default => 'pending'
        };
    }
    /** 
    * Not used codes I wonder why
    * 
    *
    *
    */

    /**
     * Validate webhook payload structure
     */
    protected function validatePayload(array $payload): array
    {
        if (empty($payload)) {
            return ['valid' => false, 'error' => 'Empty payload'];
        }
        
        if (!isset($payload['data'])) {
            return ['valid' => false, 'error' => 'Missing data field'];
        }
        
        $data = $payload['data'];
        if (empty($data['id']) || empty($data['status'])) {
            return ['valid' => false, 'error' => 'Missing id or status'];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Extract payment information from Xendit payload
     */
    protected function extractPaymentData(array $payload): array
    {
        $data = $payload['data'];
        
        return [
            'paymentRequestId' => $data['payment_request_id'],
            'status' => $data['status'],
            'externalId' => $data['external_id'] ?? null,
            'paidAt' => $data['paid_at'] ?? null,
            'paymentMethod' => $data['payment_method'] ?? null,
            'paymentChannel' => $data['payment_channel'] ?? null,
            'amount' => $data['amount'] ?? 0,
        ];
    }
    
    /**
     * Find payment record by Xendit ID
     */
    protected function findPayment(string $paymentRequestId)
    {
        return $this->db->table('payments')
                       ->where('xendit_payment_request_id', $paymentRequestId)
                       ->get()
                       ->getRow();
    }
    
    
}