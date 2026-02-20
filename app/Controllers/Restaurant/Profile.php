<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Profile extends BaseRestaurantController {
    protected $helpers = ['RevenueHelper'];

// This is profile and setting, profile uses settings btw
    public function profile()
    {
        // Get restaurant settings from database
        $settings = $this->tenantDb->table('settings')
                                ->get()
                                ->getResult();
        $settingsData = [];
        foreach ($settings as $setting) {
            $settingsData[$setting->setting_key] = $setting->setting_value;
        }

        // Get current user info
        $userInfo = $this->currentUser;

        $data = [
            'title' => 'Restaurant Profile - ' . $this->tenantConfig->restaurant_name,
            'page_title' => 'Restaurant Profile',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'settings' => (object) $settingsData,
            'user_info' => $userInfo,

            // Add real statistics
            'total_tables' => $this->tenantDb->table('restaurant_tables')->get()->getNumRows(),
            'menu_items' => $this->tenantDb->table('menu_items')->get()->getNumRows(),
            'active_orders' => $this->tenantDb->table('order_tables')->get()->getNumRows(),
            'today_revenue' => $this->getTodayRevenue() // Inherited from BaseRestaurantController
        ];
        return $this->loadTenantView('restaurant/profile', $data);
    }
    /**
     * Update restaurant profile via AJAX
     */
    public function updateProfile()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid request method'
                ])->setStatusCode(400);
        }
         $data = $this->request->getPost();

        // Fields to save to settings table
        $fieldsToSave = [
            'restaurant_name', 
            'currency', 
            'tax_rate', 
            'service_charge_rate', 
            'theme_color'
        ];
    
        try {
            foreach ($fieldsToSave as $key) {
                if (isset($data[$key])) {
                    $value = $data[$key];

                    // Check if setting already exists
                    $existing = $this->tenantDb->table('settings')
                                            ->where('setting_key', $key)
                                            ->get()
                                            ->getRow();
                    
                    if ($existing) {
                        // Update existing setting
                        $this->tenantDb->table('settings')
                                    ->where('setting_key', $key)
                                    ->update([
                                        'setting_value' => $value,
                                        'updated_at' => date('Y-m-d H:i:s')
                                    ]);
                    } else {
                        // Create new setting
                        $this->tenantDb->table('settings')
                                    ->insert([
                                        'setting_key' => $key,
                                        'setting_value' => $value,
                                        'created_at' => date('Y-m-d H:i:s'),
                                        'updated_at' => date('Y-m-d H:i:s')
                                    ]);
                    }
                }
            }

            return $this->response->setJSON([
            'success' => true,
            'message' => 'Profile updated successfully!'
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Profile update error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error' => $e->getMessage()
            ])->setStatusCode(500);
        }
    }

}