// JS for Views/restaurant/orders.php
    // Start with Persistent Master Copy
let allOrderCards = [];
let currentOrderId = null;
let currentOrderItems = [];
let allMenuItems = [];
let currentSortOrder = 'newest';
let selectedStatus = 'all';
let currentSearchQuery = '';
let dateIndex = {}; // cache: date (YYYY-MM-DD) -> [cardElements]
$(document).ready(function() {
    // ✅ SYNC URL PARAMETERS TO JS STATE ON PAGE LOAD (DO THIS FIRST!)
    const urlParams = new URLSearchParams(window.location.search);
    
    // Get sort from URL, default to 'newest'
    const urlSort = urlParams.get('sort') || 'newest';
    currentSortOrder = urlSort;
    
    // Get status from URL, default to 'all'
    const urlStatus = urlParams.get('status') || 'all';
    selectedStatus = urlStatus;
    
    // Get search from URL
    const urlSearch = urlParams.get('search') || '';
    currentSearchQuery = urlSearch;
    
    // Get highlight order ID
    const highlightOrderId = urlParams.get('order_id');
    
    // ✅ UPDATE UI TO MATCH URL STATE
    if (urlSearch) {
        $('#orderSearchInput').val(urlSearch);
        $('#ordersSearch').val(urlSearch);
    }
    
    // Update sort buttons to match URL state
    const $sortNewestBtn = $('#sortNewestBtn');
    const $sortOldestBtn = $('#sortOldestBtn');
    if ($sortNewestBtn.length && $sortOldestBtn.length) {
        $sortNewestBtn.toggleClass('active', currentSortOrder === 'newest');
        $sortOldestBtn.toggleClass('active', currentSortOrder === 'oldest');
        
        // Add click handlers for sort buttons - AJAX
        $sortNewestBtn.on('click', function() {
            if (currentSortOrder === 'newest') return;
            currentSortOrder = 'newest';
            $('#sortNewestBtn').addClass('active');
            $('#sortOldestBtn').removeClass('active');
            updateFiltersAJAX(1);
        });

        $sortOldestBtn.on('click', function() {
            if (currentSortOrder === 'oldest') return;
            currentSortOrder = 'oldest';
            $('#sortOldestBtn').addClass('active');
            $('#sortNewestBtn').removeClass('active');
            updateFiltersAJAX(1);
        });
    }
    
    // Update status filter buttons to match URL state
    $(`input[name="statusFilter"][value="${urlStatus}"]`).prop('checked', true);
    
    // Update "Today Only" checkbox
    const todayParam = urlParams.get('today');
    $('#filterTodayOnly').prop('checked', todayParam !== '0');
    
    // Save all order cards on page load (array)
    allOrderCards = $('#orders-list-container > .col-md-6').toArray();
    
    // Build date index once to support "today only" filtering
    buildDateIndex();
    
    // Status filter handler
    // Status filter handler - RELOAD PAGE WITH STATUS PARAMETER
    // ========== STATUS FILTER - AJAX (NO REFRESH) ==========
    $('input[name="statusFilter"]').change(function() {
        selectedStatus = $(this).val();
        updateFiltersAJAX(1);  // Go to page 1
    });

    // Search input (Live Search)
    const $search1 = $('#orderSearchInput');
    const $search2 = $('#ordersSearch');

    // Debounced function for live search
    const liveSearch = debounce(function(query) {
        if (query.length > 0) {
            performLiveSearch(query);
        } else {
            // Clear search - reload page without search parameter
            const params = new URLSearchParams(window.location.search);
            params.delete('search');
            window.location.href = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
        }
    }, 300);

    // Bind to both search inputs with LIVE search
    if ($search1.length) {
        $search1.on('input', function() {
            currentSearchQuery = $(this).val().trim();
            liveSearch(currentSearchQuery);
        });
    }
    if ($search2.length) {
        $search2.on('input', function() {
            currentSearchQuery = $(this).val().trim();
            liveSearch(currentSearchQuery);
        });
    }

    // Keep Enter key for manual trigger
    $([$search1, $search2]).each(function() {
        if (this.length) {
            this.on('keypress', function(e) {
                if (e.which == 13) { 
                    const query = $(this).val().trim();
                    performLiveSearch(query);
                    e.preventDefault();
                }
            });
        }
    });

    // Today-only checkbox handler
    // ========== TODAY ONLY CHECKBOX - AJAX (NO REFRESH) ==========
    const $today2 = $('#filterTodayOnly');
    if ($today2.length) {
        $today2.on('change', function() {
            showNotification('Today checkbox changed to: ', $(this).is(':checked'));
            console.log('Today checkbox changed to:', $(this).is(':checked'));

            selectedStatus = 'all';
            $('input[name="statusFilter"][value="a"]')
            
            // Remove old pagination first
            const container = $('#orders-list-container');
            container.nextUntil('script').remove();
            
            // Then call AJAX
            updateFiltersAJAX(1);
        });
    }
    
    // Handle order highlighting from dashboard link
    if (highlightOrderId) {
        setTimeout(() => {
            const orderCard = $(`.order-card[data-order-id="${highlightOrderId}"]`);
            if (orderCard.length) {
                orderCard.closest('.col-md-6').addClass('highlight-order');
                $('html, body').animate({
                    scrollTop: orderCard.offset().top - 100
                }, 800);
                setTimeout(() => {
                    orderCard.closest('.col-md-6').removeClass('highlight-order');
                }, 3000);
            }
        }, 300);
    }
});

// ========== MAIN AJAX FILTER FUNCTION ==========
function updateFiltersAJAX(page = 1) {
    const container = $('#orders-list-container');
    
    // Build URL params
    const params = new URLSearchParams();
    if (currentSearchQuery) params.set('search', currentSearchQuery);
    params.set('sort', currentSortOrder);
    if (selectedStatus !== 'all') params.set('status', selectedStatus);
    params.set('today', $('#filterTodayOnly').is(':checked') ? '1' : '0');
    params.set('page', page);
    params.set('per_page', 9); // default
    
    // Update URL without reloading
    window.history.pushState({}, '', window.location.pathname + '?' + params.toString());
    
    // ✅ REMOVE OLD PAGINATION (more reliable method)
    container.nextUntil('script').remove();  // Remove all elements between container and next script
    
    // Fetch filtered results
    $.ajax({
        url: window.location.pathname + '/search',
        method: 'GET',
        data: {
            search: currentSearchQuery,
            status: selectedStatus !== 'all' ? selectedStatus : '',
            sort: currentSortOrder,
            today: $('#filterTodayOnly').is(':checked') ? '1' : '0',
            page: page,
            per_page: 9 // default
        },
        dataType: 'json',
        timeout: 30000,
        beforeSend: function() {
            container.html(`
                <div class="col-12 text-center p-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `);
        },
        success: function(response) {
            if (response.success && response.data && response.data.length > 0) {
                const html = buildOrderCardsHTML(response.data);
                container.html(html);
                allOrderCards = container.find('> .col-md-6').toArray();
                
                // Build new pagination
                const paginationHtml = buildPaginationHTML(
                    currentSearchQuery,
                    response.page,
                    response.total,
                    response.perPage
                );
                
                if (paginationHtml) {
                    container.after(paginationHtml);
                }
                
            } else if (response.count === 0) {
                container.html(`
                    <div class="col-12 text-center p-5">
                        <p class="text-muted">
                            <i class="fas fa-search"></i><br>
                            No orders found
                        </p>
                    </div>
                `);
            } else {
                container.html('<div class="col-12 text-danger text-center p-5">Error loading results</div>');
            }
        },
        error: function(xhr, status, error) {
            console.error('Filter error:', error);
            container.html(`
                <div class="col-12 text-danger text-center p-5">
                    <i class="fas fa-exclamation-circle"></i> Error loading results
                </div>
            `);
        }
    });
}

// ========== PAGINATION CLICK HANDLER ==========
function paginateAJAX(page) {
    updateFiltersAJAX(page);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ========== PAGINATION HTML BUILDER ==========
function buildPaginationHTML(query, currentPage, total, perPage) {
    const totalPages = Math.ceil(total / perPage);
    
    if (totalPages <= 1) return '';
    
    let html = `
        <div class="d-flex flex-column align-items-center gap-3 mt-5">
            <!-- Page Info Text -->
            <small class="text-muted">Page ${currentPage} of ${totalPages} — ${total} orders</small>
            
            <!-- Pagination Controls -->
            <nav aria-label="Page navigation">
                <ul class="pagination mb-0">
    `;
    
    // Previous button
    if (currentPage > 1) {
        html += `<li class="page-item">
            <a href="#" onclick="paginateAJAX(${currentPage - 1}); return false;" class="page-link">Previous</a>
        </li>`;
    } else {
        html += `<li class="page-item disabled"><span class="page-link">Previous</span></li>`;
    }
    
    // Page numbers (show 5 pages max, centered around current)
    const start = Math.max(1, currentPage - 2);
    const end = Math.min(totalPages, currentPage + 2);
    
    // First page (if not in range)
    if (start > 1) {
        html += `<li class="page-item"><a href="#" onclick="paginateAJAX(1); return false;" class="page-link">1</a></li>`;
        if (start > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
    }
    
    // Middle pages
    for (let i = start; i <= end; i++) {
        const active = i === currentPage ? 'active' : '';
        html += `<li class="page-item ${active}">
            <a href="#" onclick="paginateAJAX(${i}); return false;" class="page-link">${i}</a>
        </li>`;
    }
    
    // Last page (if not in range)
    if (end < totalPages) {
        if (end < totalPages - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        html += `<li class="page-item"><a href="#" onclick="paginateAJAX(${totalPages}); return false;" class="page-link">${totalPages}</a></li>`;
    }
    
    // Next button
    if (currentPage < totalPages) {
        html += `<li class="page-item">
            <a href="#" onclick="paginateAJAX(${currentPage + 1}); return false;" class="page-link">Next</a>
        </li>`;
    } else {
        html += `<li class="page-item disabled"><span class="page-link">Next</span></li>`;
    }
    
    html += `
                </ul>
            </nav>
        </div>
    `;
    
    return html;
}
function performLiveSearch(query) {
    if (!query || query.length === 0) {
        return;
    }

    const container = $('#orders-list-container');
    const page = new URLSearchParams(window.location.search).get('page') || 1; // Get current page
    
    $.ajax({
        url: window.location.pathname + '/search',
        method: 'GET',
        data: {
            search: query,
            page: page,  // ✅ Include page number
            per_page: 15, // ✅ Match your perPage setting
            sort: currentSortOrder,
            status: selectedStatus !== 'all' ? selectedStatus : '',
            today: $('#filterTodayOnly').is(':checked') ? '1' : '0'
        },
        dataType: 'json',
        timeout: 5000,
        beforeSend: function() {
            container.html(`
                <div class="col-12 text-center p-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Searching...</span>
                    </div>
                    <p class="mt-2 text-muted">Searching for "<strong>${escapeHtml(query)}</strong>"...</p>
                </div>
            `);
        },
        success: function(response) {
            if (response.success && response.data && response.data.length > 0) {
                const html = buildOrderCardsHTML(response.data);
                container.html(html);
                allOrderCards = container.find('> .col-md-6').toArray();
                
                // ✅ Remove old pagination if exists
                container.next('nav').remove();
                
                // ✅ Build pagination with search query
                const paginationHtml = buildPaginationHTML(
                    query, 
                    response.page, 
                    response.total, 
                    response.perPage
                );
                
                if (paginationHtml) {
                    container.after(paginationHtml);
                }
                
                showNotification(`Found ${response.count} orders matching "${query}"`, 'info');
                
            } else if (response.count === 0) {
                container.html(`
                    <div class="col-12 text-center p-5">
                        <p class="text-muted">
                            <i class="fas fa-search"></i><br>
                            No orders found matching "<strong>${escapeHtml(query)}</strong>"
                        </p>
                    </div>
                `);
            } else {
                container.html('<div class="col-12 text-danger text-center p-5">Error loading results</div>');
            }
        },
        error: function(xhr, status, error) {
            console.error('Search error:', error);
            container.html(`
                <div class="col-12 text-danger text-center p-5">
                    <i class="fas fa-exclamation-circle"></i> Search failed. Please try again.
                </div>
            `);
        }
    });
}

// Build HTML from order data (keeps HTML out of controller!)
function buildOrderCardsHTML(orders) {
    if (!orders || orders.length === 0) {
        return '<div class="col-12 text-center p-5 text-muted">No orders found.</div>';
    }

    let html = '';

    orders.forEach(order => {
        // Determine status badge colors
        const statusColors = {
            'pending': 'warning',
            'preparing': 'info',
            'ready': 'success',
            'served': 'dark',
            'completed': 'secondary',
            'cancelled': 'danger',
            'created': 'secondary',
            'confirmed': 'primary'
        };

        const workflowClass = statusColors[order.status] || 'secondary';
        const workflowText = capitalizeFirst(order.status);

        // Payment badge (if paid)
        const paymentBadge = (order.payment_status === 'paid' && order.status !== 'completed')
            ? `<span class="badge payment-badge bg-success">Paid</span>`
            : '';

        // Format order time
        const orderDate = new Date(order.ordered_at || order.created_at);
        const orderTime = orderDate.toLocaleTimeString('en-US', { 
            hour: '2-digit', 
            minute: '2-digit',
            hour12: true 
        });

        // Build items list
        const itemsHTML = order.items.map(item => `
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="small">${escapeHtml(item.menu_item_name || item.item_name)} x${item.quantity}</span>
                <span class="small">₱${parseFloat(item.unit_price || 0).toFixed(2)}</span>
            </div>
        `).join('');

        // Build action buttons
        let actionButtons = '';
        if (order.status === 'created') {
            actionButtons = `<button class="btn btn-sm btn-outline-secondary" onclick="confirmOrder(${order.id})">
                <i class="fas fa-check"></i> Confirm
            </button>`;
        } else if (order.status === 'pending') {
            actionButtons = `<button class="btn btn-sm btn-outline-info" onclick="startPreparing(${order.id})">
                <i class="fas fa-play"></i> Start
            </button>`;
        } else if (order.status === 'preparing') {
            actionButtons = `<button class="btn btn-sm btn-outline-success" onclick="markReady(${order.id})">
                <i class="fas fa-check"></i> Ready
            </button>`;
        } else if (order.status === 'ready') {
            actionButtons = `<button class="btn btn-sm btn-outline-secondary" onclick="markServed(${order.id})">
                <i class="fas fa-check-circle"></i> Served
            </button>`;
        }

        // Build card HTML
        html += `
            <div class="col-md-6 col-lg-4 mb-3">
                <div class="card order-card" 
                    data-order-id="${order.id}" 
                    data-status="${order.status}"
                    data-payment-status="${order.payment_status}"
                    data-created-at="${order.ordered_at || order.created_at}"
                    data-order-number="${order.id}"
                    data-table-id="${order.table_id || ''}"
                    data-customer="${escapeHtml(order.customer_name || '')}">

                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0">Order #${order.order_number}</h6>
                        <div class="d-flex gap-1">
                            <span class="badge status-badge bg-${workflowClass}">
                                ${workflowText}
                            </span>
                            ${paymentBadge}
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-8">
                                <p class="mb-1"><strong>Table ${order.table_id || 'N/A'}</strong></p>
                                <p class="mb-1 text-muted small">${order.guest_count || 'N/A'} guests</p>
                                <p class="mb-1 text-muted small">Ordered: ${orderTime}</p>
                            </div>
                            <div class="col-4 text-end">
                                <h6 class="text-primary mb-0">
                                    ₱${parseFloat(order.total_amount || 0).toFixed(2)}
                                </h6>
                            </div>
                        </div>

                        <hr class="my-2">

                        <div class="order-items">
                            ${itemsHTML}
                        </div>

                        <div class="mt-3">
                            <div class="btn-group w-100">
                                ${actionButtons}
                                <button class="btn btn-sm btn-outline-primary" onclick="viewOrderWithEdit(${order.id})">
                                    <i class="fas fa-eye"></i> View
                                </button>
                                <button class="btn btn-sm btn-outline-info" onclick="reprintReceipt(${order.id})">
                                    <i class="fas fa-print"></i> Receipt
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    return html;
}

// Helper to capitalize first letter
function capitalizeFirst(str) {
    return str.charAt(0).toUpperCase() + str.slice(1);
}


// Update pagination info dynamically
function updatePaginationInfo(pagination) {
    const paginationContainer = $('.d-flex.justify-content-between.align-items-center.mt-3');
    if (paginationContainer.length && pagination.html) {
        paginationContainer.html(pagination.html);
    }
}
function showNotification(message, type = 'info') {
    // Map type to Bootstrap alert class
    const classMap = {
        success: 'alert-success',
        error:   'alert-danger',
        info:    'alert-info',
        warning: 'alert-warning'
    };
    const alertClass = classMap[type] || 'alert-info';

    const alertHtml = `
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed"
             style="top: 20px; right: 20px; z-index: 9999; min-width: 250px;">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`;

    const $alert = $(alertHtml).appendTo('body');
    setTimeout(() => $alert.alert('close'), 3000);
}
function filterOrders(status) {
    // Store selection and run unified filter (keeps existing behavior but composes with search/today/sort)
    selectedStatus = status;
    applyCombinedFilters();
}

// Debounce helper
function debounce(fn, wait) {
    let t;
    return function() {
        const args = arguments;
        clearTimeout(t);
        t = setTimeout(() => fn.apply(this, args), wait);
    };
}

// Build a date -> cards index once at load to avoid recomputing each checkbox toggle
function buildDateIndex() {
    dateIndex = {};
    allOrderCards.forEach(card => {
        const $card = $(card).find('.order-card');
        // Prefer data-created-at attribute (ISO date/time) else try to find element
        let created = $card.attr('data-created-at');
        if (!created) {
            const text = $card.find('.order-created-at').text();
            created = text || '';
        }

        const d = parseCardDate(created);
        if (!d) return;
        const key = d.toISOString().slice(0,10); // YYYY-MM-DD
        if (!dateIndex[key]) dateIndex[key] = [];
        dateIndex[key].push(card);
    });
}

function parseCardDate(value) {
    if (!value) return null;
    // If already ISO-ish, try Date parse
    const d = new Date(value);
    if (!isNaN(d.getTime())) return d;

    // Try to extract yyyy-mm-dd with regex
    const m = value.match(/(\d{4}-\d{2}-\d{2})/);
    if (m) return new Date(m[1]);

    return null;
}

// Apply status + search + today-only combined filter
function applyCombinedFilters() {
    const status    = selectedStatus || 'all';
    const todayOnly = $('#filterTodayOnly').is(':checked');
    const query     = (currentSearchQuery || '').toLowerCase();

    // ✅ Local date string YYYY-MM-DD (avoids UTC mismatch)
    const now       = new Date();
    const localToday = now.getFullYear() + '-' +
                       String(now.getMonth() + 1).padStart(2, '0') + '-' +
                       String(now.getDate()).padStart(2, '0');

    allOrderCards.forEach(card => {
        const $card         = $(card).find('.order-card');
        const workflowStatus = $card.attr('data-status');
        const paymentStatus  = $card.attr('data-payment-status');
        const orderedAt      = $card.attr('data-created-at') || '';
        const orderNum       = $card.attr('data-order-number') || '';
        const tableId        = $card.attr('data-table-id')    || '';
        const customer       = $card.attr('data-customer')    || '';

        // Status filter
        let statusOk = false;
        if (status === 'all')       statusOk = true;
        else if (status === 'paid') statusOk = paymentStatus === 'paid';
        else                        statusOk = workflowStatus === status;

        // ✅ Today filter — simple string startsWith, no timezone issues
        const dateOk = todayOnly ? orderedAt.startsWith(localToday) : true;

        // Search filter
        const searchOk = query
            ? (orderNum.toLowerCase().includes(query)
            || tableId.toString().includes(query)
            || customer.toLowerCase().includes(query))
            : true;

        if (statusOk && dateOk && searchOk) {
            $(card).show();
        } else {
            $(card).hide();
        }
    });

    sortOrders(currentSortOrder);
}

// Backwards-compatible functions used by inline handlers in orders.php
function applyOrderFilters() {
    // If first argument is true, do a server reload to apply global filters (used by Today checkbox)
    const args = Array.prototype.slice.call(arguments);
    const reload = !!args[0];

    if (reload) {
        // Build query params preserving status and per_page, reset to page=1
        const params = new URLSearchParams(window.location.search);
        const todayChecked = $('#filterTodayOnly').length ? $('#filterTodayOnly').is(':checked') : ($('#todayOnlyCheckbox').length ? $('#todayOnlyCheckbox').is(':checked') : true);
        params.set('today', todayChecked ? '1' : '0');
        // Preserve status if selected
        const status = $('input[name="statusFilter"]:checked').val();
        if (status) params.set('status', status);
        // Reset to first page when changing filter
        params.set('page', '1');
        // Keep per_page if present
        // Navigate to new URL
        const base = window.location.pathname;
        window.location.href = base + '?' + params.toString();
        return;
    }

    const v1 = $('#ordersSearch').length ? $('#ordersSearch').val() : '';
    const v2 = $('#orderSearchInput').length ? $('#orderSearchInput').val() : '';
    currentSearchQuery = (v1 || v2 || '').trim().toLowerCase();
    applyCombinedFilters();
}

function setOrderSort(order) {
    currentSortOrder = order;
    $('#sortNewestBtn').toggleClass('active', order === 'newest');
    $('#sortOldestBtn').toggleClass('active', order === 'oldest');
    sortOrders(order);
}

// Sort order cards under #orders-list-container by created date or fallback to order id
function sortOrders(order) {
    const container = $('#orders-list-container');
    if (!container.length) return;

    const items = container.children('.col-md-6').get();

    items.sort((a,b) => {
        const acard = $(a).find('.order-card');
        const bcard = $(b).find('.order-card');

        const ad = parseCardDate(acard.attr('data-created-at')) || new Date(parseInt(acard.attr('data-order-id')) || 0);
        const bd = parseCardDate(bcard.attr('data-created-at')) || new Date(parseInt(bcard.attr('data-order-id')) || 0);

        if (order === 'oldest') {
            return ad - bd;
        }
        // newest default
        return bd - ad;
    });

    // Re-append in sorted order
    items.forEach(it => container.append(it));
}
// ✅ ADD THESE HELPER FUNCTIONS (before openEditOrderModal)
function getOrderTypeDisplay(orderType) {
    const typeConfig = {
        'dine_in': {
            icon: '🍽️',
            label: 'Dine In',
            class: 'order-type-dine_in'
        },
        'takeout': {
            icon: '📦',
            label: 'Takeout',
            class: 'order-type-takeout'
        },
        'delivery': {
            icon: '🚚',
            label: 'Delivery',
            class: 'order-type-delivery'
        },
        'drive_through': {
            icon: '🚗',
            label: 'Drive Through',
            class: 'order-type-drive_through'
        }
    };
    
    const config = typeConfig[orderType] || { icon: '📋', label: orderType, class: 'order-type-dine_in' };
    return `<span class="order-type-badge ${config.class}">${config.icon} ${config.label}</span>`;
}

function getStatusBadgeClass(status) {
    const statusColors = {
        'pending': 'warning',
        'preparing': 'info',
        'ready': 'success',
        'served': 'success',
        'completed': 'secondary',
        'cancelled': 'danger'
    };
    return statusColors[status] || 'secondary';
}

function getStatusText(status) {
    const statusTexts = {
        'created': 'Created',
        'pending': 'Pending',
        'confirmed': 'Confirmed',
        'preparing': 'Preparing',
        'ready': 'Ready',
        'served': 'Served',
        'paid': 'Paid',
        'completed': 'Completed',
        'cancelled': 'Cancelled'
    };
    return statusTexts[status] || status;
}
function openEditOrderModal(orderId, order) {
    currentOrderId = orderId;
    currentOrderItems = order.items || [];
    
    // Get the order type display
    const orderTypeDisplay = getOrderTypeDisplay(order.order_type);
    
    // Create modal with POS-style details at top
    const modalHtml = `
        <div class="modal fade" id="editOrderModal" tabindex="-1">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">Edit Order - #${order.order_number}</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <!-- ✅ READ-ONLY ORDER DETAILS (POS-STYLE) -->
                    <div class="modal-body border-bottom">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Table:</strong> ${order.table_number ? 'Table ' + order.table_number : 'N/A'}</p>
                                <p><strong>Customer:</strong> ${order.customer_name || 'Walk-in'}</p>
                                <p><strong>Order Type:</strong> ${orderTypeDisplay}</p>
                                <p><strong>Status:</strong> <span class="badge bg-${getStatusBadgeClass(order.status)}">${getStatusText(order.status)}</span></p>
                            </div>
                            <div class="col-md-6 text-end">
                                <p><strong>Order Time:</strong> ${new Date(order.created_at).toLocaleString()}</p>
                                <p><strong>Items:</strong> ${order.items ? order.items.length : 0}</p>
                                <p><strong>Total:</strong> <span class="h5 text-primary">₱${parseFloat(order.total_amount || 0).toFixed(2)}</span></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- ✅ EDITABLE SECTION -->
                    <div class="modal-body">
                        <div class="row">
                            <!-- Left: Order Information (Editable) -->
                            <div class="col-md-4">
                                <h6 class="mb-3">Modify Order</h6>
                                
                                <!-- Order Type Selector (Editable) -->
                                <div class="mb-2">
                                    <label class="form-label"><strong>Order Type:</strong></label>
                                    <select class="form-select form-select-sm" id="editOrderTypeSelect" onchange="handleOrderTypeChangeInModal(${order.id}, this.value)">
                                        <option value="dine_in" ${order.order_type === 'dine_in' ? 'selected' : ''}>🍽️ Dine In</option>
                                        <option value="takeout" ${order.order_type === 'takeout' ? 'selected' : ''}>📦 Takeout</option>
                                        <option value="delivery" ${order.order_type === 'delivery' ? 'selected' : ''}>🚚 Delivery</option>
                                        <option value="drive_through" ${order.order_type === 'drive_through' ? 'selected' : ''}>🚗 Drive Through</option>
                                    </select>
                                </div>

                                <!-- Table Selection (Dine In Only) -->
                                <div class="mb-3" id="table-field-edit" style="display: none;">
                                    <label class="form-label"><strong>Table Number:</strong></label>
                                    <select class="form-select form-select-sm" id="editTableSelect">
                                        <option value="">-- Select a Table --</option>
                                    </select>
                                </div>
                                
                                <!-- Hidden fields for tracking -->
                                <input type="hidden" id="currentOrderTableId" value="${order.table_id || ''}">
                                <input type="hidden" id="originalOrderType" value="${order.order_type}">
                                <input type="hidden" id="originalOrderStatus" value="${order.status}">
                            </div>

                            <!-- Right: Order Items -->
                            <div class="col-md-8">
                                <h6 class="mb-3">Manage Items</h6>

                                <!-- Add Item Section -->
                                <div class="card mb-3" id="pos_addItemCard" style="background-color: #f8f9fa;">
                                    <div class="card-body p-2">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-7">
                                                <select class="form-select form-select-sm" id="pos_addMenuItemSelect">
                                                    <option value="">- Select an item to add -</option>
                                                </select>
                                            </div>
                                            <div class="col-3">
                                                <input type="number" class="form-control form-control-sm" id="pos_addItemQuantity" value="1" min="1">
                                            </div>
                                            <div class="col-2">
                                                <button class="btn btn-sm btn-success w-100" onclick="addItemToOrderPOS(${order.id})">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Items Table -->
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Qty</th>
                                                <th>Price</th>
                                                <th>Total</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody id="pos_edit_order_items_table">
                                    ${order.items ? order.items.map(item => `
                                        <tr data-order-item-id="${item.id}">
                                            <td>${item.item_name || item.menu_item_name || 'Unknown Item'}</td>
                                            <td>${item.quantity}</td>
                                            <td>₱${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                                            <td>₱${parseFloat(item.total_price || (item.unit_price * item.quantity) || 0).toFixed(2)}</td>
                                            <td><button class="btn btn-sm btn-danger" onclick="deleteItemFromOrderPOS(${item.id})"><i class="fas fa-trash"></i></button></td>
                                        </tr>
                                    `).join('') : '<tr><td colspan="5" class="text-center">No items</td></tr>'}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    $('#editOrderModal').remove();
    
    // Add modal to body
    $('body').append(modalHtml);
    
    // Show modal FIRST
    const modal = new bootstrap.Modal(document.getElementById('editOrderModal'));
    modal.show();
    
    // Then load menu items (after modal is shown)
    setTimeout(() => {
        loadMenuItemsForSelectionPOS();
        
        // Show table field if dine-in
        if (order.order_type === 'dine_in') {
            $('#table-field-edit').show();
            loadAvailableTables();
            if (order.table_id) {
                setTimeout(() => {
                    $('#editTableSelect').val(order.table_id);
                }, 300);
            }
        }
    }, 300);
}
// Helper function to escape HTML and prevent XSS
function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}
function markReady(orderId) {
    if (!confirm('Mark order #' + orderId + ' as ready?')) return;

    $.ajax({
        url: OrdersConfig.urls.updateStatus,
        method: 'POST',
        data: {
            order_id: orderId,
            status: 'ready'
        },
        success: function (response) {

            const orderCard = $(`.order-card[data-order-id="${orderId}"]`);
            const paymentStatus = orderCard.attr('data-payment-status');

            // Update badge
            orderCard.find('.status-badge')
                .removeClass('bg-warning bg-info bg-success bg-secondary')
                .addClass('bg-success')
                .text('Ready');

            // Update workflow status ONLY
            orderCard.attr('data-status', 'ready')
                .data('status', 'ready');
            // Update buttons
            orderCard.find('.btn-group').html(`
                <button class="btn btn-sm btn-outline-secondary" onclick="markServed(${orderId})">
                    <i class="fas fa-check-circle"></i> Served
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="viewOrderWithEdit(${orderId})">
                    <i class="fas fa-eye"></i> View
                </button>
            `);

            showNotification('Order #' + orderId + ' marked as ready!', 'success');
        },
        error: function(xhr) {
            alert('Error: ' + (xhr.responseJSON ? xhr.responseJSON.error : 'Server Error'));
        }
    });
}

// Created → Pending
function confirmOrder(orderId) {
    if (!confirm(`Confirm order #${orderId}?`)) return;

    $.ajax({
        url: OrdersConfig.urls.updateStatus,
        method: 'POST',
        data: { order_id: orderId, status: 'pending' },
        success: function(response) {
            const orderCard = $(`.order-card[data-order-id="${orderId}"]`);

            orderCard.find('.status-badge')
                .removeClass('bg-secondary bg-warning bg-info bg-success bg-dark bg-danger')
                .addClass('bg-warning')
                .text('Pending');

            orderCard.attr('data-status', 'pending');

            orderCard.find('.btn-group').html(`
                <button class="btn btn-sm btn-outline-info" onclick="startPreparing(${orderId})">
                    <i class="fas fa-play"></i> Start
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="viewOrderWithEdit(${orderId})">
                    <i class="fas fa-eye"></i> View
                </button>
                <button class="btn btn-sm btn-outline-info" onclick="reprintReceipt(${orderId})">
                    <i class="fas fa-print"></i> Receipt
                </button>
            `);

            showNotification(`Order #${orderId} confirmed!`, 'success');
        },
        error: function(xhr) {
            alert('Error: ' + (xhr.responseJSON?.error ?? 'Server Error'));
        }
    });
}

// Pending → Preparing
function startPreparing(orderId) {
    if (!confirm(`Start preparing order #${orderId}?`)) return;

    $.ajax({
        url: OrdersConfig.urls.updateStatus,
        method: 'POST',
        data: { order_id: orderId, status: 'preparing' },
        success: function(response) {
            const orderCard = $(`.order-card[data-order-id="${orderId}"]`);

            orderCard.find('.status-badge')
                .removeClass('bg-secondary bg-warning bg-info bg-success bg-dark bg-danger')
                .addClass('bg-info')
                .text('Preparing');

            orderCard.attr('data-status', 'preparing');

            orderCard.find('.btn-group').html(`
                <button class="btn btn-sm btn-outline-success" onclick="markReady(${orderId})">
                    <i class="fas fa-check"></i> Ready
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="viewOrderWithEdit(${orderId})">
                    <i class="fas fa-eye"></i> View
                </button>
                <button class="btn btn-sm btn-outline-info" onclick="reprintReceipt(${orderId})">
                    <i class="fas fa-print"></i> Receipt
                </button>
            `);

            showNotification(`Order #${orderId} is now being prepared!`, 'success');
        },
        error: function(xhr) {
            alert('Error: ' + (xhr.responseJSON?.error ?? 'Server Error'));
        }
    });
}
function markServed(orderId) {
    if (confirm('Mark order # ' + orderId + ' as served?')) {
        $.ajax({
            url: OrdersConfig.urls.updateStatus,
            method: 'POST',
            data: {
                order_id: orderId,
                status: 'served'
            },
            success: function (response) {
                const orderCard = $(`.order-card[data-order-id="${orderId}"]`);
                const paymentStatus = orderCard.attr('data-payment-status');

                let newStatus = 'served';

                orderCard.attr('data-status', 'served');

                orderCard.find('.status-badge')
                    .removeClass('bg-warning bg-info bg-success bg-secondary')
                    .addClass('bg-dark')
                    .text('Served');;

            showNotification('Order #' + orderId + ' updated!', 'success');

                // Update buttons
                orderCard.find('.btn-group').html(`
                    <button class="btn btn-sm btn-outline-primary" onclick="viewOrderWithEdit(${orderId})">
                        <i class="fas fa-eye"></i>View
                    </button>
                     <button class="btn btn-sm btn-outline-info" onclick="reprintReceipt(${orderId})">
                        <i class="fas fa-print"></i> Receipt
                    </button>
                    `);
                    showNotification('Order #' + orderId + ' marked as served!', 'success');
            },
            error: function(xhr) {
                alert('Error: ' + (xhr.responseJSON ? xhr.responseJSON.error : 'Server Error'));
            }
        });
    }
}

function proceedToPayment(orderId) {
    window.location.href = `${OrdersConfig.urls.payment}/${orderId}`;
}

// Allows you to view details to the right side of the screen when you click something
function viewOrder(orderId) {
    // Show loading state
    $('#viewOrderContent').html('<p class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Loading Order Details...</p>');

    $.ajax({
        url: OrdersConfig.urls.orderDetails + '/' + orderId,
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            console.log("AJAX Response:", response);  // ← ADD THIS
            console.log("Order object:", response.order);  // ← ADD THIS
            console.log("Table number:", response.order.table_number);  // ← ADD THIS
            console.log("Items:", response.order.items);  // ← ADD THIS
            console.log("Items length:", response.order.items.length);  // ← ADD THIS
            
            if (response.success && response.order) {
                const order = response.order;

                // Build items table from backend data
                const itemsRows = order.items.map(item => `
                    <tr>
                        <td>${escapeHtml(item.menu_item_name)}</td>
                        <td class="text-center">${item.quantity}</td>
                        <td class="text-end">₱${parseFloat(item.unit_price).toFixed(2)}</td>
                        <td class="text-end">₱${(parseFloat(item.unit_price) * item.quantity).toFixed(2)}</td>
                    </tr>
                `).join('');

                // Format the order Time
                const orderTime = new Date(order.created_at).toLocaleString();

                // Build the modal HTML
                const html = `
                    <div class="order-details-modal">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <p><strong>Order Details - #ORD${orderId}</strong></p>
                                <p><strong>Table:</strong> ${order.table_number ? 'Table ' + order.table_number : 'N/A'}</p>
                                <p><strong>Customer:</strong> ${order.customer_name ? escapeHtml(order.customer_name) : 'N/A'}</p>
                                <p><strong>Status:</strong> <span class="badge bg-info">${order.status.charAt(0).toUpperCase() + order.status.slice(1)}</span></p>
                            </div>
                            <div class="col-md-6 text-end">
                                <p><strong>Order Time:</strong> ${orderTime}</p>
                                <p><strong>Items:</strong> ${order.items.length}</p>
                                <p><strong>Total:</strong> <span class="text-primary h5">₱${parseFloat(order.total_amount).toFixed(2)}</span></p>
                            </div>
                        </div>
                        <hr>

                        <h6><i class="fas fa-list"></i> Order Items</h6>
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${itemsRows.length > 0 ? itemsRows : '<tr><td colspan="4" class="text-center text-muted">No items</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                `;

                $('#viewOrderContent').html(html);
            } else {
                $('#viewOrderContent').html('<p class="text-danger"><i class="fas fa-exclamation-circle"></i> Failed to load order details</p>');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading order details:', error);
            let errorMessage = 'Failed to load order details';

            if (xhr.status === 404) {
                errorMessage = 'Order not found';
            } else if (xhr.responseJSON && xhr.responseJSON.error) {
                errorMessage = xhr.responseJSON.error;
            }

            $('#viewOrderContent').html(`
                <p class="text-danger">
                    <i class="fas fa-exclamation-circle"></i> ${errorMessage}
                </p>
            `);
        }
    });

    // Show the modal
    $('#viewOrderModal').modal('show');
}


function getOrderDisplayStatus(order) {
    // Both served AND paid = Completed
    if (order.status === 'served' && order.payment_status === 'paid') {
        return {
            status: 'completed',
            text: 'Completed',
            badgeClass: 'bg-success'
        };
    }
    
    // Served but not paid yet
    if (order.status === 'served' && order.payment_status === 'pending') {
        return {
            status: 'served-unpaid',
            text: 'Served (Unpaid)',
            badgeClass: 'bg-warning'
        };
    }
    
    // Paid but not served yet
    if (order.status !== 'served' && order.payment_status === 'paid') {
        return {
            status: 'paid-unserved',
            text: 'Paid (Not Served)',
            badgeClass: 'bg-info'
        };
    }
    
    // Refunded
    if (order.payment_status === 'refunded') {
        return {
            status: 'refunded',
            text: 'Refunded',
            badgeClass: 'bg-danger'
        };
    }
    
    // Standard statuses
    const statusMap = {
        'pending': { text: 'Pending', badgeClass: 'bg-warning' },
        'preparing': { text: 'Preparing', badgeClass: 'bg-info' },
        'ready': { text: 'Ready', badgeClass: 'bg-success' },
        'served': { text: 'Served', badgeClass: 'bg-success' }
    };
    
    const mapping = statusMap[order.status] || { text: order.status, badgeClass: 'bg-secondary' };
    return {
        status: order.status,
        text: mapping.text,
        badgeClass: mapping.badgeClass
    };
}
// ========== EDIT ORDER MODAL VARIABLES & FUNCTIONS ==========
// ========== EDIT ORDER MODAL - COMPLETE JAVASCRIPT ==========

// Load available menu items
function loadMenuItemsForSelection() {
    fetch(OrdersConfig.urls.menuItems,{
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            allMenuItems = data.items;
            
            // Populate the select dropdown
            const select = document.getElementById('addMenuItemSelect');
            select.innerHTML = '<option value="">-- Select an item to add --</option>';
            
            data.items.forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = `${item.name} (₱${parseFloat(item.price).toFixed(2)})`;
                select.appendChild(option);
            });
        }
    })
    .catch(error => console.error('Error loading menu items:', error));
}

// Render order items in the modal
function renderOrderItems() {
    const tbody = document.getElementById('modalOrderItemsTable');
    tbody.innerHTML = '';
    
    if (currentOrderItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">No items in this order</td></tr>';
        updateModalTotals();
        return;
    }
    
    currentOrderItems.forEach(item => {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${escapeHtml(item.item_name || item.name)}</td>
            <td>₱${parseFloat(item.unit_price).toFixed(2)}</td>
            <td>${item.quantity}</td>
            <td>₱${(parseFloat(item.unit_price) * item.quantity).toFixed(2)}</td>
            <td>
                <button class="btn btn-sm btn-danger" onclick="deleteItemFromOrder(${item.id})">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </td>
        `;
        tbody.appendChild(row);
    });
    
    updateModalTotals();
}

// Update totals display in modal
function updateModalTotals() {
    const subtotal = currentOrderItems.reduce((sum, item) => {
        return sum + (parseFloat(item.unit_price) * item.quantity);
    }, 0);
    
    const serviceCharge = subtotal * 0.10;
    const vat = (subtotal + serviceCharge) * 0.12;
    const total = subtotal + serviceCharge + vat;
    
    document.getElementById('modalSubtotal').textContent = '₱' + subtotal.toFixed(2);
    document.getElementById('modalServiceCharge').textContent = '₱' + serviceCharge.toFixed(2);
    document.getElementById('modalVAT').textContent = '₱' + vat.toFixed(2);
    document.getElementById('modalTotal').textContent = '₱' + total.toFixed(2);
}

// Add item to current order
function addItemToCurrentOrder() {
    const menuItemId = document.getElementById('addMenuItemSelect').value;
    const quantity = parseInt(document.getElementById('addItemQuantity').value) || 1;
    
    if (!menuItemId) {
        showNotification('Please select an item', 'error');
        return;
    }
    
    if (quantity < 1) {
        showNotification('Quantity must be at least 1', 'error');
        return;
    }
    
    // Send request to add item
    fetch(OrdersConfig.urls.addOrderItem, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>',
            order_id: currentOrderId,
            menu_item_id: menuItemId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Item added successfully', 'success');
            
            // Find the menu item to add to our local array
            const menuItem = allMenuItems.find(item => item.id == menuItemId);
            if (menuItem) {
                // Check if item already exists in order
                const existingItem = currentOrderItems.find(item => item.menu_item_id == menuItemId);
                if (existingItem) {
                    existingItem.quantity += quantity;
                } else {
                    currentOrderItems.push({
                        id: data.item_id,
                        menu_item_id: menuItemId,
                        item_name: menuItem.name,
                        unit_price: menuItem.price,
                        quantity: quantity
                    });
                }
            }
            
            // Reset form and re-render
            document.getElementById('addMenuItemSelect').value = '';
            document.getElementById('addItemQuantity').value = 1;
            renderOrderItems();
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error adding item: ' + error.message, 'error');
    });
}

// Delete item from order
function deleteItemFromOrder(orderItemId) {
    if (!confirm('Are you sure you want to delete this item?')) {
        return;
    }
    
    fetch(OrdersConfig.urls.deleteOrderItem, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '<?= csrf_hash() ?>',
            'X-Requested-With': 'XMLHttpRequest',
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            '<?= csrf_token() ?>': '<?= csrf_hash() ?>',
            order_item_id: orderItemId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Item deleted successfully', 'success');
            
            // Remove from local array
            currentOrderItems = currentOrderItems.filter(item => parseInt(item.id) !== parseInt(orderItemId));
            renderOrderItems();
        } else {
            showNotification('Error: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error deleting item: ' + error.message, 'error');
    });
}

// Cancel order
document.addEventListener('DOMContentLoaded', function() {
    const cancelBtn = document.getElementById('cancelOrderBtn');
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            if (!confirm('Are you sure you want to cancel this entire order?')) {
                return;
            }
            // Add your cancel order logic here
            showNotification('Order cancelled', 'info');
            bootstrap.Modal.getInstance(document.getElementById('editOrderModal')).hide();
        });
    }
});

// View Order with Edit Modal
function viewOrderWithEdit(orderId) {
    // First get order details
    $.ajax({
        url: OrdersConfig.urls.orderDetails + '/' + orderId,
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success && response.order) {
                // Open edit modal instead of view modal
                openEditOrderModal(orderId, response.order);
            }
        },
        error: function(xhr) {
            showNotification('Error loading order', 'error');
        }
    });
}
function reprintReceipt(orderId) {
    window.open(`${OrdersConfig.urls.receipt}/${orderId}`, '_blank');
}
function refreshOrders() {
    location.reload();
}


