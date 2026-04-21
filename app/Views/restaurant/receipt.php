<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?= $order->order_number ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.5;
            background: white;
            padding: 20px;
        }

        .receipt {
            max-width: 300px;
            margin: 0 auto;
            border: 1px solid #ccc;
            padding: 15px;
        }

        /* ── HEADER ── */
        .header {
            text-align: center;
            padding-bottom: 6px;
        }
        .restaurant-logo {
            max-width: 80px;
            margin-bottom: 4px;
        }
        .restaurant-name {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .header-meta {
            font-size: 11px;
            line-height: 1.7;
        }
        .receipt-header-msg {
            font-size: 11px;
            margin-top: 5px;
        }

        /* ── SEPARATORS ── */
        /* Asterisk row — once, right after the header */
        .sep-stars {
            font-size: 11px;
            margin: 6px 0;
            white-space: nowrap;
            overflow: hidden;
            width: 100%;
        }
        /* Dashed line — between sections */
        .sep-dash {
            border: none;
            border-top: 1px dashed #555;
            margin: 6px 0;
        }
        /* Solid line — only above grand total */
        .sep-solid {
            border: none;
            border-top: 1px solid #333;
            margin: 4px 0;
        }

        /* ── ROWS (label + value) ── */
        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }
        .row .label { flex-shrink: 0; }
        .row .value { text-align: right; }

         /* Label span wraps, amount span never does */
        .row > span:first-child { word-break: break-word; }
        .row > span:last-child  { white-space: nowrap; flex-shrink: 0; text-align: right; }

        /* ── SECTION TITLE ── */
        .section-title {
            font-weight: bold;
            margin: 4px 0 4px;
        }

        /* ── ITEMS ── */
        .item { margin-bottom: 6px; }
        .item-name { font-weight: bold; }
        .item-details {
            display: flex;
            justify-content: space-between;
            padding-left: 10px;
            font-size: 11px;
        }

        /* ── TOTALS ── */
        .grand-total {
            display: flex;
            justify-content: flex-end;
            font-weight: bold;
            font-size: 13px;
            padding: 2px 0;
        }

        /* ── FOOTER ── */
        .footer {
            text-align: center;
            font-size: 11px;
            padding: 8px 0 4px;
            line-height: 1.8;
        }

        /* Print buttons — hidden on print */
        .print-btns {
            text-align: center;
            margin-top: 12px;
        }
        .print-btns button {
            padding: 4px 12px;
            font-size: 11px;
            font-family: 'Courier New', monospace;
            cursor: pointer;
        }
        .print-btns button + button { margin-left: 6px; }

        @media print {
            body { padding: 5px; }
            .print-btns { display: none; }
            .receipt { border: none; padding: 0; }
        }
    </style>
</head>
<body>
<div class="receipt">

    <!-- ══════════════════════════════
         HEADER
         ══════════════════════════════ -->
    <div class="header">
        <?php if (!empty($tenant->logo_url)): ?>
            <img src="<?= esc($tenant->logo_url) ?>" class="restaurant-logo" alt="logo">
        <?php endif; ?>

        <div class="restaurant-name"><?= esc($tenant->restaurant_name) ?></div>

        <div class="header-meta">
            <?php if (!empty($tenant->business_address)): ?>
                <?= esc($tenant->business_address) ?><br>
            <?php endif; ?>
            <?php if (!empty($tenant->owner_phone)): ?>
                <?= esc($tenant->owner_phone) ?><br>
            <?php endif; ?>
            <?php if (!empty($tenant->owner_email)): ?>
                <?= esc($tenant->owner_email) ?>
            <?php endif; ?>
        </div>

        <?php if (!empty($tenant->receipt_header)): ?>
            <div class="receipt-header-msg"><?= esc($tenant->receipt_header) ?></div>
        <?php endif; ?>
    </div>

    <!-- Asterisk separator — once after the header, like a real thermal receipt -->
    <div class="sep-stars"><?= str_repeat('*', 60) ?></div>

    <!-- ══════════════════════════════
         ORDER INFO
         ══════════════════════════════ -->
    <div style="padding: 2px 0 4px;">
        <div><?= date('n/j/Y, g:i:s A', strtotime($order->ordered_at)) ?></div>

        <div class="row" style="margin-top: 2px;">
            <span class="label">Invoice number:</span>
            <span class="value"><?= esc($order->id) ?></span>
        </div>
        <div class="row">
            <span class="label">Order #</span>
            <span class="value"><?= esc($order->order_number) ?></span>
        </div>
        <div class="row">
            <span class="label">Table #</span>
            <span class="value"><?= esc($order->table_number ?? 'N/A') ?></span>
        </div>
        <?php
        $cashierName = trim($order->cashier_name ?? '');
        if (!empty($cashierName)): ?>
        <div class="row">
            <span class="label">Order taker:</span>
            <span class="value"><?= esc($cashierName) ?></span>
        </div>
        <?php endif; ?>
    </div>

    <hr class="sep-dash">

    <!-- ══════════════════════════════
         ITEMS  (label: "Details", like Image 1)
         ══════════════════════════════ -->
    <div class="section-title">Details</div>

    <?php if (isset($order->items) && is_array($order->items) && count($order->items) > 0): ?>
        <?php foreach ($order->items as $item): ?>
        <div class="item">
            <div class="item-name"><?= esc($item->item_name) ?></div>
            <div class="item-details">
                <span><?= $item->quantity ?> x ₱<?= number_format($item->unit_price, 2) ?></span>
                <span>₱<?= number_format($item->total_price, 2) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="item">No items found</div>
    <?php endif; ?>

    <hr class="sep-dash">

    <!-- ══════════════════════════════
         TOTALS
         ══════════════════════════════ -->
    <div style="padding: 2px 0;">
        <div class="row">
            <span>Subtotal</span>
            <span>₱<?= number_format($order->subtotal, 2) ?></span>
        </div>

        <?php if (!empty($order->discount_amount) && $order->discount_amount > 0): ?>
        <?php
            // Keys must match exactly what payment.js sends as discount_type
            $discountLabels = [
                'senior'        => 'Senior Citizen (20%)',
                'pwd'           => 'PWD (20%)',
                'general_promo' => 'General Promo (10%)',
                'time_promo'    => 'Time-Based Promo (15%)',
                'event_loyalty' => 'Event & Loyalty Promo (12%)',
                'partnership'   => 'Partnership & Digital Promo (8%)',
                'voucher'       => 'Voucher',
            ];
            $discountType = strtolower(trim($order->discount_type ?? ''));
            $discountLabel = $discountLabels[$discountType] ?? ucfirst(str_replace('_', ' ', $discountType));
            // For voucher, also show the code if available
            if ($discountType === 'voucher' && !empty($order->voucher_code)) {
                $discountLabel = 'Voucher (' . esc($order->voucher_code) . ')';
            }
            $discountDisplay = ($discountType !== 'none' && !empty($discountLabel))
                ? "Discount ({$discountLabel})"
                : "Discount";
        ?>
        <div class="row">
            <span><?= esc($discountDisplay) ?></span>
            <span>-₱<?= number_format($order->discount_amount, 2) ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($order->service_charge) && $order->service_charge > 0): ?>
        <div class="row">
            <span>Service Charge</span>
            <span>₱<?= number_format($order->service_charge, 2) ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($order->vat_amount) && $order->vat_amount > 0): ?>
        <div class="row">
            <span>Tax</span>
            <span>₱<?= number_format($order->vat_amount, 2) ?></span>
        </div>
        <?php endif; ?>
    </div>
    <hr class="sep-dash">
    <div class="grand-total">₱<?= number_format($order->total_amount, 2) ?></div>

    <hr class="sep-dash">

    <!-- ══════════════════════════════
         PAYMENT INFO
         ══════════════════════════════ -->
    <?php
        $method = strtolower($order->payment_method ?? '');
        // Human-readable labels for each method
        $methodLabels = [
            'cash'  => 'Cash',
            'card'  => 'Card',
            'gcash' => 'GCash',
            'maya'  => 'Maya',
        ];
        $methodLabel = $methodLabels[$method] ?? ucfirst($method);
    ?>
    <div style="padding: 2px 0;">

        <div class="row">
            <span>Payment method</span>
            <span><?= esc($methodLabel) ?></span>
        </div>

        <?php if ($method === 'cash'): ?>
            <div class="row">
                <span>Amount received</span>
                <span>₱<?= number_format($order->amount_received ?? 0, 2) ?></span>
            </div>
            <div class="row">
                <span><strong>Change</strong></span>
                <span>₱<?= number_format($order->change_amount ?? 0, 2) ?></span>
            </div>

        <?php elseif ($method === 'card'): ?>
            <?php if (!empty($order->card_auth_code)): ?>
            <div class="row">
                <span>Auth code</span>
                <span><?= esc($order->card_auth_code) ?></span>
            </div>
            <?php endif; ?>
            <div class="row">
                <span>Status</span>
                <span>APPROVED</span>
            </div>

        <?php elseif ($method === 'gcash' || $method === 'maya'): ?>
            <div class="row">
                <span>Status</span>
                <span>PAID</span>
            </div>
            <?php if (!empty($order->xendit_ref)): ?>
            <div class="row" style="font-size: 10px;">
                <span>Ref #</span>
                <span><?= esc(substr($order->xendit_ref, -10)) ?></span>
            </div>
            <?php endif; ?>

        <?php endif; /* ← end of payment method if/elseif chain */ ?>

        <!-- Voucher — shows for any payment method if used -->
        <?php if (!empty($order->voucher_code)): ?>
        <div class="row" style="margin-top: 4px;">
            <span>Voucher</span>
            <span><?= esc($order->voucher_code) ?></span>
        </div>
        <?php endif; ?>

    </div>

    <hr class="sep-dash">

    <!-- ══════════════════════════════
         FOOTER
         Custom message from settings, else default text.
         ══════════════════════════════ -->
    <div class="footer">
        <?php if (!empty($tenant->receipt_footer)): ?>
            <?= esc($tenant->receipt_footer) ?>
        <?php else: ?>
            <div>Thank you for your order!</div>
            <div>Please come again</div>
        <?php endif; ?>
    </div>

</div><!-- /.receipt -->

<div class="print-btns">
    <button onclick="window.print()">Print</button>
    <button onclick="window.close()">Close</button>
</div>

<script src="<?= base_url('assets/js/receipt.js') ?>"></script>
</body>
</html>