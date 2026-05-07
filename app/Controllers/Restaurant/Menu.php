<?php

namespace App\Controllers\Restaurant;

use App\Controllers\BaseRestaurantController;

class Menu extends BaseRestaurantController
{
    public function menu()
    {
        $menuCategories  = [];
        $menuItems       = [];
        $inventoryItems  = [];

        try {
            // ✅ No tenant_id filter — tenantDb IS the tenant's database
            $menuCategories = $this->tenantDb->table('menu_categories')
                                            ->where('is_active', 1)
                                            ->orderBy('display_order')
                                            ->get()
                                            ->getResult();

            $menuItems = $this->tenantDb->table('menu_items mi')
                                       ->select('mi.*, mc.name as category_name')
                                       ->join('menu_categories as mc', 'mi.category_id = mc.id')
                                       ->orderBy('mc.display_order, mi.display_order')
                                       ->get()
                                       ->getResult();

            // Fetch active inventory items for ingredient linking
            $inventoryItems = $this->tenantDb->table('inventory_items')
                                            ->where('is_active', 1)
                                            ->orderBy('name', 'ASC')
                                            ->get()
                                            ->getResult();

        } catch (\Exception $e) {
            log_message('error', 'Menu::menu error: ' . $e->getMessage());
            $menuCategories = [];
            $menuItems      = [];
            $inventoryItems = [];
        }

        return $this->loadTenantView('restaurant/menu', [
            'title'           => 'Menu Management - ' . $this->tenantConfig->restaurant_name,
            'page_title'      => 'Menu Management',
            'tenant'          => $this->tenantConfig,
            'tenant_slug'     => $this->tenantId,
            'current_user'    => $this->currentUser,
            'menu_categories' => $menuCategories,
            'menu_items'      => $menuItems,
            'inventory_items' => $inventoryItems,
        ]);
    }

    /**
     * Add new menu item via AJAX
     */
    public function addMenuItem()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid request method'])->setStatusCode(400);
        }

        $rules = [
            'category_id' => 'required|integer',
            'name'        => 'required|min_length[3]|max_length[100]',
            'price'       => 'required|decimal',
            'description' => 'permit_empty|max_length[500]',
            'color_code'  => 'permit_empty|max_length[7]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['error' => $this->validator->getErrors()])->setStatusCode(400);
        }

        try {
            // ✅ No tenant_id — not a column in the tenant DB's menu_items table
            $menuData = [
                'category_id'      => $this->request->getPost('category_id'),
                'name'             => $this->request->getPost('name'),
                'description'      => $this->request->getPost('description'),
                'price'            => $this->request->getPost('price'),
                'cost_price'       => $this->request->getPost('cost_price') ?: 0,
                'vat_type'         => $this->request->getPost('vat_type') ?: 'vatable',
                'is_available'     => 1,
                'display_order'    => $this->request->getPost('display_order') ?: 0,
            ];

            $this->tenantDb->table('menu_items')->insert($menuData);
            $menuId = $this->tenantDb->insertId();

            // Handle ingredients (optional)
            $this->syncIngredients($menuId, $this->request->getPost('ingredients'));

            return $this->response->setJSON([
                'success' => true,
                'message' => 'Menu item added successfully',
                'menu_id' => $menuId,
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Menu::addMenuItem error: ' . $e->getMessage());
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
            'name'        => 'required|min_length[3]|max_length[100]',
            'description' => 'permit_empty|max_length[500]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setJSON(['error' => $this->validator->getErrors()])->setStatusCode(400);
        }

        try {
            // ✅ No tenant_id
            $categoryData = [
                'name'          => $this->request->getPost('name'),
                'description'   => $this->request->getPost('description'),
                'color_code'    => $this->request->getPost('color_code') ?: '#007bff',
                'is_active'     => 1,
                'display_order' => $this->request->getPost('display_order') ?: 0,
            ];

            $this->tenantDb->table('menu_categories')->insert($categoryData);
            $categoryId = $this->tenantDb->insertId();

            return $this->response->setJSON([
                'success'     => true,
                'message'     => 'Menu category added successfully',
                'category_id' => $categoryId,
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Menu::addMenuCategory error: ' . $e->getMessage());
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
                            ->get()
                            ->getRow();

        if (!$category) {
            return $this->response->setJSON(['success' => false, 'error' => 'Category not found'])->setStatusCode(404);
        }

        // Guard: block deletion if items still exist under this category
        $itemCount = $this->tenantDb->table('menu_items')
                            ->where('category_id', $id)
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
     * Fetch a single menu item (with its ingredients) via AJAX
     */
    public function getMenuItem($id)
    {
        // ✅ No tenant_id filter
        $item = $this->tenantDb->table('menu_items')
                               ->where('id', $id)
                               ->get()
                               ->getRow();

        if (!$item) {
            return $this->response->setJSON([
                'success' => false,
                'error'   => 'Menu item not found',
            ])->setStatusCode(404);
        }

        // Fetch linked ingredients for this item
        $ingredients = $this->tenantDb->table('menu_item_ingredients mii')
                                     ->select('mii.id, mii.inventory_item_id, mii.quantity, ii.name as ingredient_name, ii.unit')
                                     ->join('inventory_items ii', 'mii.inventory_item_id = ii.id')
                                     ->where('mii.menu_item_id', $id)
                                     ->get()
                                     ->getResult();

        return $this->response->setJSON([
            'success'     => true,
            'item'        => $item,
            'ingredients' => $ingredients,
        ]);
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

        // ✅ No tenant_id filter
        $item = $this->tenantDb->table('menu_items')
                               ->where('id', $id)
                               ->get()
                               ->getRow();

        if (!$item) {
            return $this->response->setJSON(['success' => false, 'error' => 'Menu item not found'])->setStatusCode(404);
        }

        $updateData = [
            'name'         => $this->request->getPost('name'),
            'description'  => $this->request->getPost('description'),
            'price'        => $this->request->getPost('price'),
            'category_id'  => $this->request->getPost('category_id'),
            'is_available' => (int) $this->request->getPost('is_available'),
        ];

        try {
            $this->tenantDb->table('menu_items')->where('id', $id)->update($updateData);

            // Sync ingredients: wipe and re-insert
            $this->syncIngredients($id, $this->request->getPost('ingredients'));

            return $this->response->setJSON(['success' => true, 'message' => 'Menu item updated successfully']);
        } catch (\Exception $e) {
            log_message('error', 'Menu::updateMenuItem error: ' . $e->getMessage());
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }

    /**
     * Delete a menu item via AJAX
     */
    public function deleteMenuItem()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setJSON(['error' => 'Invalid Request'])->setStatusCode(400);
        }

        $id = $this->request->getPost('item_id');

        // ✅ No tenant_id filter
        $item = $this->tenantDb->table('menu_items')
                               ->where('id', $id)
                               ->get()
                               ->getRow();

        if (!$item) {
            return $this->response->setJSON(['success' => false, 'error' => 'Menu item not found!'])->setStatusCode(404);
        }

        try {
            // Delete ingredients first (no FK cascade assumed)
            $this->tenantDb->table('menu_item_ingredients')->where('menu_item_id', $id)->delete();
            $this->tenantDb->table('menu_items')->where('id', $id)->delete();
            return $this->response->setJSON(['success' => true, 'message' => 'Menu item deleted successfully']);
        } catch (\Exception $e) {
            log_message('error', 'Menu::deleteMenuItem error: ' . $e->getMessage());
            return $this->response->setJSON(['success' => false, 'error' => $e->getMessage()])->setStatusCode(500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Private helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Replace all ingredients for a menu item.
     * $rawJson — the JSON string sent from the JS (array of {inventory_item_id, quantity})
     */
    private function syncIngredients(int $menuItemId, ?string $rawJson): void
    {
        // Always wipe existing rows first
        $this->tenantDb->table('menu_item_ingredients')
                       ->where('menu_item_id', $menuItemId)
                       ->delete();

        if (!$rawJson) {
            return;
        }

        $ingredients = json_decode($rawJson, true);
        if (!is_array($ingredients) || empty($ingredients)) {
            return;
        }

        $rows = [];
        foreach ($ingredients as $ing) {
            $invId = (int)($ing['inventory_item_id'] ?? 0);
            $qty   = (float)($ing['quantity'] ?? 0);
            if ($invId > 0 && $qty > 0) {
                $rows[] = [
                    'menu_item_id'      => $menuItemId,
                    'inventory_item_id' => $invId,
                    'quantity'          => $qty,
                ];
            }
        }

        if (!empty($rows)) {
            $this->tenantDb->table('menu_item_ingredients')->insertBatch($rows);
        }
    }
}