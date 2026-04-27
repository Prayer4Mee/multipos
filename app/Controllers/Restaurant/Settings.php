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
            return $this->response->setJSON([
                'error' => 'Invalid request method'
            ])->setStatusCode(400);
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
            foreach ($fieldsToSave as $key) {
                if (isset($data[$key])) {
                    $value = $data[$key];

                    $existing = $this->tenantDb->table('settings')
                                               ->where('key', $key)  // ← fixed
                                               ->get()
                                               ->getRow();

                    if ($existing) {
                        $this->tenantDb->table('settings')
                                       ->where('key', $key)  // ← fixed
                                       ->update([
                                           'value'      => $value,  // ← fixed
                                           'updated_at' => date('Y-m-d H:i:s'),
                                       ]);
                    } else {
                        $this->tenantDb->table('settings')->insert([
                            'key'        => $key,    // ← fixed
                            'value'      => $value,  // ← fixed
                            'updated_at' => date('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Settings saved successfully!',
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error'   => $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
}