let orderItems = [];
let currentCategory = "all";

$(document).ready(function () {
    // Category scroll — buttons + drag
    const catScroll = document.getElementById('cat-scroll');
    // Category scroll — buttons + drag
    function smoothScroll(element, target, duration) {
        const start = element.scrollLeft;
        const change = target - start;
        const startTime = performance.now();

        function animateScroll(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            // Ease in-out cubic
            const ease = progress < 0.5
                ? 4 * progress * progress * progress
                : 1 - Math.pow(-2 * progress + 2, 3) / 2;
            element.scrollLeft = start + change * ease;
            if (progress < 1) requestAnimationFrame(animateScroll);
        }
        requestAnimationFrame(animateScroll);
    }

    document.getElementById('cat-prev').addEventListener('click', () => {
        smoothScroll(catScroll, catScroll.scrollLeft - 300, 335);
    });
    // The smoothScroll(catScroll, catScroll.scrollLeft - x, y); is how fast it scrolls
    document.getElementById('cat-next').addEventListener('click', () => {
        smoothScroll(catScroll, catScroll.scrollLeft + 300, 335);
    });
    let isDown = false, startX, scrollLeft, didDrag = false;
    catScroll.addEventListener('mousedown', e => {
        isDown = true;
        didDrag = false;
        catScroll.style.cursor = 'grabbing';
        startX = e.pageX - catScroll.offsetLeft;
        scrollLeft = catScroll.scrollLeft;
    });
    catScroll.addEventListener('mouseleave', () => { isDown = false; catScroll.style.cursor = 'grab'; });
    catScroll.addEventListener('mouseup', () => { isDown = false; catScroll.style.cursor = 'grab'; });
    catScroll.addEventListener('mousemove', e => {
        if (!isDown) return;
        const x = e.pageX - catScroll.offsetLeft;
        const walk = x - startX;
        if (Math.abs(walk) > 5) {
            didDrag = true;
            e.preventDefault();
            catScroll.scrollLeft = scrollLeft - walk;
        }
    });

     // Category pills
    $(document).on('click', '.cat-pill', function () {
        if (didDrag) return; // ignore if user was dragging
        $('.cat-pill').removeClass('active');
        $(this).addClass('active');
        currentCategory = String($(this).data('category'));
        filterMenuItems();
    });

    // Order type change
    $('#order-type').on('change', function () {
        updateOrderTypeFields($(this).val());
    });

    // Search
    $(document).on('input', '#menu-search', function () {
        filterMenuItems($(this).val().toLowerCase());
    });
});

function updateOrderTypeFields(orderType) {
    const guestsField = $('#guests-field');
    const tableField  = $('#table-field');

    if (orderType === 'dine_in') {
        guestsField.show();
        tableField.show();
        $('#guests-count').prop('disabled', false);
        $('#table-select').prop('disabled', false);
    } else {
        guestsField.hide();
        tableField.hide();
        $('#guests-count').prop('disabled', true).val('1');
        $('#table-select').prop('disabled', true).val('');
    }
}

function filterMenuItems(searchTerm = '') {
    $('#menu-grid .menu-card').each(function () {
        const $card = $(this);
        const itemCategory = String($card.data('category'));
        const itemName = $card.find('.menu-card-name').text().toLowerCase();

        const categoryMatch = currentCategory === 'all' || itemCategory === currentCategory;
        const searchMatch   = searchTerm === '' || itemName.includes(searchTerm);

        $card.toggle(categoryMatch && searchMatch);
    });

    // Show no-results message if everything is hidden
    const visible = $('#menu-grid .menu-card:visible').length;
    if (visible === 0 && !$('#menu-grid .no-results').length) {
        $('#menu-grid').append('<div class="no-results"><i class="fas fa-search"></i>No items found</div>');
    } else {
        $('#menu-grid .no-results').remove();
    }
}

// ── Add / update item ───────────────────────────────────────
function addToOrder(id, name, price) {
    const existing = orderItems.find(i => i.id === id);

    if (existing) {
        existing.quantity += 1;
    } else {
        orderItems.push({ id, name, price, quantity: 1 });
    }

    updateCardBadge(id);
    updateOrderDisplay();
    showNotification(`${name} added`, 'success');
}

function removeFromOrder(id) {
    orderItems = orderItems.filter(i => i.id !== id);
    updateCardBadge(id);
    updateOrderDisplay();
}

function updateQuantity(id, newQty) {
    const item = orderItems.find(i => i.id === id);
    if (!item) return;

    if (newQty <= 0) {
        removeFromOrder(id);
    } else {
        item.quantity = newQty;
        updateCardBadge(id);
        updateOrderDisplay();
    }
}

// ── Sync card badge + highlight ────────────────────────────
function updateCardBadge(id) {
    const item  = orderItems.find(i => i.id === id);
    const $card  = $(`#card-${id}`);
    const $badge = $(`#badge-${id}`);

    if (item) {
        $card.addClass('in-order');
        $badge.text(item.quantity);
    } else {
        $card.removeClass('in-order');
        $badge.text('');
    }
}

// ── Render order list ──────────────────────────────────────
function updateOrderDisplay() {
    const $list  = $('#order-items-list');
    const $empty = $('#empty-cart');
    $('#order-toggle-badge').text(orderItems.length);

    $list.empty();

    if (orderItems.length === 0) {
        $empty.show();
        $('#create-order-btn').prop('disabled', true);
        $('#order-item-count').text('0 items');
    } else {
        $empty.hide();
        $('#create-order-btn').prop('disabled', false);
        $('#order-item-count').text(orderItems.length + (orderItems.length === 1 ? ' item' : ' items'));

        orderItems.forEach(item => {
            $list.append(`
                <div class="order-line" id="line-${item.id}">
                    <div class="order-line-info">
                        <div class="order-line-name">${item.name}</div>
                        <div class="order-line-unit">₱${item.price.toFixed(2)} each</div>
                    </div>
                    <div class="qty-ctrl">
                        <button class="qty-btn" onclick="updateQuantity(${item.id}, ${item.quantity - 1})">
                            <i class="fas fa-minus"></i>
                        </button>
                        <span class="qty-num">${item.quantity}</span>
                        <button class="qty-btn" onclick="updateQuantity(${item.id}, ${item.quantity + 1})">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <div class="order-line-price">₱${(item.price * item.quantity).toFixed(2)}</div>
                    <button class="remove-btn" onclick="removeFromOrder(${item.id})" title="Remove">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `);
        });
    }

    updateTotals();
}

function updateTotals() {
    const vatRate            = OrderConfig.tenantConfig.vat_rate;
    const serviceChargeRate  = OrderConfig.tenantConfig.service_charge_rate;
    const subtotal           = orderItems.reduce((s, i) => s + i.price * i.quantity, 0);
    const serviceCharge      = subtotal * serviceChargeRate;
    const vat                = subtotal * vatRate;
    const total              = subtotal + serviceCharge + vat;

    $('#subtotal').text('₱' + subtotal.toFixed(2));
    $('#service-charge').text('₱' + serviceCharge.toFixed(2));
    $('#vat').text('₱' + vat.toFixed(2));
    $('#total').text('₱' + total.toFixed(2));
}

// ── Create order ───────────────────────────────────────────
function createOrder() {
    const orderType    = $('#order-type').val();
    const guestCount   = $('#guests-count').val();
    const tableId      = $('#table-select').val();
    const customerName = $('#customer-name').val().trim() || 'Walk-in';

    // Remove so it could be optional
    // if (!customerName) { showNotification('Please enter customer name', 'error'); return; }
    if (orderType === 'dine_in' && !tableId) { showNotification('Please select a table', 'error'); return; }
    if (orderItems.length === 0) { showNotification('Please add items to order', 'error'); return; }

    const $btn = $('#create-order-btn');
    $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Placing order...');

    const vatRate           = OrderConfig.tenantConfig.vat_rate;
    const serviceChargeRate = OrderConfig.tenantConfig.service_charge_rate;
    const subtotal          = orderItems.reduce((s, i) => s + i.price * i.quantity, 0);
    const serviceCharge     = subtotal * serviceChargeRate;
    const vat               = subtotal * vatRate;
    const total             = subtotal + serviceCharge + vat;

    fetch(OrderConfig.urls.createOrder, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': OrderConfig.csrf.hash },
        body: new URLSearchParams({
            [OrderConfig.csrf.token]: OrderConfig.csrf.hash,
            order_type:    orderType,
            table_id:      tableId || '',
            guest_count:   guestCount,
            customer_name: customerName,
            special_instructions: '',
            subtotal:      subtotal.toFixed(2),
            service_charge: serviceCharge.toFixed(2),
            vat_amount:    vat.toFixed(2),
            total_amount:  total.toFixed(2),
            items: JSON.stringify(orderItems.map(i => ({
                id: i.id, name: i.name, price: i.price, quantity: i.quantity
            })))
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showNotification('Order #' + data.order_number + ' placed!', 'success');
            orderItems = [];
            $('#customer-name').val('');
            $('#guests-count').val('1');
            $('#menu-grid .menu-card').removeClass('in-order');
            $('.card-qty-badge').text('');
            updateOrderDisplay();
            setTimeout(() => { window.location.href = OrderConfig.urls.pos; }, 2000);
        } else {
            const err = typeof data.error === 'object'
                ? Object.values(data.error).join(', ')
                : data.error || 'Unknown error';
            showNotification('Error: ' + err, 'error');
            $btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Place Order');
        }
    })
    .catch(err => {
        showNotification('Error: ' + err.message, 'error');
        $btn.prop('disabled', false).html('<i class="fas fa-check-circle"></i> Place Order');
    });
}

// ── Toast notification ─────────────────────────────────────
function showNotification(message, type) {
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    const $toast = $(`
        <div class="tp-toast ${type}">
            <i class="fas ${icon}"></i> ${message}
        </div>
    `);
    $('body').append($toast);
    setTimeout(() => { $toast.fadeOut(300, () => $toast.remove()); }, 2500);
}
// ── Mobile order panel toggle ──────────────────────────────
function toggleOrderPanel() {
    const panel   = document.querySelector('.order-panel');
    const overlay = document.getElementById('order-overlay');
    const fab     = document.getElementById('order-toggle-btn');
    
    panel.classList.toggle('open');
    overlay.classList.toggle('active');

    // Lock/unlock body scroll
    document.body.style.overflow = panel.classList.contains('open') ? 'hidden' : '';

    // Hide FAB when panel is open, show when closed
    fab.style.display = panel.classList.contains('open') ? 'none' : 'flex';
}

function closeOrderPanel() {
    document.querySelector('.order-panel').classList.remove('open');
    document.getElementById('order-overlay').classList.remove('active');
    
    // show FAB again
    document.getElementById('order-toggle-btn').style.display = 'flex'; 

    // Restore body scroll
    document.body.style.overflow = '';
}

// ── Hide FAB on desktop, reset panel on resize ─────────────
function handleResize() {
    const fab   = document.getElementById('order-toggle-btn');
    const panel = document.querySelector('.order-panel');
    const overlay = document.getElementById('order-overlay');

    if (window.innerWidth > 768) {
        // Desktop: always show panel, hide FAB and overlay
        fab.style.display = 'none';
        panel.classList.remove('open');
        overlay.classList.remove('active');
        document.body.style.overflow = ''; // restore
    } else {
        // Mobile: show FAB only if panel is closed
        fab.style.display = panel.classList.contains('open') ? 'none' : 'flex';
    }
}

window.addEventListener('resize', handleResize);
handleResize(); // run once on load