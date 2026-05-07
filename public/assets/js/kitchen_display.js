// =============================================================================
// Kitchen Display System — JS
// public/assets/js/kitchen-display.js
// Requires: window.KDS_CONFIG = { tenantSlug, baseUrl } defined in the view
// =============================================================================

let currentOrderId = null;
let refreshInterval;
let currentOrders = [];
let isFirstLoad = true;

// ── Cross-tab order ID registry (uses localStorage so all tabs share state) ───
const KDS_STORAGE_KEY = 'kds_known_order_ids';

function getKnownOrderIds() {
    try {
        const raw = localStorage.getItem(KDS_STORAGE_KEY);
        return raw ? JSON.parse(raw) : null; // null = never been set (fresh session)
    } catch (e) {
        return null;
    }
}

function setKnownOrderIds(ids) {
    try {
        localStorage.setItem(KDS_STORAGE_KEY, JSON.stringify(ids));
    } catch (e) {
        // localStorage unavailable — silent fallback
    }
}


// Inject toast animation once
(function() {
    if (document.getElementById('kds-toast-style')) return;
    const style = document.createElement('style');
    style.id = 'kds-toast-style';
    style.textContent = `@keyframes kds-slidein { from { opacity:0; transform:translateX(40px); } to { opacity:1; transform:translateX(0); } }`;
    document.head.appendChild(style);
})();

// ── Boot ──────────────────────────────────────────────────────────────────────
$(document).ready(function () {
    loadOrders();
    startAutoRefresh();
    updateClock();
    setInterval(updateClock, 1000);

    // 1-second tick: update timer text on all cards without re-rendering
    setInterval(function () {
        $('.order-card[data-ordered-at]').each(function () {
            const orderedAt  = $(this).attr('data-ordered-at');
            const elapsed    = calculateElapsedTime(orderedAt);
            const timerClass = getTimerClass(elapsed);

            $(this).find('.timer')
                   .text(elapsed)
                   .removeClass('warning danger')
                   .addClass(timerClass);

            if (isOrderUrgent(orderedAt)) {
                $(this).addClass('urgent');
            }
        });
    }, 1000);
});

// ── Data loading ──────────────────────────────────────────────────────────────
function loadOrders() {
    const { tenantSlug, baseUrl } = window.KDS_CONFIG;

    $.ajax({
        url: `${baseUrl}restaurant/${tenantSlug}/kitchen/ajaxOrders`,
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (orders) {
            const incomingIds   = orders.map(o => String(o.id));
            const knownIds      = getKnownOrderIds(); // null on very first ever load across all tabs

            currentOrders = orders;
            renderOrders(orders);
            updateStatistics(orders);

            if (knownIds === null) {
                // Absolute first load across all tabs — seed the registry, no notifications
                console.log('[KDS] First ever load — seeding known IDs, notifications suppressed. Orders:', incomingIds);
                setKnownOrderIds(incomingIds);
            } else {
                // Find IDs not yet recorded in localStorage (new across ALL tabs)
                const brandNewOrders = orders.filter(o => !knownIds.includes(String(o.id)));

                if (brandNewOrders.length > 0) {
                    console.log('[KDS] Poll complete. Known IDs:', knownIds, '| New orders found:', brandNewOrders.map(o => o.id));
                    brandNewOrders.forEach(o => {
                        showNotification(`New order #${o.order_number} from Table ${o.table_numbers}`, 'info');
                    });
                    // Merge new IDs into the shared registry
                    setKnownOrderIds([...new Set([...knownIds, ...incomingIds])]);
                } else {
                    // Keep the registry in sync (orders may have been removed)
                    setKnownOrderIds([...new Set([...knownIds, ...incomingIds])]);
                    console.log('[KDS] Poll complete. No new orders.');
                }
            }

            isFirstLoad = false;
        },
        error: function (xhr, status, error) {
            console.error('Failed to load orders:', error);
            showNotification('Failed to load orders. Please refresh the page.', 'error');
        }
    });
}

function startAutoRefresh() {
    refreshInterval = setInterval(loadOrders, 15000);
}

function stopAutoRefresh() {
    if (refreshInterval) clearInterval(refreshInterval);
}

// Stop poll when tab is hidden, resume + immediate fetch on focus
document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') {
        stopAutoRefresh();
    } else {
        loadOrders();
        startAutoRefresh();
    }
});

// ── Rendering (smart diff — no full wipe) ─────────────────────────────────────
function renderOrders(orders) {
    const grid = $('#orders-grid');

    if (orders.length === 0) {
        if (!$('#kds-empty').length) {
            grid.empty();
            grid.append(`
                <div id="kds-empty" class="col-12 text-center">
                    <div class="card bg-dark border-secondary">
                        <div class="card-body py-5">
                            <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                            <h4>No Pending Orders</h4>
                            <p class="text-muted">All orders are complete! InCrEdiBlE job! 🎉</p>
                            <small class="text-info">New orders will appear here automatically</small>
                        </div>
                    </div>
                </div>
            `);
        }
        return;
    }

    $('#kds-empty').remove();

    const incomingIds = orders.map(o => String(o.id));

    // Remove cards no longer in the response
    grid.children('[data-order-id]').each(function () {
        if (!incomingIds.includes($(this).attr('data-order-id'))) {
            $(this).fadeOut(400, function () { $(this).remove(); });
        }
    });

    // Add new cards / patch existing ones
    orders.forEach(order => {
        const existing = grid.find(`[data-order-id="${order.id}"]`);

        if (existing.length === 0) {
            const card = $(createOrderCard(order));
            card.hide();
            grid.append(card);
            card.fadeIn(400);
        } else {
            // Patch status badge
            const statusColor = getStatusColor(order.status);
            existing.find('.badge.fs-6')
                    .attr('class', `badge bg-${statusColor} fs-6`)
                    .text(order.status.toUpperCase());

            // Toggle urgent animation
            if (isOrderUrgent(order.ordered_at)) {
                existing.addClass('urgent');
            }

            // Swap action buttons only
            existing.find('.btn-group').html(buildActionButtons(order));
        }
    });
}

// ── Card builders ─────────────────────────────────────────────────────────────
function createOrderCard(order) {
    const urgentClass   = isOrderUrgent(order.ordered_at) ? 'urgent' : '';
    const priorityClass = order.priority_level === 'high' ? 'priority' : '';
    const elapsedTime   = calculateElapsedTime(order.ordered_at);
    const timerClass    = getTimerClass(elapsedTime);

    return `
        <div class="col-xl-4 col-lg-6 mb-4">
            <div class="card order-card ${urgentClass} ${priorityClass}"
                 data-order-id="${order.id}"
                 data-ordered-at="${order.ordered_at}"
                 onclick="selectOrder(${order.id})">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <strong>#${order.order_number}</strong>
                        <span class="badge bg-info ms-2">${order.order_type || 'Dine-in'}</span>
                        ${order.priority_level === 'high' ? '<span class="badge bg-warning ms-1">Priority</span>' : ''}
                    </div>
                    <div class="timer ${timerClass}">${elapsedTime}</div>
                </div>
                <div class="card-body">
                    <div class="order-info mb-3">
                        <div class="row">
                            <div class="col-6">
                                <div class="info-item">
                                    <i class="fas fa-table text-primary"></i>
                                    <strong>Table:</strong> ${order.table_numbers || 'N/A'}
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-item">
                                    <i class="fas fa-user text-info"></i>
                                    <strong>Waiter:</strong> ${order.waiter_names || 'N/A'}
                                </div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-${getStatusColor(order.status)} fs-6">
                                ${order.status.toUpperCase()}
                            </span>
                        </div>
                    </div>

                    <div class="order-items">
                        <h6 class="text-warning mb-2"><i class="fas fa-utensils"></i> Order Items:</h6>
                        ${order.items.map(item => `
                            <div class="order-item mb-2 p-2 bg-dark rounded">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="item-name">${item.name}</span>
                                    <span class="badge bg-${getItemStatusColor(item.status)}">${item.status}</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>

                    ${order.special_instructions ? `
                        <div class="special-instructions mt-3 p-2 bg-warning bg-opacity-10 rounded">
                            <strong class="text-warning">
                                <i class="fas fa-exclamation-triangle"></i> Special Instructions:
                            </strong>
                            <p class="mb-0 mt-1">${order.special_instructions}</p>
                        </div>
                    ` : ''}
                </div>
                <div class="card-footer">
                    <div class="btn-group w-100">
                        ${buildActionButtons(order)}
                    </div>
                </div>
            </div>
        </div>
    `;
}

function buildActionButtons(order) {
    return `
        <button class="btn btn-outline-light btn-sm"
                onclick="event.stopPropagation(); viewOrderDetails(${order.id})">
            <i class="fas fa-eye"></i> Details
        </button>
        ${order.kitchen_status === 'pending' ? `
            <button class="btn btn-warning btn-sm"
                    onclick="event.stopPropagation(); updateOrderStatus('preparing', ${order.id})">
                <i class="fas fa-play"></i> Start
            </button>
        ` : ''}
        ${order.kitchen_status === 'preparing' ? `
            <button class="btn btn-success btn-sm"
                    onclick="event.stopPropagation(); updateOrderStatus('ready', ${order.id})">
                <i class="fas fa-check"></i> Ready
            </button>
        ` : ''}
    `;
}

// ── Order actions ─────────────────────────────────────────────────────────────
function selectOrder(orderId) {
    $('.order-card').removeClass('selected');
    $(`.order-card[data-order-id="${orderId}"]`).addClass('selected');
    currentOrderId = orderId;
}

function updateOrderStatus(status, orderId) {
    if (!confirm(`Are you sure you want to mark this order as ${status}?`)) return;

    const { tenantSlug, baseUrl } = window.KDS_CONFIG;

    $.ajax({
        url: `${baseUrl}restaurant/${tenantSlug}/kitchen/updateOrderStatus`,
        method: 'POST',
        data: {
            order_id: orderId,
            status: status,
            csrf_token: $('meta[name="csrf-token"]').attr('content')
        },
        success: function (response) {
            if (response.success) {
                showNotification(`Order #${orderId} marked as ${status}`, 'success');
                $('#orderDetailModal').modal('hide');
                loadOrders();
            } else {
                showNotification('Failed to update status: ' + response.message, 'error');
            }
        },
        error: function () {
            showNotification('Failed to update order status', 'error');
        }
    });
}

// ── Modal ─────────────────────────────────────────────────────────────────────
function viewOrderDetails(orderId) {
    currentOrderId = orderId;

    const order = findOrderById(orderId);
    if (!order) {
        showNotification('Order not found', 'error');
        return;
    }

    $('#modal-order-number').text(order.order_number);

    $('#order-detail-content').html(`
        <div class="row">
            <div class="col-md-6">
                <h6 class="text-primary">Order Information</h6>
                <div class="info-item mb-2">
                    <i class="fas fa-table text-primary"></i>
                    <strong>Table:</strong> ${order.table_numbers || 'N/A'}
                </div>
                <div class="info-item mb-2">
                    <i class="fas fa-user text-info"></i>
                    <strong>Waiter:</strong> ${order.waiter_names || 'N/A'}
                </div>
                <div class="info-item mb-2">
                    <i class="fas fa-clock text-warning"></i>
                    <strong>Ordered At:</strong>
                    ${new Date(order.ordered_at.replace(' ', 'T') + 'Z').toLocaleString()}
                </div>
                <div class="info-item mb-2">
                    <i class="fas fa-flag text-danger"></i>
                    <strong>Priority:</strong> ${order.priority_level || 'normal'}
                </div>
            </div>
            <div class="col-md-6">
                <h6 class="text-success">Order Status</h6>
                <div class="status-badge mb-3">
                    <span class="badge bg-${getStatusColor(order.status)} fs-6">
                        ${(order.status || 'pending').toUpperCase()}
                    </span>
                </div>
                <div class="info-item mb-2">
                    <i class="fas fa-hourglass-half text-warning"></i>
                    <strong>Elapsed Time:</strong> ${calculateElapsedTime(order.ordered_at)}
                </div>
            </div>
        </div>

        <hr class="my-4">

        <div class="order-items-detail">
            <h6 class="text-warning mb-3"><i class="fas fa-utensils"></i> Order Items</h6>
            ${order.items.map(item => `
                <div class="order-item-detail mb-3 p-3 bg-dark rounded">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="item-name fs-6">${item.name}</span>
                        <span class="badge bg-${getItemStatusColor(item.status)}">${item.status}</span>
                    </div>
                </div>
            `).join('')}
        </div>

        ${order.special_instructions ? `
            <hr class="my-4">
            <div class="special-instructions-detail">
                <h6 class="text-warning mb-3">
                    <i class="fas fa-exclamation-triangle"></i> Special Instructions
                </h6>
                <div class="p-3 bg-warning bg-opacity-10 rounded">
                    <p class="mb-0">${order.special_instructions}</p>
                </div>
            </div>
        ` : ''}
    `);

    updateModalButtons(order.status);
    $('#orderDetailModal').modal('show');
}

function findOrderById(orderId) {
    return currentOrders.find(o => o.id == orderId);
}

function updateModalButtons(status) {
    $('#btn-start-preparing, #btn-mark-ready, #btn-mark-served').hide();
    switch (status) {
        case 'created':
        case 'confirmed':
        case 'pending':
            $('#btn-start-preparing').show();
            break;
        case 'preparing':
            $('#btn-mark-ready').show();
            break;
        case 'ready':
            break;
    }
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function calculateElapsedTime(orderedAt) {
    const now       = new Date();
    const orderTime = new Date(orderedAt.replace(' ', 'T') + 'Z'); // DB value is UTC
    const diffMins  = Math.floor((now - orderTime) / 60000);
    const hours     = Math.floor(diffMins / 60);
    const minutes   = diffMins % 60;
    return hours > 0 ? `${hours}h ${minutes}m` : `${minutes}m`;
}

function getTimerClass(timeString) {
    const minutes = parseInt(timeString);
    if (minutes > 20) return 'danger';
    if (minutes > 15) return 'warning';
    return '';
}

function isOrderUrgent(orderedAt) {
    const orderTime = new Date(orderedAt.replace(' ', 'T') + 'Z');
    return (Date.now() - orderTime) / 60000 > 20;
}

function getStatusColor(status) {
    if (!status) return 'secondary';
    switch (status) {
        case 'pending':   return 'warning';
        case 'preparing': return 'info';
        case 'ready':     return 'success';
        case 'confirmed': return 'secondary';
        default:          return 'secondary';
    }
}

function getItemStatusColor(status) {
    return getStatusColor(status);
}

function updateStatistics(orders) {
    $('#pending-count').text(
        orders.filter(o => ['pending', 'confirmed', 'created'].includes(o.status)).length
    );
    $('#preparing-count').text(orders.filter(o => o.status === 'preparing').length);
    $('#ready-count').text(orders.filter(o => o.status === 'ready').length);
}

function updateClock() {
    $('#current-time').text(new Date().toLocaleTimeString('en-US', {
        hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit'
    }));
}

function showNotification(message, type = 'info') {
    const bg = type === 'success' ? '#198754'
             : type === 'error'   ? '#dc3545'
             :                      '#0dcaf0';

    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed; top: 20px; right: 20px; z-index: 9999;
        background: ${bg}; color: #fff;
        padding: 12px 20px; border-radius: 8px;
        font-size: 0.9rem; font-weight: 500;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        display: flex; align-items: center; gap: 10px;
        min-width: 280px; max-width: 400px;
        animation: kds-slidein 0.3s ease;
        cursor: pointer;
    `;
    toast.innerHTML = message;
    toast.addEventListener('click', () => toast.remove());
    document.body.appendChild(toast);

    // Stack multiple toasts
    const existing = document.querySelectorAll('.kds-toast');
    existing.forEach((el, i) => {
        el.style.top = (20 + (i + 1) * 60) + 'px';
    });
    toast.classList.add('kds-toast');

    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.4s';
        setTimeout(() => toast.remove(), 400);
    }, 4000);
}