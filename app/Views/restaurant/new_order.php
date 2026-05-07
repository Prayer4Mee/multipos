<?= $this->extend('layouts/main') ?>

<?= $this->section('head') ?>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    * { font-family: 'DM Sans', sans-serif; }

    /* ── Strip main.php's p-5 + overflow-auto for this page only ── */
    .content-area {
        padding: 0 !important;
        overflow: hidden !important;
    }

    /* ── Page background ─────────────────────────────── */
    .pos-wrapper {
        display: flex;
        flex-wrap: nowrap;
        gap: 0;
        width: 100%;
        height: calc(100vh - 56px);
        overflow: hidden;
        background: #f1f5f9;
    }

    /* ══════════════════════════════════════════════════
       LEFT PANEL — Menu
    ══════════════════════════════════════════════════ */
    .menu-panel {
        flex: 1;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        padding: 1.25rem;
        gap: 0.875rem;
        min-width: 0;
        container-type: inline-size;
    }

    /* ── Top bar ─────────────────────────────────────── */
    .menu-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }
    .menu-topbar h1 {
        font-size: 1.35rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        white-space: nowrap;
    }
    .search-wrap {
        position: relative;
        flex: 1;
        max-width: 340px;
    }
    .search-wrap i {
        position: absolute;
        left: 0.875rem;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
    }
    .search-wrap input {
        width: 100%;
        padding: 0.55rem 1rem 0.55rem 2.25rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 0.875rem;
        background: #fff;
        outline: none;
        transition: border-color 0.2s;
    }
    .search-wrap input:focus { border-color: #e74c3c; }

    .back-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.5rem 1rem;
        border-radius: 10px;
        border: 1.5px solid #e2e8f0;
        background: #fff;
        color: #475569;
        font-size: 0.8rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s;
        white-space: nowrap;
    }
    .back-btn:hover { border-color: #e74c3c; color: #e74c3c; background: #fff5f5; }

    /* ── Category pills ──────────────────────────────── */
    .category-scroll {
        display: flex;
        gap: 0.5rem;
        overflow-x: scroll;
        padding-bottom: 2px;
        scrollbar-width: none;
        scroll-behavior: smooth;
        -webkit-overflow-scrolling: touch;
        flex-wrap: nowrap;
        flex: 1;
        min-width: 0;
    }
    .category-scroll::-webkit-scrollbar { display: none; }

    .cat-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.45rem 1rem;
        border-radius: 999px;
        border: 1.5px solid #e2e8f0;
        background: #fff;
        color: #64748b;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        flex-shrink: 0;
        transform: translateY(0);
    }
    .cat-pill:hover { border-color: #e74c3c; color: #e74c3c; transform: translateY(-1px); }
    .cat-pill.active {
        background: #e74c3c;
        border-color: #e74c3c;
        color: #fff;
        box-shadow: 0 4px 12px rgba(231,76,60,0.3);
        transform: translateY(-1px);
    }
    .cat-pill .cat-count {
        background: rgba(255,255,255,0.25);
        border-radius: 999px;
        padding: 0 0.35rem;
        font-size: 0.7rem;
    }
    .cat-pill:not(.active) .cat-count {
        background: #f1f5f9;
        color: #94a3b8;
    }

    /* Smooth hide/show for filtered cards */
    #menu-grid .menu-card.hidden { display: none; }

    /* ── Menu grid ───────────────────────────────────── */
    .menu-grid-wrap {
        flex: 1;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: #e2e8f0 transparent;
    }
    .menu-grid-wrap::-webkit-scrollbar { width: 5px; }
    .menu-grid-wrap::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 999px; }

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 0.75rem;
        transition: all 0.3s ease;
    }

    .menu-card {
        background: #fff;
        border-radius: 14px;
        overflow: hidden;
        border: 1.5px solid #f1f5f9;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
    }
    .menu-card:hover {
        border-color: #e74c3c;
        box-shadow: 0 8px 24px rgba(231,76,60,0.12);
        transform: translateY(-2px);
    }
    .menu-card.in-order { border-color: #e74c3c; }
    .menu-card.in-order::after {
        content: '';
        position: absolute;
        top: 8px; right: 8px;
        width: 10px; height: 10px;
        border-radius: 999px;
        background: #e74c3c;
    }

    .menu-card-img {
        height: 90px;
        background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        position: relative;
        overflow: hidden;
    }
    .menu-card-img::before {
        content: '';
        position: absolute;
        inset: 0;
        background: inherit;
        opacity: 0.5;
    }

    /* Vary colors per category via data attr */
    .menu-card[data-cat-color="0"] .menu-card-img { background: linear-gradient(135deg, #ffecd2, #fcb69f); }
    .menu-card[data-cat-color="1"] .menu-card-img { background: linear-gradient(135deg, #a1c4fd, #c2e9fb); }
    .menu-card[data-cat-color="2"] .menu-card-img { background: linear-gradient(135deg, #d4fc79, #96e6a1); }
    .menu-card[data-cat-color="3"] .menu-card-img { background: linear-gradient(135deg, #f6d365, #fda085); }
    .menu-card[data-cat-color="4"] .menu-card-img { background: linear-gradient(135deg, #f093fb, #f5576c); }
    .menu-card[data-cat-color="5"] .menu-card-img { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .menu-card[data-cat-color="6"] .menu-card-img { background: linear-gradient(135deg, #43e97b, #38f9d7); }
    .menu-card[data-cat-color="7"] .menu-card-img { background: linear-gradient(135deg, #fa709a, #fee140); }

    .menu-card-body { padding: 0.6rem 0.75rem 0.75rem; }
    .menu-card-name {
        font-size: 0.8rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 0.2rem;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .menu-card-price {
        font-size: 0.9rem;
        font-weight: 700;
        color: #e74c3c;
    }
    .menu-card-add {
        position: absolute;
        bottom: 0.6rem;
        right: 0.6rem;
        width: 26px; height: 26px;
        border-radius: 999px;
        background: #e74c3c;
        color: #fff;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        cursor: pointer;
        transition: all 0.2s;
        box-shadow: 0 3px 8px rgba(231,76,60,0.35);
    }
    .menu-card-add:hover { background: #c0392b; transform: scale(1.1); }

    .card-qty-badge {
        position: absolute;
        top: 8px; left: 8px;
        background: #e74c3c;
        color: #fff;
        font-size: 0.65rem;
        font-weight: 700;
        border-radius: 999px;
        padding: 1px 7px;
        display: none;
        z-index: 2;
    }
    .menu-card.in-order .card-qty-badge { display: block; }

    .no-results {
        grid-column: 1/-1;
        text-align: center;
        padding: 3rem 1rem;
        color: #94a3b8;
    }
    .no-results i { font-size: 2.5rem; margin-bottom: 0.75rem; display: block; }

    /* ══════════════════════════════════════════════════
       RIGHT PANEL — Order Summary
       Single base rule — no duplicates
    ══════════════════════════════════════════════════ */
    .order-panel {
        width: 320px;
        min-width: 320px;
        flex-shrink: 0;
        background: #fff;
        display: flex;
        flex-direction: column;
        overflow: hidden;      /* clips children so only order-items-wrap scrolls */
        min-height: 0;         /* allows flex children to shrink below content size */
        border-left: 1px solid #e2e8f0;
        box-shadow: -4px 0 20px rgba(0,0,0,0.18);
        align-self: stretch;
    }

    /* Prevent these sections from growing — only order-items-wrap should flex */
    .order-panel-header,
    .order-form,
    .order-totals,
    .create-order-btn {
        flex-shrink: 0;
    }

    .order-panel-header {
        padding: 1.1rem 1.25rem 0.875rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .order-panel-header h2 {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .order-count-badge {
        background: #e74c3c;
        color: #fff;
        font-size: 0.7rem;
        font-weight: 700;
        border-radius: 999px;
        padding: 2px 8px;
    }

    /* ── Form fields ─────────────────────────────────── */
    .order-form {
        padding: 0.875rem 1.25rem;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        gap: 0.6rem;
    }
    .order-form label {
        font-size: 0.72rem;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 0.2rem;
        display: block;
    }
    .order-form select,
    .order-form input[type="text"],
    .order-form input[type="number"] {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 8px;
        font-size: 0.85rem;
        color: #1e293b;
        background: #fafafa;
        outline: none;
        transition: border-color 0.2s;
    }
    .order-form select:focus,
    .order-form input:focus { border-color: #e74c3c; background: #fff; }

    .form-row { display: flex; gap: 0.5rem; }
    .form-row > div { flex: 1; }

    /* ── Order items list — THE scroll container ─────── */
    .order-items-wrap {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 0.875rem 1.25rem;
        scrollbar-width: thin;
        scrollbar-color: #e2e8f0 transparent;
        overscroll-behavior: contain;
        -webkit-overflow-scrolling: touch;
    }
    .order-items-wrap::-webkit-scrollbar { width: 4px; }
    .order-items-wrap::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 999px; }

    .empty-cart {
        text-align: center;
        padding: 2rem 1rem;
        color: #94a3b8;
    }
    .empty-cart i { font-size: 2rem; margin-bottom: 0.5rem; display: block; }
    .empty-cart p { font-size: 0.82rem; margin: 0; }

    .order-line {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        padding: 0.6rem 0;
        border-bottom: 1px solid #f8fafc;
    }
    .order-line:last-child { border-bottom: none; }

    .order-line-info { flex: 1; min-width: 0; }
    .order-line-name {
        font-size: 0.82rem;
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .order-line-unit { font-size: 0.72rem; color: #94a3b8; }

    .qty-ctrl { display: flex; align-items: center; gap: 0.25rem; }
    .qty-btn {
        width: 22px; height: 22px;
        border-radius: 6px;
        border: 1.5px solid #e2e8f0;
        background: #fff;
        color: #475569;
        font-size: 0.65rem;
        cursor: pointer;
        display: flex; align-items: center; justify-content: center;
        transition: all 0.15s;
        flex-shrink: 0;
    }
    .qty-btn:hover { border-color: #e74c3c; color: #e74c3c; }
    .qty-num {
        font-size: 0.82rem;
        font-weight: 700;
        color: #1e293b;
        min-width: 1.2rem;
        text-align: center;
    }
    .order-line-price {
        font-size: 0.82rem;
        font-weight: 700;
        color: #e74c3c;
        white-space: nowrap;
    }
    .remove-btn {
        background: none;
        border: none;
        color: #cbd5e1;
        font-size: 0.75rem;
        cursor: pointer;
        padding: 0.1rem;
        transition: color 0.15s;
        flex-shrink: 0;
    }
    .remove-btn:hover { color: #e74c3c; }

    /* ── Totals ──────────────────────────────────────── */
    .order-totals {
        padding: 0.875rem 1.25rem;
        border-top: 1px solid #f1f5f9;
        background: #fafafa;
    }
    .total-row {
        display: flex;
        justify-content: space-between;
        font-size: 0.8rem;
        color: #64748b;
        margin-bottom: 0.3rem;
    }
    .total-row.grand {
        font-size: 1rem;
        font-weight: 700;
        color: #0f172a;
        margin-top: 0.5rem;
        padding-top: 0.5rem;
        border-top: 1.5px solid #e2e8f0;
        margin-bottom: 0;
    }

    /* ── Create order button ─────────────────────────── */
    .create-order-btn {
        margin: 0.875rem 1.25rem 1rem;
        padding: 0.75rem;
        border-radius: 12px;
        border: none;
        background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        color: #fff;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
        width: calc(100% - 2.5rem);
        transition: all 0.2s;
        box-shadow: 0 4px 14px rgba(231,76,60,0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    .create-order-btn:hover:not(:disabled) {
        box-shadow: 0 6px 20px rgba(231,76,60,0.45);
        transform: translateY(-1px);
    }
    .create-order-btn:disabled {
        background: #e2e8f0;
        color: #94a3b8;
        box-shadow: none;
        cursor: not-allowed;
    }

    /* ══════════════════════════════════════════════════
       MOBILE — FAB + Overlay
    ══════════════════════════════════════════════════ */
    .order-toggle-btn {
        display: none;
        position: fixed;
        bottom: 1.25rem;
        right: 1.25rem;
        z-index: 200;
        width: 56px;
        height: 56px;
        border-radius: 999px;
        background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        color: #fff;
        border: none;
        font-size: 1.2rem;
        cursor: pointer;
        box-shadow: 0 6px 20px rgba(231,76,60,0.45);
        align-items: center;
        justify-content: center;
        transition: transform 0.2s;
    }
    .order-toggle-btn:hover { transform: scale(1.08); }
    .order-toggle-badge {
        position: absolute;
        top: -4px; right: -4px;
        background: #0f172a;
        color: #fff;
        font-size: 0.6rem;
        font-weight: 700;
        border-radius: 999px;
        padding: 2px 5px;
        min-width: 18px;
        text-align: center;
    }

    .order-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.4);
        z-index: 149;
        backdrop-filter: blur(2px);
        touch-action: none;
        pointer-events: none;
    }
    .order-overlay.active {
        display: block;
        pointer-events: all;
    }

    /* ══════════════════════════════════════════════════
       RESPONSIVE — Mobile & Tablet
    ══════════════════════════════════════════════════ */
    @media (max-width: 768px) {
        .pos-wrapper {
            height: calc(100vh - 56px);
            position: relative;
        }

        /* Menu panel fills full width */
        .menu-panel {
            flex: 1;
            width: 100%;
            padding: 0.875rem;
        }

        /* Topbar: stack search below title+back on small screens */
        .menu-topbar {
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .menu-topbar h1 { font-size: 1.1rem; }
        .search-wrap {
            order: 3;
            max-width: 100%;
            width: 100%;
            flex-basis: 100%;
        }

        /* Order panel — single merged rule, slides in as drawer */
        .order-panel {
            position: fixed;
            top: 56px;
            right: 0;
            bottom: 0;
            width: min(320px, 92vw);
            height: calc(100vh - 56px);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            min-height: 0;
            z-index: 150;
            transform: translateX(100%);
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: -8px 0 32px rgba(0,0,0,0.2);
        }
        .order-panel.open {
            transform: translateX(0);
        }

        /* Show FAB */
        .order-toggle-btn {
            display: flex;
        }

        /* Menu grid smaller cards */
        .menu-grid {
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 0.5rem;
        }
    }

    @media (max-width: 480px) {
        .menu-grid { grid-template-columns: repeat(2, 1fr); }
        .back-btn span { display: none; }
    }

    /* ── Notification toast ──────────────────────────── */
    .tp-toast {
        position: fixed;
        top: 1.5rem; 
        /* Where do you want to see your toast? Up or down? */
        right: 1.5rem;
        z-index: 9999;
        padding: 0.75rem 1.25rem;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        animation: toastIn 0.3s ease;
        box-shadow: 0 8px 24px rgba(0,0,0,0.12);
    }
    .tp-toast.success { background: #22c55e; color: #fff; }
    .tp-toast.error   { background: #e74c3c; color: #fff; }
    @keyframes toastIn {
        from { opacity: 0; transform: translateY(-1rem); }
        /* From above or from below on how does it show up in its slide in animation? */
        to   { opacity: 1; transform: translateY(0); }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="pos-wrapper">

    <!-- ══════════════════════════════════════════════
         LEFT — Menu Panel
    ══════════════════════════════════════════════ -->
    <div class="menu-panel">

        <!-- Top bar -->
        <div class="menu-topbar">
            <h1><i class="fas fa-plus-circle me-2" style="color:#e74c3c;font-size:1.1rem;"></i>New Order</h1>
            <div class="search-wrap">
                <i class="fas fa-search"></i>
                <input type="text" id="menu-search" placeholder="Search menu...">
            </div>
            <a href="<?= base_url("restaurant/{$tenant_slug}/pos") ?>" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to POS
            </a>
        </div>

        <!-- Category pills -->
        <div style="display:flex; align-items:center; gap:0.5rem; min-width:0; width:100%;">
            <button id="cat-prev" style="flex-shrink:0; width:28px; height:28px; border-radius:999px; border:1.5px solid #e2e8f0; background:#fff; color:#64748b; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:0.7rem;">
                <i class="fas fa-chevron-left"></i>
            </button>
            <div class="category-scroll" id="cat-scroll">
                <button class="cat-pill active" data-category="all">
                    <i class="fas fa-th-large"></i> All
                    <span class="cat-count"><?= count($menu_items) ?></span>
                </button>
                <?php
                $catColors = [];
                $colorIdx = 0;
                foreach ($menu_categories as $category):
                    $catColors[$category->id] = $colorIdx % 8;
                    $colorIdx++;
                    $catCount = 0;
                    foreach ($menu_items as $mi) { if ($mi->category_id == $category->id) $catCount++; }
                ?>
                    <button class="cat-pill" data-category="<?= $category->id ?>">
                        <i class="fas fa-circle" style="font-size:0.5rem;"></i>
                        <?= esc($category->name) ?>
                        <span class="cat-count"><?= $catCount ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <button id="cat-next" style="flex-shrink:0; width:28px; height:28px; border-radius:999px; border:1.5px solid #e2e8f0; background:#fff; color:#64748b; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:0.7rem;">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <!-- Menu grid -->
        <div class="menu-grid-wrap">
            <div class="menu-grid" id="menu-grid">
                <?php if (!empty($menu_items)): ?>
                    <?php foreach ($menu_items as $item):
                        $catColor = $catColors[$item->category_id] ?? 0;
                        $catName = '';
                        foreach ($menu_categories as $cat) {
                            if ($cat->id == $item->category_id) { $catName = $cat->name; break; }
                        }
                        $emojis = ['🍔','🍗','🍟','🥤','🍜','🍕','🥗','🍰'];
                        $emoji = $emojis[$catColor];
                    ?>
                        <div class="menu-card"
                             id="card-<?= $item->id ?>"
                             data-category="<?= $item->category_id ?>"
                             data-item-id="<?= $item->id ?>"
                             data-cat-color="<?= $catColor ?>"
                             onclick="addToOrder(<?= $item->id ?>, '<?= esc($item->name, 'js') ?>', <?= $item->price ?>)"

                            <span class="card-qty-badge" id="badge-<?= $item->id ?>"></span>

                            <div class="menu-card-img">
                                <span style="position:relative;z-index:1;font-size:2.2rem;"><?= $emoji ?></span>
                            </div>

                            <div class="menu-card-body">
                                <div class="menu-card-name"><?= esc($item->name) ?></div>
                                <div class="menu-card-price">₱<?= number_format($item->price, 2) ?></div>
                            </div>

                            <button class="menu-card-add" title="Add to order">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-results">
                        <i class="fas fa-inbox"></i>
                        No menu items available
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div><!-- /menu-panel -->

    <!-- ══════════════════════════════════════════════
         RIGHT — Order Panel
    ══════════════════════════════════════════════ -->
    <div class="order-panel">

        <div class="order-panel-header">
            <h2><i class="fas fa-shopping-cart me-2" style="color:#e74c3c;"></i>Order</h2>
            <span class="order-count-badge" id="order-item-count">0 items</span>
        </div>

        <!-- Form fields -->
        <div class="order-form">
            <div>
                <label>Order Type</label>
                <select id="order-type">
                    <option value="dine_in" selected>🍽 Dine In</option>
                    <option value="takeout">🥡 Takeout</option>
                    <option value="delivery">🛵 Delivery</option>
                    <option value="drive_through">🚗 Drive Through</option>
                </select>
            </div>

            <div class="form-row" id="guests-field">
                <div>
                    <label>Guests</label>
                    <input type="number" id="guests-count" min="1" max="50" value="1">
                </div>
                <div id="table-field">
                    <label>Table</label>
                    <select id="table-select">
                        <option value="" disabled selected>Select</option>
                        <?php if (!empty($tables)): ?>
                            <?php foreach ($tables as $table):
                                switch ($table->status) {
                                    case 'available':  $emoji = '✅'; $disabled = ''; break;
                                    case 'occupied':   $emoji = '⛔'; $disabled = 'disabled'; break;
                                    case 'reserved':   $emoji = '📅'; $disabled = 'disabled'; break;
                                    case 'cleaning':   $emoji = '🧹'; $disabled = 'disabled'; break;
                                    default:           $emoji = '🚫'; $disabled = 'disabled'; break;
                                }
                            ?>
                                <option value="<?= $table->id ?>" <?= $disabled ?>>
                                    <?= $emoji ?> T<?= $table->table_number ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <div>
                <label>Customer Name <span style="font-size:0.75rem; color:#94a3b8; font-weight:400;">(Optional)</span></label>
                <input type="text" id="customer-name" placeholder="No name = Walk-in customer">
            </div>
        </div>

        <!-- Order items — scrollable area -->
        <div class="order-items-wrap" id="order-items-wrap">
            <div class="empty-cart" id="empty-cart">
                <i class="fas fa-shopping-basket"></i>
                <p>No items yet.<br>Tap a menu item to add.</p>
            </div>
            <div id="order-items-list"></div>
        </div>

        <!-- Totals -->
        <div class="order-totals">
            <div class="total-row"><span>Subtotal</span><span id="subtotal">₱0.00</span></div>
            <div class="total-row"><span>Service (10%)</span><span id="service-charge">₱0.00</span></div>
            <div class="total-row"><span>VAT (12%)</span><span id="vat">₱0.00</span></div>
            <div class="total-row grand"><span>Total</span><span id="total">₱0.00</span></div>
        </div>

        <!-- CTA -->
        <button class="create-order-btn" id="create-order-btn" onclick="createOrder()" disabled>
            <i class="fas fa-check-circle"></i> Place Order
        </button>

    </div><!-- /order-panel -->

    <!-- Mobile overlay -->
    <div class="order-overlay" id="order-overlay" onclick="closeOrderPanel()"></div>

</div><!-- /pos-wrapper -->

<!-- Mobile FAB toggle -->
<button class="order-toggle-btn" id="order-toggle-btn" onclick="toggleOrderPanel()">
    <i class="fas fa-shopping-cart"></i>
    <span class="order-toggle-badge" id="order-toggle-badge">0</span>
</button>

<script>
const OrderConfig = {
    urls: {
        createOrder: '<?= base_url("restaurant/{$tenant_slug}/create-order") ?>',
        pos:         '<?= base_url("restaurant/{$tenant_slug}/pos") ?>',
    },
    csrf: {
        token: '<?= csrf_token() ?>',
        hash:  '<?= csrf_hash() ?>'
    },
    tenantConfig: {
        vat_rate:            <?= $tenant->vat_rate ?? 0.12 ?>,
        service_charge_rate: <?= $tenant->service_charge_rate ?? 0.10 ?>
    }
};
</script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="<?= base_url('assets/js/new_order.js') ?>"></script>
<?= $this->endSection() ?>