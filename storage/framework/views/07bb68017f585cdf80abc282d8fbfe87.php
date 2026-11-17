<?php
    $shop = restaurant();

    $items = $purchase->items ?? collect();
    $subtotal = (float) ($purchase->subtotal ?? 0);
    $discount = (float) ($purchase->discount ?? 0);
    $vat = (float) ($purchase->vat ?? 0);
    $shipping = (float) ($purchase->shipping_cost ?? 0);
    $other = (float) ($purchase->other_cost ?? 0);
    $total = (float) ($purchase->effective_total ?? $purchase->total ?? 0);
    $totalQty = $items->sum(fn ($item) => (float) ($item->qty ?? 0));
    $autoPrint = request()->boolean('autoprint');

    $logoUrl = !empty($shop->logo_path)
        ? \App\CentralLogics\Helpers::get_full_url('store', $shop->logo_path, 'public')
        : null;

    $status = strtolower((string) ($purchase->status ?? 'draft'));
    $statusLabel = ucfirst(str_replace('_', ' ', $status));
    $discountLabel = ($purchase->discount_type ?? 'fixed') === 'percent' && (float) ($purchase->discount_percent ?? 0) > 0
        ? 'Discount (' . number_format((float) $purchase->discount_percent, 2) . '%)'
        : 'Discount';
    $vatLabel = ($purchase->vat_type ?? 'fixed') === 'percent' && (float) ($purchase->vat_percent ?? 0) > 0
        ? 'VAT (' . number_format((float) $purchase->vat_percent, 2) . '%)'
        : 'VAT';
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Invoice - <?php echo e($purchase->po_number ?? 'Purchase'); ?></title>

    <style>
        :root {
            --ink: #17212b;
            --muted: #64748b;
            --line: #dbe3ea;
            --soft: #f4f7f9;
            --soft-2: #f8fafc;
            --brand: #0f766e;
            --brand-dark: #115e59;
            --brand-soft: #e8f4f2;
            --paper: #ffffff;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: #eef2f5;
            color: var(--ink);
            font-family: Arial, "Segoe UI", sans-serif;
            font-size: 12px;
            line-height: 1.45;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            background: rgba(248, 250, 252, .96);
            border-bottom: 1px solid var(--line);
        }

        .toolbar button {
            height: 38px;
            padding: 0 17px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #fff;
            color: var(--ink);
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .toolbar .primary {
            color: #fff;
            background: var(--brand-dark);
            border-color: var(--brand-dark);
        }

        .page {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            padding: 13mm 13mm 11mm;
            background: var(--paper);
            box-shadow: 0 8px 30px rgba(15, 23, 42, .10);
        }

        .header {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 255px;
            gap: 22px;
            align-items: center;
            padding: 0 0 17px;
            border-bottom: 3px solid var(--brand);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .brand-logo {
            width: 66px;
            height: 66px;
            flex: 0 0 66px;
            object-fit: contain;
            padding: 5px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #fff;
        }

        .brand-mark {
            width: 66px;
            height: 66px;
            flex: 0 0 66px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            color: #fff;
            background: var(--brand);
            font-size: 25px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .company-name {
            margin: 0;
            color: var(--ink);
            font-size: 23px;
            line-height: 1.15;
            font-weight: 800;
            letter-spacing: .15px;
            text-transform: uppercase;
            overflow-wrap: anywhere;
        }

        .company-tagline {
            margin-top: 4px;
            color: var(--brand-dark);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .company-contact {
            margin-top: 7px;
            color: var(--muted);
            font-size: 10.5px;
            line-height: 1.55;
            overflow-wrap: anywhere;
        }

        .company-contact span { display: inline-block; margin-right: 12px; }

        .invoice-card {
            padding: 12px 14px;
            border: 1px solid #cfe2df;
            border-top: 4px solid var(--brand);
            border-radius: 7px;
            background: var(--brand-soft);
        }

        .invoice-label {
            margin-bottom: 7px;
            color: var(--brand-dark);
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }

        .invoice-number {
            margin-bottom: 9px;
            color: var(--ink);
            font-family: Consolas, "Courier New", monospace;
            font-size: 14px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 3px 0;
            border-top: 1px solid rgba(15, 118, 110, .12);
            font-size: 10.5px;
        }

        .meta-row span:first-child { color: var(--muted); }
        .meta-row strong { text-align: right; font-weight: 700; }

        .status {
            display: inline-block;
            padding: 3px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 20px;
            background: #fff;
            color: #334155;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        .status.received { color: #166534; border-color: #bbf7d0; background: #f0fdf4; }
        .status.ordered { color: #1d4ed8; border-color: #bfdbfe; background: #eff6ff; }
        .status.cancelled { color: #b91c1c; border-color: #fecaca; background: #fef2f2; }
        .status.draft, .status.pending { color: #92400e; border-color: #fde68a; background: #fffbeb; }

        .document-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 12px;
            margin: 18px 0 11px;
        }

        .document-heading h2 {
            margin: 0;
            color: var(--ink);
            font-size: 16px;
            font-weight: 800;
            letter-spacing: .8px;
            text-transform: uppercase;
        }

        .document-heading p {
            margin: 3px 0 0;
            color: var(--muted);
            font-size: 10px;
        }

        .copy-label {
            color: var(--muted);
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 15px;
        }

        .info-card {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: #fff;
            break-inside: avoid;
        }

        .info-card-title {
            padding: 8px 11px;
            border-bottom: 1px solid var(--line);
            background: var(--soft-2);
            color: #334155;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .9px;
            text-transform: uppercase;
        }

        .info-card-body { padding: 10px 11px; }

        .party-name {
            margin-bottom: 5px;
            color: var(--ink);
            font-size: 13px;
            font-weight: 800;
        }

        .party-line {
            margin-top: 3px;
            color: #475569;
            font-size: 10.5px;
            overflow-wrap: anywhere;
        }

        .detail-list {
            display: grid;
            grid-template-columns: 105px minmax(0, 1fr);
            gap: 5px 8px;
            font-size: 10.5px;
        }

        .detail-list .label { color: var(--muted); }
        .detail-list .value { color: var(--ink); font-weight: 700; overflow-wrap: anywhere; }

        .items-wrap {
            margin-top: 14px;
            border: 1px solid var(--line);
            border-radius: 6px;
            overflow: hidden;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .items thead { display: table-header-group; }

        .items th {
            padding: 9px 7px;
            border-right: 1px solid rgba(255,255,255,.16);
            background: #1f3b45;
            color: #fff;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .55px;
            text-align: left;
            text-transform: uppercase;
        }

        .items th:last-child { border-right: 0; }

        .items td {
            padding: 9px 7px;
            border-top: 1px solid var(--line);
            color: #334155;
            font-size: 10.5px;
            vertical-align: top;
            overflow-wrap: anywhere;
        }

        .items tbody tr:nth-child(even) { background: #f8fafc; }
        .items tbody tr { break-inside: avoid; page-break-inside: avoid; }

        .product-title {
            color: var(--ink);
            font-size: 10.8px;
            font-weight: 800;
        }

        .variant-line {
            display: inline-block;
            margin-top: 3px;
            padding: 2px 6px;
            border-radius: 3px;
            background: var(--brand-soft);
            color: var(--brand-dark);
            font-size: 9px;
            font-weight: 700;
        }

        .product-meta {
            margin-top: 4px;
            color: var(--muted);
            font-size: 9px;
            line-height: 1.45;
        }

        .center { text-align: center !important; }
        .right { text-align: right !important; }
        .nowrap { white-space: nowrap; }

        .bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 285px;
            gap: 14px;
            align-items: start;
            margin-top: 15px;
        }

        .notes-card {
            min-height: 105px;
            border: 1px solid var(--line);
            border-radius: 6px;
            overflow: hidden;
            break-inside: avoid;
        }

        .notes-body {
            min-height: 75px;
            padding: 10px 11px;
            color: #475569;
            font-size: 10.5px;
            white-space: pre-line;
            overflow-wrap: anywhere;
        }

        .totals-card {
            border: 1px solid var(--line);
            border-radius: 6px;
            overflow: hidden;
            break-inside: avoid;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 7px 10px;
            border-bottom: 1px solid var(--line);
            color: #475569;
            font-size: 10.5px;
        }

        .total-row strong { color: var(--ink); font-weight: 700; text-align: right; }
        .total-row.discount strong { color: #b91c1c; }

        .grand-total {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 10px;
            background: var(--brand);
            color: #fff;
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .grand-total strong {
            font-size: 15px;
            font-weight: 900;
            white-space: nowrap;
        }

        .signature-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-top: 48px;
            break-inside: avoid;
        }

        .signature {
            padding-top: 7px;
            border-top: 1px solid #94a3b8;
            color: #475569;
            font-size: 9.5px;
            font-weight: 700;
            text-align: center;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 18px;
            padding-top: 9px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 9px;
        }

        .footer strong { color: #334155; }

        @page { size: A4; margin: 10mm; }

        @media print {
            html, body { background: #fff; }
            .toolbar { display: none !important; }
            .page {
                width: auto;
                min-height: 0;
                margin: 0;
                padding: 0;
                box-shadow: none;
            }
            .header, .details-grid, .bottom-grid, .signature-grid { break-inside: avoid; }
            .items-wrap { overflow: visible; }
            .items th { background: #1f3b45 !important; color: #fff !important; }
            .grand-total { background: var(--brand) !important; color: #fff !important; }
        }

        @media screen and (max-width: 850px) {
            .page { width: 100%; min-height: 0; margin: 0; padding: 18px; }
            .header { grid-template-columns: 1fr; }
            .invoice-card { max-width: none; }
            .details-grid, .bottom-grid { grid-template-columns: 1fr; }
            .items-wrap { overflow-x: auto; }
            table.items { min-width: 650px; }
            .signature-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>

<body>
    <?php if (! ($autoPrint)): ?>
        <div class="toolbar">
            <button type="button" class="primary" onclick="window.print()">Print / Save as PDF</button>
            <button type="button" onclick="window.close()">Close</button>
        </div>
    <?php endif; ?>

    <main class="page">
        <header class="header">
            <div class="brand">
                <?php if($logoUrl): ?>
                    <img class="brand-logo" src="<?php echo e($logoUrl); ?>" alt="<?php echo e($shop->name ?? 'Company'); ?> logo">
                <?php else: ?>
                    <div class="brand-mark"><?php echo e(\Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($shop->name ?? 'S', 0, 1))); ?></div>
                <?php endif; ?>

                <div>
                    <h1 class="company-name"><?php echo e($shop->name ?? config('app.name')); ?></h1>
                    <div class="company-tagline">Business Purchase Management</div>
                    <div class="company-contact">
                        <?php if(!empty($shop->address)): ?>
                            <span><?php echo e($shop->address); ?></span>
                        <?php endif; ?>
                        <?php if(!empty($shop->mobile ?? $shop->phone)): ?>
                            <span>Phone: <?php echo e($shop->mobile ?? $shop->phone); ?></span>
                        <?php endif; ?>
                        <?php if(!empty($shop->email)): ?>
                            <span>Email: <?php echo e($shop->email); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <section class="invoice-card">
                <div class="invoice-label">Purchase Invoice</div>
                <div class="invoice-number"><?php echo e($purchase->po_number ?? '—'); ?></div>
                <div class="meta-row">
                    <span>Purchase Date</span>
                    <strong><?php echo e(optional($purchase->purchase_date)->format('d M Y') ?? '—'); ?></strong>
                </div>
                <div class="meta-row">
                    <span>Status</span>
                    <strong><span class="status <?php echo e($status); ?>"><?php echo e($statusLabel); ?></span></strong>
                </div>
                <?php if($purchase->received_at): ?>
                    <div class="meta-row">
                        <span>Received On</span>
                        <strong><?php echo e(\Illuminate\Support\Carbon::parse($purchase->received_at)->format('d M Y')); ?></strong>
                    </div>
                <?php endif; ?>
            </section>
        </header>

        <div class="document-heading">
            <div>
                <h2>Purchase Details</h2>
                <p>Official record of goods and costs purchased from the supplier.</p>
            </div>
            <div class="copy-label">Purchase Document</div>
        </div>

        <section class="details-grid">
            <div class="info-card">
                <div class="info-card-title">Supplier Information</div>
                <div class="info-card-body">
                    <div class="party-name"><?php echo e($purchase->supplier?->name ?? 'Supplier not specified'); ?></div>
                    <?php if($purchase->supplier?->code): ?>
                        <div class="party-line">Supplier Code: <?php echo e($purchase->supplier->code); ?></div>
                    <?php endif; ?>
                    <?php if($purchase->supplier?->phone): ?>
                        <div class="party-line">Phone: <?php echo e($purchase->supplier->phone); ?></div>
                    <?php endif; ?>
                    <?php if($purchase->supplier?->email): ?>
                        <div class="party-line">Email: <?php echo e($purchase->supplier->email); ?></div>
                    <?php endif; ?>
                    <?php if($purchase->supplier?->address): ?>
                        <div class="party-line">Address: <?php echo e($purchase->supplier->address); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="info-card">
                <div class="info-card-title">Purchase Information</div>
                <div class="info-card-body">
                    <div class="detail-list">
                        <div class="label">PO Number</div>
                        <div class="value"><?php echo e($purchase->po_number ?? '—'); ?></div>

                        <div class="label">Warehouse</div>
                        <div class="value"><?php echo e($purchase->warehouse?->name ?? '—'); ?></div>

                        <div class="label">Reference</div>
                        <div class="value"><?php echo e($purchase->reference_no ?: '—'); ?></div>

                        <div class="label">Created At</div>
                        <div class="value"><?php echo e(optional($purchase->created_at)->format('d M Y, h:i A') ?? '—'); ?></div>

                        <div class="label">Prepared By</div>
                        <div class="value"><?php echo e($purchase->user?->name ?? '—'); ?></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="items-wrap">
            <table class="items">
                <colgroup>
                    <col style="width: 34px">
                    <col>
                    <col style="width: 58px">
                    <col style="width: 76px">
                    <col style="width: 88px">
                    <col style="width: 98px">
                </colgroup>
                <thead>
                    <tr>
                        <th class="center">SL</th>
                        <th>Product / Variation</th>
                        <th class="center">Unit</th>
                        <th class="right">Qty</th>
                        <th class="right">Unit Cost</th>
                        <th class="right">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $product = $it->product;
                            $variant = $it->variant;
                            $sku = $variant?->sku ?: $product?->sku;
                            $barcode = $variant?->barcode ?: $product?->barcode;
                            $unitName = $it->unit?->short_name ?: ($it->unit?->unit ?: ($it->unit?->name ?? '—'));
                        ?>
                        <tr>
                            <td class="center"><?php echo e($i + 1); ?></td>
                            <td>
                                <div class="product-title"><?php echo e($product?->name ?? '—'); ?></div>
                                <?php if($variant?->name): ?>
                                    <div class="variant-line"><?php echo e($variant->name); ?></div>
                                <?php endif; ?>
                                <div class="product-meta">
                                    <?php if($sku): ?> SKU: <?php echo e($sku); ?> <?php endif; ?>
                                    <?php if($barcode): ?> <?php echo e($sku ? ' • ' : ''); ?>Barcode: <?php echo e($barcode); ?> <?php endif; ?>
                                    <?php if($product?->product_code): ?> • Code: <?php echo e($product->product_code); ?> <?php endif; ?>
                                </div>
                            </td>
                            <td class="center"><?php echo e($unitName); ?></td>
                            <td class="right nowrap"><?php echo e(number_format((float) ($it->qty ?? 0), 3)); ?></td>
                            <td class="right nowrap"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format((float) ($it->unit_cost ?? 0), 2)); ?></td>
                            <td class="right nowrap"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format((float) ($it->line_total ?? 0), 2)); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" class="center">No purchase items found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="bottom-grid">
            <div class="notes-card">
                <div class="info-card-title">Remarks / Notes</div>
                <div class="notes-body"><?php echo e($purchase->notes ?: 'No additional remarks.'); ?></div>
            </div>

            <div class="totals-card">
                <div class="total-row">
                    <span>Subtotal</span>
                    <strong><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($subtotal, 2)); ?></strong>
                </div>

                <?php if($discount > 0): ?>
                    <div class="total-row discount">
                        <span><?php echo e($discountLabel); ?></span>
                        <strong>- <?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($discount, 2)); ?></strong>
                    </div>
                <?php endif; ?>

                <?php if($vat > 0): ?>
                    <div class="total-row">
                        <span><?php echo e($vatLabel); ?></span>
                        <strong><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($vat, 2)); ?></strong>
                    </div>
                <?php endif; ?>

                <?php if($shipping > 0): ?>
                    <div class="total-row">
                        <span>Shipping / Transport</span>
                        <strong><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($shipping, 2)); ?></strong>
                    </div>
                <?php endif; ?>

                <?php if($other > 0): ?>
                    <div class="total-row">
                        <span>Other Cost</span>
                        <strong><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($other, 2)); ?></strong>
                    </div>
                <?php endif; ?>

                <div class="grand-total">
                    <span>Grand Total</span>
                    <strong><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($total, 2)); ?></strong>
                </div>
            </div>
        </section>

        <section class="signature-grid">
            <div class="signature">Prepared By</div>
            <div class="signature">Checked By</div>
            <div class="signature">Received By</div>
            <div class="signature">Authorized By</div>
        </section>

        <footer class="footer">
            <span>This is a computer-generated purchase document.</span>
            <span><strong><?php echo e($shop->name ?? config('app.name')); ?></strong> · Printed <?php echo e(now()->format('d M Y, h:i A')); ?></span>
        </footer>
    </main>

    <script>
        const autoPrint = <?php echo json_encode($autoPrint, 15, 512) ?>;

        window.addEventListener('load', function () {
            if (!autoPrint) return;
            setTimeout(function () {
                window.focus();
                window.print();
            }, 300);
        });

        window.addEventListener('afterprint', function () {
            if (autoPrint && window.opener) window.close();
        });
    </script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/purchases/print.blade.php ENDPATH**/ ?>