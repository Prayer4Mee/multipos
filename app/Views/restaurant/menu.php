<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="menu-container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-utensils"></i> Menu Management</h1>
        <div class="d-flex gap-2">
            <button class="btn btn-outline-primary" onclick="refreshMenu()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                <i class="fas fa-plus"></i> Add Category
            </button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addItemModal">
                <i class="fas fa-plus"></i> Add Menu Item
            </button>
        </div>
    </div>

    <!-- Menu Categories Tabs -->
    <ul class="nav nav-tabs mb-4" id="menuTabs" role="tablist">
        <?php if (!empty($menu_categories)): ?>
            <?php foreach ($menu_categories as $index => $category): ?>
                <li class="nav-item" role="presentation">
                    <!-- Added this: data-color -->
                    <button 
                            class="nav-link <?= $index === 0 ? 'active' : '' ?>" 
                            data-color="<?= esc($category->color_code) ?>"
                            id="category-tab-<?= $category->id ?>"
                            data-bs-toggle="tab" 
                            data-bs-target="#category-<?= $category->id ?>" 
                            type="button" 
                            role="tab"
                            style="background-color: <?= $category->color_code ?>; color: white; border-color: <?= $category->color_code ?>">
                            <!-- Added some style so color_code would have some use -->
                            <i class="fas fa-utensils"></i> 
                            <?= esc($category->name) ?>
                    </button>
                </li>
            <?php endforeach; ?>
        <?php else: ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link active" 
                id="no-categories-tab" 
                data-bs-toggle="tab" 
                data-bs-target="#no-categories" 
                type="button" 
                role="tab">
                    <i class="fas fa-info-circle"></i> No Categories
                </button>
            </li>
        <?php endif; ?>
    </ul>
    
    <!-- Availability Filter -->
    <div class="d-flex gap-2 mb-3" id="availabilityFilter">
        <button class="btn btn-sm btn-secondary active" data-filter="all">All</button>
        <button class="btn btn-sm btn-outline-success" data-filter="1">Available</button>
        <button class="btn btn-sm btn-outline-danger" data-filter="0">Unavailable</button>
    </div>

    <!-- Menu Items Content -->
    <div class="tab-content" id="menuTabsContent">
        <?php if (!empty($menu_categories)): ?>
            <?php foreach ($menu_categories as $index => $category): ?>
                <div class="tab-pane fade <?= $index === 0 ? 'show active' : '' ?>" 
                    id="category-<?= $category->id ?>" 
                    role="tabpanel"
                    aria-labelledby="category-tab-<?= $category->id ?>">
                    
                    <div class="row">
                        <?php 
                        $categoryItems = array_filter($menu_items, function($item) use ($category) {
                            return $item->category_id == $category->id;
                        });
                        ?>
                        <?php if (!empty($categoryItems)): ?>
                            <?php foreach ($categoryItems as $item): ?>
                                <div class="col-md-6 col-lg-4 mb-3 menu-item-col" data-available="<?= $item->is_available ? '1' : '0' ?>">
                                    <div class="card menu-item-card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="card-title"><?= esc($item->name) ?></h6>
                                                <span class="badge bg-<?= $item->is_available ? 'success' : 'danger' ?>">
                                                    <?= $item->is_available ? 'Available' : 'Unavailable' ?>
                                                </span>
                                            </div>


                                            <p class="card-text text-muted small"><?= esc($item->description) ?></p>

                                            <div class="d-flex justify-content-between align-items-center">
                                                <span class="h6 text-primary mb-0">₱
                                                    <?= number_format($item->price, 2) ?>
                                                </span>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-outline-primary" onclick="editMenuItem(<?= $item->id ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <!-- Danger! This is delete. Advise: use disable instead -->
                                                    <button class="btn btn-outline-danger" onclick="deleteMenuItem(<?= $item->id ?>)">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-12">
                                <div class="alert alert-info text-center">
                                    <i class="fas fa-info-circle"></i> No items in this category yet.
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="tab-pane fade show active" id="no-categories" role="tabpanel">
                <div class="alert alert-warning text-center">
                    <i class="fas fa-exclamation-triangle"></i> No menu categories found. Please add a category first.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Menu Item Modal (reuse your Add Item modal) -->
<div class="modal fade" id="editItemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="editItemForm">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Edit Menu Item</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="item_id" id="editItemId">
          <div class="mb-3">
            <label>Name</label>
            <input type="text" name="name" id="editItemName" class="form-control">
          </div>
          <div class="mb-3">
            <label>Description</label>
            <textarea name="description" id="editItemDescription" class="form-control"></textarea>
          </div>
          <div class="mb-3">
            <label>Price</label>
            <input type="number" step="0.01" name="price" id="editItemPrice" class="form-control">
          </div>
          <div class="mb-3">
            <label>Category</label>
            <select name="category_id" id="editItemCategory" class="form-select">
              <!-- dynamically populated -->
            </select>
          </div>
          <!-- ADDED THIS -->
          <div class="mb-3">
            <label>Availability</label>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="editItemAvailable" name="is_available">
                <label class="form-check-label" for="editItemAvailable">Mark as Available</label>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="button" class="btn btn-primary" onclick="saveEditedMenuItem()">Save Changes</button>
        </div>
      </div>
    </form>
  </div>
</div>


<!-- Add Menu Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Menu Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addCategoryForm">
                    <div class="mb-3">
                        <label class="form-label">Category Name</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Color Code</label>
                        <input type="color" class="form-control form-control-color" name="color_code" value="#007bff">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Display Order</label>
                        <input type="number" class="form-control" name="display_order" value="0">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" onclick="saveMenuCategory()">Save Category</button>
            </div>
        </div>
    </div>
</div>

<!-- Add Menu Item Modal -->
<div class="modal fade" id="addItemModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Menu Item</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addItemForm">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Item Name</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Price</label>
                                <input type="number" class="form-control" name="price" step="0.01" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <select class="form-select" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($menu_categories as $category): ?>
                                        <option value="<?= $category->id ?>"><?= esc($category->name) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Cost Price</label>
                                <input type="number" class="form-control" name="cost_price" step="0.01">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">VAT Type</label>
                                <select class="form-select" name="vat_type">
                                    <option value="vatable">VATable</option>
                                    <option value="non_vatable">Non-VATable</option>
                                    <option value="zero_rated">Zero Rated</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Preparation Time (minutes)</label>
                                <input type="number" class="form-control" name="preparation_time" value="15">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="saveMenuItem()">Save Item</button>
            </div>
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
        },
        csrf: {
            token: '<?= csrf_token() ?>',
            hash:  '<?= csrf_hash() ?>'
        },
        categories: <?= json_encode(array_map(fn($c) => ['id' => $c->id, 'name' => $c->name], $menu_categories)) ?>
    };
</script>
<script src="<?= base_url('assets/js/menu.js') ?>"></script>
<?= $this->endSection() ?>