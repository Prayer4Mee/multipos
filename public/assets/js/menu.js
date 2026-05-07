// ── menu.js ──────────────────────────────────────────────────────────────────
// Depends on: MenuConfig (injected by menu.php inline <script>)
//   MenuConfig.urls.*
//   MenuConfig.csrf.token / .hash
//   MenuConfig.categories   → [{id, name}]
//   MenuConfig.inventoryItems → [{id, name, unit}]
// openModal / closeModal are defined inline in menu.php

// ─────────────────────────────────────────────────────────────────────────────
// CSRF helper – CI4 rotates the hash on every mutating request
// ─────────────────────────────────────────────────────────────────────────────
let _csrfHash = MenuConfig.csrf.hash;
function csrfData() {
    return { [MenuConfig.csrf.token]: _csrfHash };
}
function updateCsrf(responseJson) {
    if (responseJson && responseJson.csrf_hash) {
        _csrfHash = responseJson.csrf_hash;
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// Ingredient row builder
// Accepts an optional {inventory_item_id, quantity} to pre-fill the row.
// BUG FIX 2: use == (loose) when matching IDs — PDO returns strings,
//            MenuConfig.inventoryItems.id may also be a string, but parseInt
//            conversions on only one side break ===. Loose == handles both.
// ─────────────────────────────────────────────────────────────────────────────
function addIngredientRow(containerId, prefill = null) {
    const container = document.getElementById(containerId);

    const row = document.createElement('div');
    row.className = 'flex items-center gap-2';

    // Build <select> options
    const options = MenuConfig.inventoryItems.map(item => {
        // FIX: compare with == not === so "91" == 91 works in both directions
        const selected = prefill && prefill.inventory_item_id == item.id ? 'selected' : '';
        return `<option value="${item.id}" ${selected}>${item.name} (${item.unit})</option>`;
    }).join('');

    row.innerHTML = `
        <div class="relative flex-1">
            <i class="fas fa-boxes absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
            <select class="ingredient-select w-full border border-gray-200 bg-white rounded-lg pl-8 pr-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 focus:border-transparent transition appearance-none">
                <option value="">— Select ingredient —</option>
                ${options}
            </select>
        </div>
        <input
            type="number"
            step="0.001"
            min="0.001"
            value="${prefill ? prefill.quantity : '1.000'}"
            placeholder="Qty"
            class="ingredient-qty w-24 border border-gray-200 bg-white rounded-lg px-3 py-2 text-sm shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-300 focus:border-transparent transition text-center"
        >
        <button type="button"
            onclick="this.closest('div.flex').remove()"
            class="flex-shrink-0 w-7 h-7 flex items-center justify-center text-gray-300 hover:text-red-500 transition text-base">
            &times;
        </button>
    `;

    container.appendChild(row);
}

// ─────────────────────────────────────────────────────────────────────────────
// Collect ingredient rows from a container into a JSON-serialisable array
// ─────────────────────────────────────────────────────────────────────────────
function collectIngredients(containerId) {
    const rows = document.querySelectorAll(`#${containerId} .flex`);
    const result = [];
    rows.forEach(row => {
        const sel = row.querySelector('.ingredient-select');
        const qty = row.querySelector('.ingredient-qty');
        if (sel && sel.value && qty && parseFloat(qty.value) > 0) {
            result.push({
                inventory_item_id: sel.value,
                quantity: parseFloat(qty.value),
            });
        }
    });
    return result;
}

// ─────────────────────────────────────────────────────────────────────────────
// Ingredient badge renderer (called on DOMContentLoaded)
// ─────────────────────────────────────────────────────────────────────────────
function renderIngredientBadges() {
    // The PHP view renders a span.ingredient-badge-{id} per card.
    // We fetch ingredient counts via the already-available MenuConfig data.
    // Because the counts are unknown client-side, we do a lightweight AJAX per
    // visible item — OR we embed counts server-side. For now, since the
    // controller already has the join data, we call getMenuItem per card only
    // if the count was pre-rendered by PHP. The PHP view currently shows
    // "Loading ingredients..." — update each badge via the getItem endpoint.
    document.querySelectorAll('[class*="ingredient-badge-"]').forEach(badge => {
        const cls   = [...badge.classList].find(c => c.startsWith('ingredient-badge-'));
        const itemId = cls?.replace('ingredient-badge-', '');
        if (!itemId) return;

        fetch(`${MenuConfig.urls.getItem}/${itemId}`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(data => {
                if (!data.success) return;
                const count = data.ingredients ? data.ingredients.length : 0;
                const label = badge.querySelector('.badge-label');
                if (!label) return;
                if (count === 0) {
                    badge.className = badge.className.replace(/text-\S+/, 'text-gray-300');
                    label.textContent = 'No ingredients linked';
                } else {
                    badge.className = badge.className.replace(/text-\S+/, 'text-orange-500');
                    label.textContent = `${count} ingredient${count !== 1 ? 's' : ''}`;
                }
            })
            .catch(() => {/* silently ignore badge errors */});
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Edit Menu Item
//
// BUG FIX 1 — "modal opens on exit":
//   OLD approach: wait for AJAX to complete, THEN call openModal().
//   The 100-300 ms gap meant the modal appeared to open randomly on mouseout.
//
//   FIX: call openModal() IMMEDIATELY on click (showing a skeleton/spinner),
//        then populate the fields once the AJAX resolves.
// ─────────────────────────────────────────────────────────────────────────────
function editMenuItem(itemId) {
    // ── Step 1: Open the modal RIGHT NOW with a loading state ──────────────
    openModal('editItemModal');

    // Show skeleton while loading
    const form = document.getElementById('editItemForm');
    form.style.opacity = '0.4';
    form.style.pointerEvents = 'none';

    // Clear previous ingredient rows
    document.getElementById('editIngredientRows').innerHTML =
        '<p class="text-xs text-gray-400 italic animate-pulse">Loading ingredients…</p>';

    // ── Step 2: Fetch item data ─────────────────────────────────────────────
    fetch(`${MenuConfig.urls.getItem}/${itemId}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            alert('Failed to load menu item: ' + (data.error || 'Unknown error'));
            closeModal('editItemModal');
            return;
        }

        const item = data.item;

        // ── Populate basic fields ───────────────────────────────────────────
        document.getElementById('editItemId').value          = item.id;
        document.getElementById('editItemName').value        = item.name;
        document.getElementById('editItemDescription').value = item.description || '';
        document.getElementById('editItemPrice').value       = item.price;
        document.getElementById('editItemAvailable').checked = item.is_available == 1;

        // ── Populate category <select> ──────────────────────────────────────
        const catSelect = document.getElementById('editItemCategory');
        catSelect.innerHTML = '';
        MenuConfig.categories.forEach(cat => {
            const opt = document.createElement('option');
            opt.value = cat.id;
            opt.textContent = cat.name;
            // FIX: use == so "3" == 3 works regardless of type
            if (cat.id == item.category_id) opt.selected = true;
            catSelect.appendChild(opt);
        });

        // ── Populate ingredient rows ────────────────────────────────────────
        const ingContainer = document.getElementById('editIngredientRows');
        ingContainer.innerHTML = '';

        if (data.ingredients && data.ingredients.length > 0) {
            data.ingredients.forEach(ing => {
                // FIX: pass the raw ingredient object; addIngredientRow
                //      uses == for matching so string/int mismatch is safe
                addIngredientRow('editIngredientRows', {
                    inventory_item_id: ing.inventory_item_id,
                    quantity: ing.quantity,
                });
            });
        }

        // ── Restore form interactivity ──────────────────────────────────────
        form.style.opacity       = '1';
        form.style.pointerEvents = 'auto';
    })
    .catch(err => {
        console.error('editMenuItem fetch error:', err);
        alert('Network error loading menu item.');
        closeModal('editItemModal');
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Save edited menu item
// ─────────────────────────────────────────────────────────────────────────────
function saveEditedMenuItem() {
    const id          = document.getElementById('editItemId').value;
    const name        = document.getElementById('editItemName').value.trim();
    const description = document.getElementById('editItemDescription').value.trim();
    const price       = document.getElementById('editItemPrice').value;
    const categoryId  = document.getElementById('editItemCategory').value;
    const isAvailable = document.getElementById('editItemAvailable').checked ? 1 : 0;
    const ingredients = collectIngredients('editIngredientRows');

    if (!name || !price || !categoryId) {
        alert('Please fill in Name, Price, and Category.');
        return;
    }

    const saveBtn = document.querySelector('#editItemModal button[onclick="saveEditedMenuItem()"]');
    const originalHtml = saveBtn.innerHTML;
    saveBtn.disabled  = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Saving…';

    fetch(MenuConfig.urls.updateItem, {
        method:  'POST',
        headers: {
            'Content-Type':    'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: new URLSearchParams({
            ...csrfData(),
            item_id:      id,
            name:         name,
            description:  description,
            price:        price,
            category_id:  categoryId,
            is_available: isAvailable,
            ingredients:  JSON.stringify(ingredients),
        }),
    })
    .then(r => r.json())
    .then(data => {
        updateCsrf(data);
        if (data.success) {
            closeModal('editItemModal');
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Failed to update item.'));
        }
    })
    .catch(err => {
        console.error('saveEditedMenuItem error:', err);
        alert('Network error. Please try again.');
    })
    .finally(() => {
        saveBtn.disabled  = false;
        saveBtn.innerHTML = originalHtml;
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Delete menu item
// ─────────────────────────────────────────────────────────────────────────────
function deleteMenuItem(itemId) {
    if (!confirm('Delete this menu item? This cannot be undone.')) return;

    fetch(MenuConfig.urls.deleteItem, {
        method:  'POST',
        headers: {
            'Content-Type':    'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: new URLSearchParams({ ...csrfData(), item_id: itemId }),
    })
    .then(r => r.json())
    .then(data => {
        updateCsrf(data);
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Failed to delete item.'));
        }
    })
    .catch(err => {
        console.error('deleteMenuItem error:', err);
        alert('Network error. Please try again.');
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Save new menu item
// ─────────────────────────────────────────────────────────────────────────────
function saveMenuItem() {
    const form = document.getElementById('addItemForm');
    const formData = new FormData(form);
    const ingredients = collectIngredients('addIngredientRows');

    const name       = formData.get('name')?.trim();
    const price      = formData.get('price');
    const categoryId = formData.get('category_id');

    if (!name || !price || !categoryId) {
        alert('Please fill in Name, Price, and Category.');
        return;
    }

    const saveBtn = document.querySelector('#addItemModal button[onclick="saveMenuItem()"]');
    const originalHtml = saveBtn.innerHTML;
    saveBtn.disabled  = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i> Saving…';

    const params = new URLSearchParams(csrfData());
    for (const [k, v] of formData.entries()) params.append(k, v);
    params.append('ingredients', JSON.stringify(ingredients));

    fetch(MenuConfig.urls.addItem, {
        method:  'POST',
        headers: {
            'Content-Type':    'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: params,
    })
    .then(r => r.json())
    .then(data => {
        updateCsrf(data);
        if (data.success) {
            closeModal('addItemModal');
            location.reload();
        } else {
            const errMsg = typeof data.error === 'object'
                ? Object.values(data.error).join('\n')
                : (data.error || 'Failed to add item.');
            alert('Error:\n' + errMsg);
        }
    })
    .catch(err => {
        console.error('saveMenuItem error:', err);
        alert('Network error. Please try again.');
    })
    .finally(() => {
        saveBtn.disabled  = false;
        saveBtn.innerHTML = originalHtml;
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Edit menu category
// ─────────────────────────────────────────────────────────────────────────────
function editMenuCategory(categoryId) {
    openModal('editCategoryModal');

    fetch(`${MenuConfig.urls.getCategory}/${categoryId}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) {
            alert('Failed to load category.');
            closeModal('editCategoryModal');
            return;
        }
        const c = data.category;
        document.getElementById('editCategoryId').value           = c.id;
        document.getElementById('editCategoryName').value         = c.name;
        document.getElementById('editCategoryDescription').value  = c.description || '';
        document.getElementById('editCategoryDisplayOrder').value = c.display_order || 0;

        const colorPicker = document.getElementById('editCategoryColorPicker');
        const previewBar  = document.getElementById('editColorPreviewBar');
        const hexLabel    = document.getElementById('editColorHexLabel');
        colorPicker.value         = c.color_code || '#007bff';
        previewBar.style.backgroundColor = c.color_code || '#007bff';
        hexLabel.textContent      = c.color_code || '#007bff';
    })
    .catch(err => {
        console.error('editMenuCategory error:', err);
        alert('Network error.');
        closeModal('editCategoryModal');
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Save edited category
// ─────────────────────────────────────────────────────────────────────────────
function saveEditedMenuCategory() {
    const id           = document.getElementById('editCategoryId').value;
    const name         = document.getElementById('editCategoryName').value.trim();
    const description  = document.getElementById('editCategoryDescription').value.trim();
    const colorCode    = document.getElementById('editCategoryColorPicker').value;
    const displayOrder = document.getElementById('editCategoryDisplayOrder').value;

    if (!name) { alert('Category name is required.'); return; }

    fetch(MenuConfig.urls.updateCategory, {
        method:  'POST',
        headers: {
            'Content-Type':    'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: new URLSearchParams({
            ...csrfData(),
            category_id:   id,
            name:          name,
            description:   description,
            color_code:    colorCode,
            display_order: displayOrder,
        }),
    })
    .then(r => r.json())
    .then(data => {
        updateCsrf(data);
        if (data.success) {
            closeModal('editCategoryModal');
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Failed to update category.'));
        }
    })
    .catch(err => {
        console.error('saveEditedMenuCategory error:', err);
        alert('Network error.');
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Delete category
// ─────────────────────────────────────────────────────────────────────────────
function deleteMenuCategory() {
    const id = document.getElementById('editCategoryId').value;
    if (!confirm('Delete this category? All items must be moved first.')) return;

    fetch(MenuConfig.urls.deleteCategory, {
        method:  'POST',
        headers: {
            'Content-Type':    'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: new URLSearchParams({ ...csrfData(), category_id: id }),
    })
    .then(r => r.json())
    .then(data => {
        updateCsrf(data);
        if (data.success) {
            closeModal('editCategoryModal');
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Failed to delete category.'));
        }
    })
    .catch(err => {
        console.error('deleteMenuCategory error:', err);
        alert('Network error.');
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Save new category
// ─────────────────────────────────────────────────────────────────────────────
function saveMenuCategory() {
    const form = document.getElementById('addCategoryForm');
    const formData = new FormData(form);
    const name = formData.get('name')?.trim();

    if (!name) { alert('Category name is required.'); return; }

    const params = new URLSearchParams(csrfData());
    for (const [k, v] of formData.entries()) params.append(k, v);

    fetch(MenuConfig.urls.addCategory, {
        method:  'POST',
        headers: {
            'Content-Type':    'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: params,
    })
    .then(r => r.json())
    .then(data => {
        updateCsrf(data);
        if (data.success) {
            closeModal('addCategoryModal');
            location.reload();
        } else {
            const errMsg = typeof data.error === 'object'
                ? Object.values(data.error).join('\n')
                : (data.error || 'Failed to add category.');
            alert('Error:\n' + errMsg);
        }
    })
    .catch(err => {
        console.error('saveMenuCategory error:', err);
        alert('Network error.');
    });
}

// ─────────────────────────────────────────────────────────────────────────────
// Availability filter pills
// ─────────────────────────────────────────────────────────────────────────────
(function initAvailabilityFilter() {
    const filterBar = document.getElementById('availabilityFilter');
    if (!filterBar) return;

    filterBar.addEventListener('click', function(e) {
        const btn = e.target.closest('[data-filter]');
        if (!btn) return;

        const filter = btn.dataset.filter;

        // Update pill states
        filterBar.querySelectorAll('[data-filter]').forEach(b => {
            b.classList.remove('bg-gray-500', 'bg-green-600', 'bg-red-600', 'text-white');
            b.classList.add('bg-white');
        });
        btn.classList.remove('bg-white');

        if (filter === 'all')  btn.classList.add('bg-gray-500',  'text-white');
        if (filter === '1')    btn.classList.add('bg-green-600', 'text-white');
        if (filter === '0')    btn.classList.add('bg-red-600',   'text-white');

        // Show/hide cards
        document.querySelectorAll('.menu-item-col').forEach(col => {
            const visible = filter === 'all' || col.dataset.available === filter;
            col.style.display = visible ? '' : 'none';
        });
    });
})();

// ─────────────────────────────────────────────────────────────────────────────
// Refresh menu
// ─────────────────────────────────────────────────────────────────────────────
function refreshMenu() {
    location.reload();
}

// ─────────────────────────────────────────────────────────────────────────────
// On DOM ready: render ingredient badges
// ─────────────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    renderIngredientBadges();
});