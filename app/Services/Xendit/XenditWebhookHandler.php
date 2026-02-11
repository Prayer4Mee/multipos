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
            log_message('info', '📨 [XENDIT] Webhook received for tenant: ' . $this->tenantId);
            log_message('info', '📦 [XENDIT] Payload: ' . json_encode($payload));
            
            // Validate payload
            $validation = $this->validatePayload($payload);
            if (!$validation['valid']) {
                return [
                    'status' => 400,
                    'success' => false,
                    'message' => $validation['error']
                ];
            }
            
            // Extract payment data
            $paymentData = $this->extractPaymentData($payload);
            
            // Find payment record
            $payment = $this->findPayment($paymentData['paymentRequestId']);
            if (!$payment) {
                log_message('warning', "⚠️ [XENDIT] Payment not found: {$paymentData['paymentRequestId']}");
                return [
                    'status' => 404,
                    'success' => false,
                    'message' => 'Payment not found'
                ];
            }
            
            // Update records
            $updateResult = $this->updatePaymentAndOrder($payment, $paymentData);
            if (!$updateResult) {
                return [
                    'status' => 500,
                    'success' => false,
                    'message' => 'Database update failed'
                ];
            }
            
            log_message('info', '✅ [XENDIT] Webhook processed successfully');
            return [
                'status' => 200,
                'success' => true,
                'message' => 'Webhook processed'
            ];
            
        } catch (\Exception $e) {
            log_message('error', '❌ [XENDIT] Exception: ' . $e->getMessage());
            log_message('error', '❌ [XENDIT] Stack: ' . $e->getTraceAsString());
            return [
                'status' => 500,
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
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
            'paymentRequestId' => $data['id'],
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
    
    /**
     * Update payment and order records
     */
    protected function updatePaymentAndOrder($payment, array $paymentData): bool
{
    $this->db->transStart();
    
    try {
        $paymentStatus = $this->mapXenditStatus($paymentData['status']);
        
        // 1. Update the Payment record with the new columns
        $this->db->table('payments')
                ->where('id', $payment->id)
                ->update([
                    'status'          => $paymentStatus,
                    'xendit_status'   => $paymentData['status'],
                    'payment_channel' => $paymentData['paymentChannel'], // Captured from webhook
                    'paid_at'         => $paymentData['paidAt'] ?? date('Y-m-d H:i:s'),
                    'external_id'     => $paymentData['externalId'],     // For easier reconciliation
                    'updated_at'      => date('Y-m-d H:i:s')
                ]);
        
        // 2. Update the Order record
        $order = $this->db->table('orders')
                         ->where('id', $payment->order_id)
                         ->get()
                         ->getRow();
        
        if ($order) {
            $orderUpdate = [
                'payment_status' => $paymentStatus,
                'updated_at'     => date('Y-m-d H:i:s')
            ];
            
            // Logic: Mark order as 'completed' only if it's already been served
            if ($paymentStatus === 'paid' && $order->status === 'served') {
                $orderUpdate['status'] = 'completed';
                $orderUpdate['completed_at'] = date('Y-m-d H:i:s');
            }
            
            $this->db->table('orders')
                    ->where('id', $payment->order_id)
                    ->update($orderUpdate);
        }
        
        $this->db->transComplete();
        return $this->db->transStatus() !== false;
        
    } catch (\Exception $e) {
        $this->db->transRollback();
        throw $e;
    }
}
    
    /**
     * Map Xendit status to our status
     */
    protected function mapXenditStatus(string $xenditStatus): string
    {
        return match($xenditStatus) {
            'PAID', 'SETTLED' => 'paid',
            'FAILED', 'EXPIRED' => 'failed',
            default => 'pending'
        };
    }
}