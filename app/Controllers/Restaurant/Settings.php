<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Settings extends BaseRestaurantController
{

// Note: Settings down here
// Good News: dalawang method lang need ko ahahahaha
    public function settings()
    {   
        // Took a copy from method profile
        // Get restaurant settings from database
        $settings = $this->tenantDb->table('settings')
                                ->get()
                                ->getResult();
        foreach ($settings as $setting) {
            $settingsData[$setting->setting_key] = $setting->setting_value;
        }
        $data = [
            'title' => 'Settings - ' . $this->tenantConfig->restaurant_name,
            'page_title' => 'Settings',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'settings' => (object) $settingsData // Converts the array directly to an object on the fly
            // 'settings' => $this->getSettings() // Load all settings as key-value sds
        ];
        return $this->loadTenantView('restaurant/settings', $data);
    }
    /**
     * Save your settings whenever you edit 
     */
    public function saveSettings()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid request method'
                ])->setStatusCode(400);
        }
        // Use getPost() instead of getJSON()
        $data = $this->request->getPost();
            // Determine if settings table has tenant_id column to avoid SQL errors
            $hasTenantColumn = false;
            try {
                $fields = $this->tenantDb->getFieldNames('settings');
                $hasTenantColumn = in_array('tenant_id', $fields, true);
            } catch (\Exception $e) {
                $hasTenantColumn = false;
            }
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

                        // Check if setting already exists (tenant-scoped when possible)
                        $builder = $this->tenantDb->table('settings')->where('setting_key', $key);
                        if ($hasTenantColumn) {
                            $builder->where('tenant_id', $this->tenantId);
                        }
                        $existing = $builder->get()->getRow();

                        if ($existing) {
                            // Update existing setting (tenant-scoped when applicable)
                            $updateBuilder = $this->tenantDb->table('settings')->where('setting_key', $key);
                            if ($hasTenantColumn) {
                                $updateBuilder->where('tenant_id', $this->tenantId);
                            }
                            $updateBuilder->update([
                                'setting_value' => $value,
                                'updated_at' => date('Y-m-d H:i:s')
                            ]);
                        } else {
                            // Create new setting; include tenant_id only if column exists
                            $insertData = [
                                'setting_key' => $key,
                                'setting_value' => $value,
                                'created_at' => date('Y-m-d H:i:s'),
                                'updated_at' => date('Y-m-d H:i:s')
                            ];
                            if ($hasTenantColumn) {
                                $insertData['tenant_id'] = $this->tenantId;
                            }
                            $this->tenantDb->table('settings')->insert($insertData);
                        }
                }
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Settings saved successfully!'
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage()
                ])->setStatusCode(500);
        }
    }
}