<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Menu extends BaseRestaurantController {
// Take note: Below is the Menu Management
    // Menu rin tong isa oow
    public function menu()
    {
        // Simple approach - get data directly
        $menuCategories = [];
        $menuItems = [];
        
        try {
            // Get menu categories
            $menuCategories = $this->tenantDb->table('menu_categories')
                                            ->where('tenant_id', $this->tenantId)
                                            ->where('is_active', 1)
                                            ->orderBy('display_order')
                                            ->get()
                                            ->getResult();

            // Get menu items
            $menuItems = $this->tenantDb->table('menu_items mi')
                                       ->select('mi.*, mc.name as category_name')
                                       ->join('menu_categories as mc', 'mi.category_id = mc.id')
                                       ->where('mi.tenant_id', $this->tenantId)
                                    //    ->where('mi.is_available', 1)
                                       ->orderBy('mc.display_order, mi.display_order')
                                       ->get()
                                       ->getResult();
        } catch (\Exception $e) {
            // If there's an error, use empty arrays
            $menuCategories = [];
            $menuItems = [];
        }

        $data = [
            'title' => 'Menu Management - ' . $this->tenantConfig->restaurant_name,
            'page_title' => 'Menu Management',
            'tenant' => $this->tenantConfig,
            'tenant_slug' => $this->tenantId,
            'current_user' => $this->currentUser,
            'menu_categories' => $menuCategories,
            'menu_items' => $menuItems
        ];
        return $this->loadTenantView('restaurant/menu', $data);
    }

    /**
     * Add new menu item via AJAX
     */
    public function addMenuItem()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }
        // Let's update that!
        $rules = [
            'category_id' => 'required|integer',
            'name' => 'required|min_length[3]|max_length[100]',
            'price' => 'required|decimal',
            'description' => 'permit_empty|max_length[500]',
            'color_code' => 'permit_empty|max_length[7]'
        ];



        if (!$this->validate($rules)) {
            return $this->response->setJSON(['error' => $this->validator->getErrors()])->setStatusCode(400);
        }

        try {
            $menuData = [
                'tenant_id' => $this->tenantId,
                'category_id' => $this->request->getPost('category_id'),
                'name' => $this->request->getPost('name'),
                'description' => $this->request->getPost('description'),
                'price' => $this->request->getPost('price'),
                'cost_price' => $this->request->getPost('cost_price') ?: 0,
                'vat_type' => $this->request->getPost('vat_type') ?: 'vatable',
                'preparation_time' => $this->request->getPost('preparation_time') ?: 15,
                'is_available' => 1,
                'display_order' => $this->request->getPost('display_order') ?: 0
            ];
            // Problem: AJAX response always ends up with menu_id = true
            // $menuId = $this->tenantDb->table('menu_items')->insert($menuData);
            $builder = $this->tenantDb->table('menu_items');
            $builder->insert($menuData);
            $menuId = $this->tenantDb->insertId();


            return $this->response->setJSON([
                'success' => true,
                'message' => 'Menu item added successfully',
                'menu_id' => $menuId
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON(['error' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Add new menu category via AJAX
     */
    public function addMenuCategory()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $rules = [
            'name' => 'required|min_length[3]|max_length[100]',
            'description' => 'permit_empty|max_length[500]'
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['error' => $this->validator->getErrors()])->setStatusCode(400);
        }

        try {
            $categoryData = [
                'tenant_id' => $this->tenantId,
                'name' => $this->request->getPost('name'),
                'description' => $this->request->getPost('description'),
                'color_code' => $this->request->getPost('color_code') ?: '#007bff',
                'is_active' => 1,
                'display_order' => $this->request->getPost('display_order') ?: 0
            ];

            $categoryId = $this->tenantDb->table('menu_categories')->insert($categoryData);

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Menu category added successfully',
                'category_id' => $categoryId
            ]);

        } catch (\Exception $e) {
            return $this->response->setJSON(['error' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Fetch a single menu category via AJAX
     */
    public function getMenuCategory($id)
    {
        $category = $this->tenantDb->table('menu_categories')
                            ->where('id', $id)
                            ->where('tenant_id', $this->tenantId)
                            ->get()
                            ->getRow();

        if ($category) {
            return $this->response->setJSON(['success' => true, 'category' => $category]);
        }

        return $this->response->setJSON(['success' => false, 'error' => 'Category not found'])->setStatusCode(404);
    }

    /**
     * Update a menu category via AJAX
     */
    public function updateMenuCategory()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $id = $this->request->getPost('category_id');

        $category = $this->tenantDb->table('menu_categories')
                            ->where('id', $id)
                            ->where('tenant_id', $this->tenantId)
                            ->get()
                            ->getRow();

        if (!$category) {
            return $this->response->setJSON(['success' => false, 'error' => 'Category not found'])->setStatusCode(404);
        }

        $rules = [
            'name'        => 'required|min_length[3]|max_length[100]',
            'description' => 'permit_empty|max_length[500]',
            'color_code'  => 'permit_empty|max_length[7]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['error' => $this->validator->getErrors()])->setStatusCode(400);
        }

        try {
            $updateData = [
                'name'          => $this->request->getPost('name'),
                'description'   => $this->request->getPost('description'),
                'color_code'    => $this->request->getPost('color_code') ?: $category->color_code,
                'display_order' => $this->request->getPost('display_order') ?: 0,
            ];

            $this->tenantDb->table('menu_categories')->where('id', $id)->update($updateData);

            return $this->response->setJSON(['success' => true, 'message' => 'Category updated successfully']);
        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Delete a menu category via AJAX
     */
    public function deleteMenuCategory()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $id = $this->request->getPost('category_id');

        $category = $this->tenantDb->table('menu_categories')
                            ->where('id', $id)
                            ->where('tenant_id', $this->tenantId)
                            ->get()
                            ->getRow();

        if (!$category) {
            return $this->response->setJSON(['success' => false, 'error' => 'Category not found'])->setStatusCode(404);
        }

        // Guard: block deletion if items still exist under this category
        $itemCount = $this->tenantDb->table('menu_items')
                            ->where('category_id', $id)
                            ->where('tenant_id', $this->tenantId)
                            ->countAllResults();

        if ($itemCount > 0) {
            return $this->response->setJSON([
                'success' => false,
                'error'   => "Cannot delete: this category still has {$itemCount} menu item(s). Move or delete them first."
            ])->setStatusCode(400);
        }

        try {
            $this->tenantDb->table('menu_categories')->where('id', $id)->delete();
            return $this->response->setJSON(['success' => true]);
        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Fetch a single menu item via AJAX
     */
    public function getMenuItem($id)
    {
        // Get item from the tenant database
        $item = $this->tenantDb->table('menu_items')
                            ->where('id', $id)
                            ->where('tenant_id', $this->tenantId)
                            ->get()
                            ->getRow();

        if ($item) {
            return $this->response->setJSON([
                'success' => true,
                'item' => $item
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'error' => 'Menu item not found'
            ])->setStatusCode(404);
        }
    }
    
    /**
    * Update a menu item via AJAX
    */
    public function updateMenuItem()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $id = $this->request->getPost('item_id');

        // Get item to ensure it exists
        $item = $this->tenantDb->table('menu_items')
                            ->where('id', $id)
                            ->where('tenant_id', $this->tenantId)
                            ->get()
                            ->getRow();

        if (!$item) {
            return $this->response->setJSON(['success' => false, 'error' => 'Menu item not found'])->setStatusCode(404);
        }

        // Prepare update data
        $updateData = [
            'name' => $this->request->getPost('name'),
            'description' => $this->request->getPost('description'),
            'price' => $this->request->getPost('price'),
            'category_id' => $this->request->getPost('category_id'),
            'is_available' => (int) $this->request->getPost('is_available'), // available or not
        ];

        try {
            $this->tenantDb->table('menu_items')->where('id', $id)->update($updateData);
            return $this->response->setJSON(['success' => true, 'message' => 'Menu item updated successfully']);
        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }
    /**
    * Delete a menu item
    */
    public function deleteMenuItem(){
        if (!$this->request->isAJAX()){
            return $this->response->setJSON(['error' => 'Invalid Request'])->setStatusCode(400);
        }

        $id = $this->request->getPost('item_id');
        // Get item to ensure it exist
        $item = $this->tenantDb->table('menu_items')
                            ->where('id', $id)
                            ->where('tenant_id', $this->tenantId)
                            ->get()
                            ->getRow();

        if (!$item){
            return $this->response->setJSON(['success' => false, 'error' => 'Menu item not found!'])->setStatusCode(400);
        }
        
        try {
            $this->tenantDb->table('menu_items')->where('id', $id)->delete();
            return $this->response->setJSON(['success' => true]);
        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }
}