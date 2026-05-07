<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="menu-container">
    <!-- Page Header -->
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800 flex items-center gap-2">
            <i class="fas fa-utensils"></i> Menu Management
        </h1>
        <div class="flex gap-2">
            <button class="inline-flex items-center gap-1 px-3 py-2 text-sm border border-blue-500 text-blue-500 rounded hover:bg-blue-500 hover:text-white transition" onclick="refreshMenu()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button class="inline-flex items-center gap-1 px-3 py-2 text-sm bg-green-600 text-white rounded hover:bg-green-700 transition" onclick="openModal('addCategoryModal')">
                <i class="fas fa-plus"></i> Add Category
            </button>
            <button class="inline-flex items-center gap-1 px-3 py-2 text-sm bg-blue-600 text-white rounded hover:bg-blue-700 transition" onclick="openModal('addItemModal')">
                <i class="fas fa-plus"></i> Add Menu Item
            </button>
        </div>
    </div>

    <!-- Menu Categories Tabs -->
    <div class="flex gap-1 mb-4 border-b border-gray-200 overflow-x-auto" id="menuTabs" role="tablist">
        <?php if (!empty($menu_categories)): ?>
            <?php foreach ($menu_categories as $index => $category): ?>
                <div class="relative inline-flex items-center group">
                    <button
                        class="pl-4 pr-8 py-2 text-sm font-medium text-white rounded-t whitespace-nowrap transition"
                        style="background-color: <?= $category->color_code ?>; opacity: <?= $index === 0 ? '1' : '0.7' ?>; <?= $index === 0 ? 'outline: 2px solid white; outline-offset: 1px;' : '' ?>"
                        data-color="<?= esc($category->color_code) ?>"
                        id="category-tab-<?= $category->id ?>"
                        type="button"
                        role="tab"
                        onclick="switchTab('category-<?= $category->id ?>', this)">
                        <i class="fas fa-utensils mr-1"></i>
                        <?= esc($category->name) ?>
                    </button>
                    <button
                        type="button"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 text-white/60 hover:text-white text-xs transition"
                        onclick="event.stopPropagation(); editMenuCategory(<?= $category->id ?>)"
                        title="Edit category">
                        <i class="fas fa-cog"></i>
                    </button>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <button class="px-4 py-2 text-sm font-medium text-gray-600 border-b-2 border-blue-500"
                id="no-categories-tab"
                type="button"
                role="tab">
                <i class="fas fa-info-circle"></i> No Categories
            </button>
        <?php endif; ?>
    </div>

    <!-- Availability Filter Pills -->
    <div class="flex gap-2 mb-4" id="availabilityFilter">
        <button class="px-3 py-1 text-sm rounded border cursor-pointer transition bg-gray-500 border-gray-500 text-white" data-filter="all">All</button>
        <button class="px-3 py-1 text-sm rounded border cursor-pointer transition border-green-600 text-green-600 bg-white" data-filter="1">Available</button>
        <button class="px-3 py-1 text-sm rounded border cursor-pointer transition border-red-600 text-red-600 bg-white" data-filter="0">Unavailable</button>
    </div>

    <!-- Menu Items Content -->
    <div id="menuTabsContent">
        <?php if (!empty($menu_categories)): ?>
            <?php
            // Pre-index ingredients per menu item to avoid N+1 in the view
            // (Already loaded by controller — we just build a lookup map here)
            ?>
            <?php foreach ($menu_categories as $index => $category): ?>
                <div class="tab-pane <?= $index !== 0 ? 'hidden' : '' ?>"
                    id="category-<?= $category->id ?>"
                    role="tabpanel"
                    aria-labelledby="category-tab-<?= $category->id ?>">

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php
                        $categoryItems = array_filter($menu_items, function($item) use ($category) {
                            return $item->category_id == $category->id;
                        });
                        ?>
                        <?php if (!empty($categoryItems)): ?>
                            <?php foreach ($categoryItems as $item): ?>
                                <div class="menu-item-col" data-available="<?= $item->is_available ? '1' : '0' ?>">
                                    <div class="bg-white rounded-lg shadow border border-gray-100 hover:shadow-md transition">
                                        <div class="p-4">
                                            <div class="flex justify-between items-start mb-2">
                                                <h6 class="font-semibold text-gray-800"><?= esc($item->name) ?></h6>
                                                <span class="text-xs font-medium px-2 py-0.5 rounded-full <?= $item->is_available ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                                    <?= $item->is_available ? 'Available' : 'Unavailable' ?>
                                                </span>
                                            </div>

                                            <p class="text-sm text-gray-500 mb-3"><?= esc($item->description) ?></p>

                                            <!-- Ingredients badge -->
                                            <?php
                                            $ingredientCount = 0;
                                            if (!empty($inventory_items)) {
                                                // We'll let the JS badge handle this; placeholder span updated on page load
                                            }
                                            ?>
                                            <div class="mb-3">
                                                <span class="ingredient-badge-<?= $item->id ?> inline-flex items-center gap-1 text-xs text-gray-400">
                                                    <i class="fas fa-boxes"></i> <span class="badge-label">Loading ingredients...</span>
                                                </span>
                                            </div>

                                            <div class="flex justify-between items-center">
                                                <span class="text-base font-bold text-blue-600">₱<?= number_format($item->price, 2) ?></span>
                                                <div class="flex gap-1">
                                                    <button class="p-1.5 border border-blue-500 text-blue-500 rounded hover:bg-blue-500 hover:text-white transition text-sm" onclick="editMenuItem(<?= $item->id ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <!-- Danger! This is delete. Advise: use disable instead -->
                                                    <button class="p-1.5 border border-red-500 text-red-500 rounded hover:bg-red-500 hover:text-white transition text-sm" onclick="deleteMenuItem(<?= $item->id ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-span-full">
                                <div class="flex items-center gap-2 p-4 bg-blue-50 border border-blue-200 text-blue-700 rounded-lg text-sm">
                                    <i class="fas fa-info-circle"></i> No items in this category yet.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="tab-pane" id="no-categories" role="tabpanel">
                <div class="flex items-center gap-2 p-4 bg-yellow-50 border border-yellow-200 text-yellow-700 rounded-lg text-sm">
                    <i class="fas fa-exclamation-triangle"></i> No menu categories found. Please add a category first.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ===================== MODALS ===================== -->

<!-- Edit Menu Item Modal -->
<div id="editItemModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl">
        <form id="editItemForm">
            <!-- Gradient Header -->
            <div class="bg-gradient-to-r from-indigo-600 to-blue-500 px-6 py-5 rounded-t-xl">
                <div class="flex justify-between items-start">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                            <i class="fas fa-pen text-white"></i>
                        </div>
                        <div>
                            <h5 class="text-lg font-semibold text-white">Edit Menu Item</h5>
                            <p class="text-indigo-100 text-xs mt-0.5">Update the details below</p>
                        </div>
                    </div>
                    <button type="button" class="text-white/60 hover:text-white text-2xl leading-none mt-0.5 transition" onclick="closeModal('editItemModal')">&times;</button>
                </div>
            </div>

            <!-- Body -->
            <div class="bg-gray-50 px-6 py-5 space-y-4 max-h-[65vh] overflow-y-auto">
                <input type="hidden" name="item_id" id="editItemId">

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Item Name</label>
                    <div class="relative">
                        <i class="fas fa-utensils absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="text" name="name" id="editItemName"
                            class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Description</label>
                    <textarea name="description" id="editItemDescription" rows="2"
                        class="w-full border border-gray-200 bg-white rounded-lg px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent transition resize-none placeholder-gray-300"
                        placeholder="Short description of the item..."></textarea>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Price</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm font-semibold">₱</span>
                            <input type="number" step="0.01" name="price" id="editItemPrice"
                                class="w-full border border-gray-200 bg-white rounded-lg pl-7 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent transition">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Category</label>
                        <select name="category_id" id="editItemCategory"
                            class="w-full border border-gray-200 bg-white rounded-lg px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:border-transparent transition">
                            <!-- dynamically populated -->
                        </select>
                    </div>
                </div>

                <!-- Availability Toggle -->
                <div class="bg-white border border-gray-200 rounded-lg px-4 py-3 flex items-center justify-between shadow-sm">
                    <div>
                        <p class="text-sm font-medium text-gray-700">Availability</p>
                        <p class="text-xs text-gray-400 mt-0.5">Show this item on the menu</p>
                    </div>
                    <label class="inline-flex items-center cursor-pointer">
                        <div class="relative">
                            <input type="checkbox" id="editItemAvailable" name="is_available" class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 rounded-full peer peer-checked:bg-green-500 transition-colors"></div>
                            <div class="absolute top-0.5 left-0.5 w-5 h-5 bg-white rounded-full shadow-sm transition-transform peer-checked:translate-x-5"></div>
                        </div>
                    </label>
                </div>

                <!-- ── Ingredients Section ── -->
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="text-xs font-bold text-indigo-500 uppercase tracking-widest">Ingredients</span>
                        <div class="flex-1 h-px bg-indigo-100"></div>
                        <span class="text-xs text-gray-400">Links to inventory for stock deduction</span>
                    </div>

                    <div id="editIngredientRows" class="space-y-2 mb-3">
                        <!-- Rows populated by editMenuItem() -->
                    </div>

                    <?php if (!empty($inventory_items)): ?>
                        <button type="button"
                            onclick="addIngredientRow('editIngredientRows')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-indigo-600 border border-indigo-300 rounded-lg hover:bg-indigo-50 transition">
                            <i class="fas fa-plus"></i> Add Ingredient
                        </button>
                    <?php else: ?>
                        <p class="text-xs text-gray-400 italic">
                            <i class="fas fa-info-circle mr-1"></i>
                            No inventory items found. Add items in <a href="<?= base_url("restaurant/{$tenant_slug}/inventory") ?>" class="text-blue-500 hover:underline">Inventory</a> first.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Footer -->
            <div class="flex justify-end gap-2 px-6 py-4 bg-white border-t border-gray-100 rounded-b-xl">
                <button type="button" class="px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition" onclick="closeModal('editItemModal')">
                    Cancel
                </button>
                <button type="button" class="px-5 py-2 text-sm font-medium bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition shadow-sm" onclick="saveEditedMenuItem()">
                    <i class="fas fa-save mr-1.5"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>


<!-- Add Menu Category Modal -->
<div id="addCategoryModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md">
        <!-- Gradient Header -->
        <div class="bg-gradient-to-r from-green-600 to-emerald-500 px-6 py-3 rounded-t-xl">
            <div class="flex justify-between items-start">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                        <i class="fas fa-tag text-white"></i>
                    </div>
                    <div>
                        <h5 class="text-lg font-semibold text-white">Add Menu Category</h5>
                        <p class="text-green-100 text-xs mt-0.5">Organize your menu items into groups</p>
                    </div>
                </div>
                <button type="button" class="text-white/60 hover:text-white text-2xl leading-none mt-0.5 transition" onclick="closeModal('addCategoryModal')">&times;</button>
            </div>
        </div>

        <!-- Body -->
        <div class="bg-gray-50 px-6 py-5 space-y-4 rounded-b-xl">
            <form id="addCategoryForm" class="space-y-4">

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Category Name <span class="text-red-400">*</span></label>
                    <div class="relative">
                        <i class="fas fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="text" name="name" required placeholder="e.g. Appetizers, Main Course..."
                            class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-transparent transition placeholder-gray-300">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Description</label>
                    <textarea name="description" rows="2" placeholder="Brief description of this category..."
                        class="w-full border border-gray-200 bg-white rounded-lg px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-transparent transition resize-none placeholder-gray-300"></textarea>
                </div>

                <!-- Color Picker with live preview -->
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Tab Color</label>
                    <div class="flex items-center gap-3">
                        <input type="color" name="color_code" id="categoryColorPicker" value="#007bff"
                            class="w-12 h-11 border border-gray-200 rounded-lg cursor-pointer p-0.5 shadow-sm bg-white"
                            oninput="document.getElementById('colorPreviewBar').style.backgroundColor=this.value; document.getElementById('colorHexLabel').textContent=this.value;">
                        <div class="flex-1 h-11 rounded-lg border border-gray-200 shadow-sm transition-colors" id="colorPreviewBar" style="background-color: #007bff;"></div>
                        <span class="text-sm font-mono text-gray-500 w-16 text-right" id="colorHexLabel">#007bff</span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1.5"><i class="fas fa-info-circle mr-1"></i>This color will appear on the category tab button.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Display Order</label>
                    <div class="relative">
                        <i class="fas fa-sort-numeric-up absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="number" name="display_order" value="0"
                            class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-transparent transition">
                    </div>
                </div>

            </form>
        </div>

        <!-- Footer -->
        <div class="flex justify-end gap-2 px-6 py-4 bg-white border-t border-gray-100 rounded-b-xl">
            <button type="button" class="px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition" onclick="closeModal('addCategoryModal')">
                Cancel
            </button>
            <button type="button" class="px-5 py-2 text-sm font-medium bg-green-600 text-white rounded-lg hover:bg-green-700 transition shadow-sm" onclick="saveMenuCategory()">
                <i class="fas fa-plus mr-1.5"></i> Save Category
            </button>
        </div>
    </div>
</div>

<!-- Edit Menu Category Modal -->
<div id="editCategoryModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-md">
        <!-- Header -->
        <div class="bg-gradient-to-r from-yellow-500 to-orange-400 px-6 py-3 rounded-t-xl">
            <div class="flex justify-between items-start">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                        <i class="fas fa-tag text-white"></i>
                    </div>
                    <div>
                        <h5 class="text-lg font-semibold text-white">Edit Category</h5>
                        <p class="text-yellow-100 text-xs mt-0.5">Update category details</p>
                    </div>
                </div>
                <button type="button" class="text-white/60 hover:text-white text-2xl leading-none mt-0.5 transition" onclick="closeModal('editCategoryModal')">&times;</button>
            </div>
        </div>

        <!-- Body -->
        <div class="bg-gray-50 px-6 py-5 space-y-4 rounded-b-xl">
            <form id="editCategoryForm" class="space-y-4">
                <input type="hidden" name="category_id" id="editCategoryId">

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Category Name <span class="text-red-400">*</span></label>
                    <div class="relative">
                        <i class="fas fa-tag absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="text" name="name" id="editCategoryName" required
                            class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent transition">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Description</label>
                    <textarea name="description" id="editCategoryDescription" rows="2"
                        class="w-full border border-gray-200 bg-white rounded-lg px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent transition resize-none placeholder-gray-300"
                        placeholder="Brief description..."></textarea>
                </div>

                <!-- Color Picker -->
                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Tab Color</label>
                    <div class="flex items-center gap-3">
                        <input type="color" name="color_code" id="editCategoryColorPicker" value="#007bff"
                            class="w-12 h-11 border border-gray-200 rounded-lg cursor-pointer p-0.5 shadow-sm bg-white"
                            oninput="document.getElementById('editColorPreviewBar').style.backgroundColor=this.value; document.getElementById('editColorHexLabel').textContent=this.value;">
                        <div class="flex-1 h-11 rounded-lg border border-gray-200 shadow-sm transition-colors" id="editColorPreviewBar" style="background-color: #007bff;"></div>
                        <span class="text-sm font-mono text-gray-500 w-16 text-right" id="editColorHexLabel">#007bff</span>
                    </div>
                    <p class="text-xs text-gray-400 mt-1.5"><i class="fas fa-info-circle mr-1"></i>This color will appear on the category tab button.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Display Order</label>
                    <div class="relative">
                        <i class="fas fa-sort-numeric-up absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                        <input type="number" name="display_order" id="editCategoryDisplayOrder" value="0"
                            class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-yellow-400 focus:border-transparent transition">
                    </div>
                </div>

            </form>
        </div>

        <!-- Footer -->
        <div class="flex justify-between gap-2 px-6 py-4 bg-white border-t border-gray-100 rounded-b-xl">
            <!-- Delete on the left, Save on the right -->
            <button type="button" class="px-4 py-2 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition" onclick="deleteMenuCategory()">
                <i class="fas fa-trash mr-1.5"></i> Delete Category
            </button>
            <div class="flex gap-2">
                <button type="button" class="px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition" onclick="closeModal('editCategoryModal')">
                    Cancel
                </button>
                <button type="button" class="px-5 py-2 text-sm font-medium bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition shadow-sm" onclick="saveEditedMenuCategory()">
                    <i class="fas fa-save mr-1.5"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Add Menu Item Modal -->
<div id="addItemModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl">
        <!-- Gradient Header -->
        <div class="bg-gradient-to-r from-blue-600 to-blue-500 px-6 py-3 rounded-t-xl">
            <div class="flex justify-between items-start">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center shrink-0">
                        <i class="fas fa-utensils text-white"></i>
                    </div>
                    <div>
                        <h5 class="text-lg font-semibold text-white">Add Menu Item</h5>
                        <p class="text-blue-100 text-xs mt-0.5">Fill in the details for the new menu item</p>
                    </div>
                </div>
                <button type="button" class="text-white/60 hover:text-white text-2xl leading-none mt-0.5 transition" onclick="closeModal('addItemModal')">&times;</button>
            </div>
        </div>

        <!-- Body -->
        <div class="bg-gray-50 px-6 py-5 max-h-[70vh] overflow-y-auto">
            <form id="addItemForm" class="space-y-5">

                <!-- Section: Basic Info -->
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="text-xs font-bold text-blue-500 uppercase tracking-widest">Basic Info</span>
                        <div class="flex-1 h-px bg-blue-100"></div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Item Name <span class="text-red-400">*</span></label>
                            <div class="relative">
                                <i class="fas fa-utensils absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <input type="text" name="name" required placeholder="e.g. Chicken Adobo, Sinigang..."
                                    class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition placeholder-gray-300">
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Description</label>
                            <textarea name="description" rows="2" placeholder="Short description shown to customers..."
                                class="w-full border border-gray-200 bg-white rounded-lg px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition resize-none placeholder-gray-300"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Category <span class="text-red-400">*</span></label>
                            <div class="relative">
                                <i class="fas fa-list absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <select name="category_id" required
                                    class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition appearance-none">
                                    <option value="">Select Category</option>
                                    <?php foreach ($menu_categories as $category): ?>
                                        <option value="<?= $category->id ?>"><?= esc($category->name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Preparation Time</label>
                            <div class="relative">
                                <i class="fas fa-clock absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <input type="number" name="preparation_time" value="15"
                                    class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-10 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition">
                                <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400">min</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Pricing -->
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="text-xs font-bold text-blue-500 uppercase tracking-widest">Pricing</span>
                        <div class="flex-1 h-px bg-blue-100"></div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Selling Price <span class="text-red-400">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm font-bold">₱</span>
                                <input type="number" name="price" step="0.01" required placeholder="0.00"
                                    class="w-full border border-gray-200 bg-white rounded-lg pl-7 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition placeholder-gray-300">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">Cost Price</label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm font-bold">₱</span>
                                <input type="number" name="cost_price" step="0.01" placeholder="0.00"
                                    class="w-full border border-gray-200 bg-white rounded-lg pl-7 pr-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition placeholder-gray-300">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1.5">VAT Type</label>
                            <div class="relative">
                                <i class="fas fa-receipt absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <select name="vat_type"
                                    class="w-full border border-gray-200 bg-white rounded-lg pl-9 pr-8 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition appearance-none">
                                    <option value="vatable">VATable</option>
                                    <option value="non_vatable">Non-VATable</option>
                                    <option value="zero_rated">Zero Rated</option>
                                </select>
                                <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Ingredients -->
                <div>
                    <div class="flex items-center gap-2 mb-3">
                        <span class="text-xs font-bold text-blue-500 uppercase tracking-widest">Ingredients</span>
                        <div class="flex-1 h-px bg-blue-100"></div>
                        <span class="text-xs text-gray-400">Optional — links to inventory</span>
                    </div>

                    <?php if (!empty($inventory_items)): ?>
                        <div id="addIngredientRows" class="space-y-2 mb-3">
                            <!-- Rows added dynamically -->
                        </div>
                        <button type="button"
                            onclick="addIngredientRow('addIngredientRows')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-blue-600 border border-blue-300 rounded-lg hover:bg-blue-50 transition">
                            <i class="fas fa-plus"></i> Add Ingredient
                        </button>
                    <?php else: ?>
                        <div class="flex items-center gap-2 p-3 bg-yellow-50 border border-yellow-200 text-yellow-700 rounded-lg text-xs">
                            <i class="fas fa-exclamation-triangle"></i>
                            No inventory items found. Add items in
                            <a href="<?= base_url("restaurant/{$tenant_slug}/inventory") ?>" class="font-semibold underline ml-1">Inventory</a> first.
                        </div>
                    <?php endif; ?>
                </div>

            </form>
        </div>

        <!-- Footer -->
        <div class="flex justify-end gap-2 px-6 py-4 bg-white border-t border-gray-100 rounded-b-xl">
            <button type="button" class="px-4 py-2 text-sm font-medium text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition" onclick="closeModal('addItemModal')">
                Cancel
            </button>
            <button type="button" class="px-5 py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition shadow-sm" onclick="saveMenuItem()">
                <i class="fas fa-plus mr-1.5"></i> Save Item
            </button>
        </div>
    </div>
</div>


<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    // Bridge: expose PHP values to the external JS file
    const MenuConfig = {
        urls: {
            getItem:        '<?= base_url("restaurant/{$tenant_slug}/get-menu-item") ?>',
            deleteItem:     '<?= base_url("restaurant/{$tenant_slug}/delete-menu-item") ?>',
            addCategory:    '<?= base_url("restaurant/{$tenant_slug}/add-menu-category") ?>',
            addItem:        '<?= base_url("restaurant/{$tenant_slug}/add-menu-item") ?>',
            updateItem:     '<?= base_url("restaurant/{$tenant_slug}/update-menu-item") ?>',
            getCategory:    '<?= base_url("restaurant/{$tenant_slug}/get-menu-category") ?>',
            updateCategory: '<?= base_url("restaurant/{$tenant_slug}/update-menu-category") ?>',
            deleteCategory: '<?= base_url("restaurant/{$tenant_slug}/delete-menu-category") ?>',
        },
        csrf: {
            token: '<?= csrf_token() ?>',
            hash:  '<?= csrf_hash() ?>'
        },
        categories: <?= json_encode(array_map(fn($c) => ['id' => $c->id, 'name' => $c->name], $menu_categories)) ?>,
        // Inventory items for ingredient dropdowns
        inventoryItems: <?= json_encode(array_map(fn($i) => [
            'id'   => $i->id,
            'name' => $i->name,
            'unit' => $i->unit ?? 'pcs',
        ], $inventory_items)) ?>
    };

    // ── Modal helpers (defined inline so onclick attributes always find them) ──
    function openModal(id) {
        const modal = document.getElementById(id);
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal(id) {
        const modal = document.getElementById(id);
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Close modal when clicking the backdrop
    document.addEventListener('click', function(e) {
        document.querySelectorAll('[id$="Modal"]').forEach(function(modal) {
            if (e.target === modal) closeModal(modal.id);
        });
    });

    // ── Tab switching (defined inline so onclick attributes always find it) ──
    function switchTab(targetId, clickedBtn) {
        document.querySelectorAll('.tab-pane').forEach(function(pane) {
            pane.classList.add('hidden');
        });
        document.getElementById(targetId).classList.remove('hidden');

        document.querySelectorAll('#menuTabs [role="tab"]').forEach(function(btn) {
            btn.style.opacity = '0.7';
            btn.style.outline = 'none';
        });
        clickedBtn.style.opacity = '1';
        clickedBtn.style.outline = '2px solid white';
        clickedBtn.style.outlineOffset = '1px';
    }
</script>
<script src="<?= base_url('assets/js/menu.js') ?>"></script>
<?= $this->endSection() ?>