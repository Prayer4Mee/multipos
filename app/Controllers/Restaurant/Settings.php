<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Settings extends BaseRestaurantController
{
    public function settings()
    {
        $settings = $this->tenantDb->table('settings')
                                ->get()
                                ->getResult();
        $settingsData = [];
        foreach ($settings as $setting) {
            $settingsData[$setting->key] = $setting->value;  // ← fixed
        }

        $data = [
            'title'        => 'Settings - ' . $this->tenantConfig->restaurant_name,
            'page_title'   => 'Settings',
            'tenant'       => $this->tenantConfig,
            'tenant_slug'  => $this->tenantId,
            'current_user' => $this->currentUser,
            'settings'     => (object) $settingsData,
        ];

        return $this->loadTenantView('restaurant/settings', $data);
    }

    public function saveSettings()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $data = $this->request->getPost();

        $fieldsToSave = [
            'restaurant_name', 'business_type', 'currency', 'timezone',
            'vat_rate', 'service_charge_rate', 'min_order_amount', 'delivery_fee',
            'owner_name', 'owner_email', 'owner_phone', 'business_address',
            'theme_color', 'receipt_header', 'receipt_footer', 'auto_print_receipt',
            'tin_number', 'bir_permit_number', 'vat_registered'
        ];

        try {
            // ── Save to tenant's settings table ──────────────────
            foreach ($fieldsToSave as $key) {
                if (isset($data[$key])) {
                    $existing = $this->tenantDb->table('settings')
                                            ->where('key', $key)
                                            ->get()
                                            ->getRow();
                    if ($existing) {
                        $this->tenantDb->table('settings')
                                    ->where('key', $key)
                                    ->update([
                                        'value'      => $data[$key],
                                        'updated_at' => date('Y-m-d H:i:s'),
                                    ]);
                    } else {
                        $this->tenantDb->table('settings')->insert([
                            'key'        => $key,
                            'value'      => $data[$key],
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            // ── Sync key fields back to multiposdb.tenants ───────
            // These are the columns that actually exist in multiposdb.tenants
            $masterSyncFields = [];

            $tenantColumns = [
                'restaurant_name',
                'business_type', 
                'owner_name',
                'owner_email',
                'owner_phone',
                'business_address',
                'tin_number',
                'vat_registered',
                'bir_permit_number',
                'theme_color',
                'timezone',
                'currency',
            ];

            foreach ($tenantColumns as $col) {
                if (isset($data[$col]) && $data[$col] !== '') {
                    $masterSyncFields[$col] = $data[$col];
                }
            }

            if (!empty($masterSyncFields)) {
                $masterDb = \Config\Database::connect('default');
                $masterDb->table('tenants')
                        ->where('tenant_slug', $this->tenantId)
                        ->update($masterSyncFields);

                log_message('info', "Synced tenant [{$this->tenantId}] to multiposdb.tenants: " 
                    . implode(', ', array_keys($masterSyncFields)));
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Settings saved successfully!',
            ]);

        } catch (\Exception $e) {
            log_message('error', 'saveSettings error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error'   => $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
}