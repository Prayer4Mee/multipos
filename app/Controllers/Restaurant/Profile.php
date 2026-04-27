<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Profile extends BaseRestaurantController
{
    protected $helpers = ['RevenueHelper'];

    public function profile()
    {
        $settings = $this->tenantDb->table('settings')
                                ->get()
                                ->getResult();
        $settingsData = [];
        foreach ($settings as $setting) {
            $settingsData[$setting->key] = $setting->value;  // ← fixed
        }

        $data = [
            'title'          => 'Restaurant Profile - ' . $this->tenantConfig->restaurant_name,
            'page_title'     => 'Restaurant Profile',
            'tenant'         => $this->tenantConfig,
            'tenant_slug'    => $this->tenantId,
            'current_user'   => $this->currentUser,
            'settings'       => (object) $settingsData,
            'user_info'      => $this->currentUser,
            'total_tables'   => $this->tenantDb->table('restaurant_tables')->get()->getNumRows(),
            'menu_items'     => $this->tenantDb->table('menu_items')->get()->getNumRows(),
            'active_orders'  => $this->tenantDb->table('order_tables')->get()->getNumRows(),
            'today_revenue'  => $this->getTodayRevenue(),
        ];

        return $this->loadTenantView('restaurant/profile', $data);
    }

    public function updateProfile()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON([
                'error' => 'Invalid request method'
            ])->setStatusCode(400);
        }

        $data = $this->request->getPost();

        $fieldsToSave = [
            'restaurant_name',
            'currency',
            'tax_rate',
            'service_charge_rate',
            'theme_color',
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
                'message' => 'Profile updated successfully!',
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Profile update error: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'error'   => $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
}