<?php
    $shop = restaurant();
    $items = $grn->items ?? collect();
    $totalQty = (float) $items->sum(fn ($item) => (float) $item->qty);
    $totalValue = (float) $items->sum(fn ($item) => (float) $item->qty * (float) $item->unit_cost);
    $autoPrint = request()->boolean('autoprint');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Goods Received Note - <?php echo e($grn->grn_no); ?></title>
    <style>
        :root {
            --ink: #172033;
            --muted: #64748b;
            --line: #dbe3ec;
            --soft: #f3f7fa;
            --teal: #107980;
            --teal-dark: #0d6268;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #eef2f6; color: var(--ink); font-family: Inter, "Segoe UI", Arial, sans-serif; font-size: 11px; line-height: 1.4; }
        .toolbar { position: sticky; top: 0; z-index: 10; display: flex; justify-content: center; gap: 9px; padding: 10px; background: #fff; border-bottom: 1px solid var(--line); }
        .btn { display: inline-flex; align-items: center; justify-content: center; height: 36px; padding: 0 15px; border: 1px solid var(--line); border-radius: 6px; background: #fff; color: var(--ink); font-size: 12px; font-weight: 800; cursor: pointer; text-decoration: none; }
        .btn.primary { color: #fff; background: var(--teal-dark); border-color: var(--teal-dark); }
        .page { width: 297mm; min-height: 210mm; margin: 16px auto; padding: 12mm 13mm; background: #fff; box-shadow: 0 4px 22px rgba(15, 23, 42, .08); }
        .brand { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .logo { width: 58px; height: 58px; object-fit: contain; border: 1px solid var(--line); border-radius: 8px; padding: 4px; }
        .company-name { margin: 0; font-size: 21px; line-height: 1.15; font-weight: 900; letter-spacing: .02em; text-transform: uppercase; color: #102033; }
        .company-info { margin-top: 3px; color: var(--muted); font-size: 10.5px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; padding-bottom: 14px; border-bottom: 2px solid var(--teal); }
        .doc-card { min-width: 245px; padding: 10px 12px; border: 1px solid var(--line); border-top: 3px solid var(--teal); border-radius: 7px; }
        .doc-title { margin-bottom: 7px; font-size: 15px; font-weight: 900; letter-spacing: .08em; text-align: right; color: var(--teal-dark); }
        .meta { display: flex; justify-content: space-between; gap: 12px; padding: 2px 0; font-size: 10.5px; }
        .meta span:first-child { color: var(--muted); font-weight: 700; }
        .meta span:last-child { text-align: right; font-weight: 800; }
        .title-row { display: flex; align-items: center; justify-content: space-between; gap: 15px; margin: 16px 0 12px; }
        .title-row h1 { margin: 0; font-size: 22px; line-height: 1.2; font-weight: 900; letter-spacing: .07em; color: #102033; }
        .status { display: inline-block; padding: 4px 10px; border-radius: 99px; background: #dcfce7; color: #166534; font-size: 9px; font-weight: 900; letter-spacing: .06em; text-transform: uppercase; }
        .details { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 13px; }
        .panel { border: 1px solid var(--line); border-radius: 6px; overflow: hidden; }
        .panel-head { padding: 7px 9px; background: var(--soft); border-bottom: 1px solid var(--line); color: #334155; font-size: 9px; font-weight: 900; letter-spacing: .08em; text-transform: uppercase; }
        .panel-body { min-height: 64px; padding: 8px 9px; }
        .strong { font-size: 12px; font-weight: 900; color: #172033; margin-bottom: 3px; }
        .muted { color: var(--muted); font-size: 10px; margin-top: 2px; }
        .detail-line { display: flex; gap: 6px; margin: 2px 0; font-size: 10px; }
        .detail-line b { min-width: 76px; color: #475569; }
        table.items { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 8px; }
        .items th { padding: 7px 6px; border: 1px solid #cbd5e1; background: #edf3f6; color: #243447; font-size: 9px; font-weight: 900; letter-spacing: .035em; text-transform: uppercase; text-align: left; }
        .items td { padding: 7px 6px; border: 1px solid #dbe3ec; vertical-align: top; font-size: 9.5px; overflow-wrap: anywhere; }
        .items tbody tr:nth-child(even) { background: #fafcfd; }
        .product { font-size: 10px; font-weight: 900; color: #172033; }
        .variant { margin-top: 2px; color: var(--teal-dark); font-weight: 800; font-size: 9px; }
        .code { margin-top: 2px; color: var(--muted); font-size: 8.5px; }
        .right { text-align: right !important; white-space: nowrap; }
        .center { text-align: center !important; }
        .summary { display: flex; justify-content: flex-end; margin-top: 12px; }
        .summary-card { width: 290px; border: 1px solid var(--line); border-radius: 6px; overflow: hidden; }
        .sum-row { display: flex; justify-content: space-between; gap: 14px; padding: 8px 10px; border-bottom: 1px solid var(--line); font-size: 10px; }
        .sum-row:last-child { border-bottom: 0; }
        .sum-row span:first-child { color: #475569; font-weight: 800; }
        .sum-row span:last-child { font-weight: 900; font-variant-numeric: tabular-nums; }
        .sum-row.total { background: #eff8f8; color: var(--teal-dark); font-size: 12px; }
        .notes { margin-top: 12px; border: 1px solid var(--line); border-radius: 6px; }
        .notes-head { padding: 6px 9px; background: var(--soft); border-bottom: 1px solid var(--line); font-size: 9px; font-weight: 900; letter-spacing: .07em; text-transform: uppercase; }
        .notes-body { min-height: 36px; padding: 8px 9px; white-space: pre-wrap; color: #334155; font-size: 10px; }
        .signatures { display: grid; grid-template-columns: repeat(4, 1fr); gap: 22px; margin-top: 34px; }
        .signature { padding-top: 7px; border-top: 1px solid #64748b; text-align: center; font-size: 9.5px; font-weight: 800; color: #334155; }
        .footer { display: flex; justify-content: space-between; gap: 12px; margin-top: 15px; padding-top: 8px; border-top: 1px solid var(--line); color: var(--muted); font-size: 9px; }
        @page { size: A4 landscape; margin: 0; }
        @media print {
            html, body { background: #fff; }
            .toolbar { display: none !important; }
            .page { width: 297mm; min-height: 210mm; margin: 0; padding: 10mm 12mm; box-shadow: none; }
            .items thead { display: table-header-group; }
            .items tr, .panel, .summary-card, .notes, .signatures { break-inside: avoid; }
        }
        @media screen and (max-width: 900px) {
            .page { width: 100%; min-height: 0; margin: 0; padding: 18px; overflow-x: auto; }
            .header { min-width: 760px; }
            .details, .title-row, .items, .summary, .notes, .signatures, .footer { min-width: 760px; }
        }
    </style>
</head>
<body>
    <?php if (! ($autoPrint)): ?>
        <div class="toolbar">
            <button type="button" class="btn primary" onclick="window.print()">Print / Save as PDF</button>
            <button type="button" class="btn" onclick="window.close()">Close</button>
        </div>
    <?php endif; ?>

    <main class="page">
        <header class="header">
            <div class="brand">
                <?php if(!empty($shop->logo_path)): ?>
                    <img class="logo" src="<?php echo e(asset($shop->logo_path)); ?>" alt="Company logo">
                <?php endif; ?>
                <div>
                    <h2 class="company-name"><?php echo e($shop->name ?? config('app.name')); ?></h2>
                    <?php if(!empty($shop->address)): ?>
                        <div class="company-info"><?php echo e($shop->address); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($shop->mobile)): ?>
                        <div class="company-info">Phone: <?php echo e($shop->mobile); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($shop->email)): ?>
                        <div class="company-info">Email: <?php echo e($shop->email); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="doc-card">
                <div class="doc-title">GOODS RECEIVED NOTE</div>
                <div class="meta"><span>GRN No.</span><span><?php echo e($grn->grn_no); ?></span></div>
                <div class="meta"><span>GRN Date</span><span><?php echo e(optional($grn->grn_date)->format('d M Y') ?? '—'); ?></span></div>
                <div class="meta"><span>Status</span><span><?php echo e(strtoupper($grn->status ?? 'completed')); ?></span></div>
                <div class="meta"><span>Printed</span><span><?php echo e(now()->format('d M Y, h:i A')); ?></span></div>
            </div>
        </header>

        <div class="title-row">
            <h1>GOODS RECEIVED NOTE</h1>
            <span class="status"><?php echo e($grn->status ?? 'Completed'); ?></span>
        </div>

        <section class="details">
            <div class="panel">
                <div class="panel-head">Supplier Information</div>
                <div class="panel-body">
                    <div class="strong"><?php echo e($grn->supplier?->name ?? '—'); ?></div>
                    <?php if(!empty($grn->supplier?->code)): ?>
                        <div class="muted">Supplier Code: <?php echo e($grn->supplier->code); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($grn->supplier?->phone)): ?>
                        <div class="muted">Phone: <?php echo e($grn->supplier->phone); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($grn->supplier?->email)): ?>
                        <div class="muted">Email: <?php echo e($grn->supplier->email); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($grn->supplier?->address)): ?>
                        <div class="muted"><?php echo e($grn->supplier->address); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">Purchase Information</div>
                <div class="panel-body">
                    <div class="detail-line"><b>PO Number</b><span><?php echo e($grn->purchase?->po_number ?? '—'); ?></span></div>
                    <div class="detail-line"><b>PO Date</b><span><?php echo e(optional($grn->purchase?->purchase_date)->format('d M Y') ?? '—'); ?></span></div>
                    <div class="detail-line"><b>Purchase Status</b><span><?php echo e(strtoupper($grn->purchase?->status ?? '—')); ?></span></div>
                    <div class="detail-line"><b>GRN Created</b><span><?php echo e(optional($grn->created_at)->format('d M Y, h:i A') ?? '—'); ?></span></div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">Receiving Warehouse</div>
                <div class="panel-body">
                    <div class="strong"><?php echo e($warehouse?->name ?? '—'); ?></div>
                    <?php if(!empty($warehouse?->code)): ?>
                        <div class="muted">Code: <?php echo e($warehouse->code); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($warehouse?->address)): ?>
                        <div class="muted"><?php echo e($warehouse->address); ?></div>
                    <?php endif; ?>
                    <?php if(!empty($warehouse?->phone)): ?>
                        <div class="muted">Phone: <?php echo e($warehouse->phone); ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <table class="items">
            <thead>
                <tr>
                    <th style="width: 32px;" class="center">SL</th>
                    <th style="width: 19%;">Product / Variation</th>
                    <th style="width: 12%;">SKU / Barcode</th>
                    <th style="width: 6%;" class="center">Unit</th>
                    <th style="width: 7%;" class="right">Received Qty</th>
                    <th style="width: 8%;" class="right">Unit Cost</th>
                    <th style="width: 8%;" class="right">Amount</th>
                    <th style="width: 10%;">Batch / Lot</th>
                    <th style="width: 8%;" class="center">MFG Date</th>
                    <th style="width: 8%;" class="center">Expiry Date</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $lineAmount = (float) $item->qty * (float) $item->unit_cost;
                        $sku = $item->variant?->sku ?: $item->product?->sku;
                        $barcode = $item->variant?->barcode ?: $item->product?->barcode;
                    ?>
                    <tr>
                        <td class="center"><?php echo e($i + 1); ?></td>
                        <td>
                            <div class="product"><?php echo e($item->product?->name ?? 'Product'); ?></div>
                            <?php if($item->variant?->name): ?>
                                <div class="variant">Variation: <?php echo e($item->variant->name); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($sku): ?><div>SKU: <?php echo e($sku); ?></div><?php endif; ?>
                            <?php if($barcode): ?><div class="code">Barcode: <?php echo e($barcode); ?></div><?php endif; ?>
                            <?php if(!$sku && !$barcode): ?>
                                <span class="code">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="center"><?php echo e($item->unit?->unit ?? '—'); ?></td>
                        <td class="right"><?php echo e(number_format((float) $item->qty, 3)); ?></td>
                        <td class="right"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format((float) $item->unit_cost, 2)); ?></td>
                        <td class="right"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($lineAmount, 2)); ?></td>
                        <td>
                            <?php if($item->batch_no): ?><div>Batch: <?php echo e($item->batch_no); ?></div><?php endif; ?>
                            <?php if($item->lot_no): ?><div class="code">Lot: <?php echo e($item->lot_no); ?></div><?php endif; ?>
                            <?php if(!$item->batch_no && !$item->lot_no): ?>—<?php endif; ?>
                        </td>
                        <td class="center"><?php echo e(optional($item->mfg_date)->format('d M Y') ?? '—'); ?></td>
                        <td class="center"><?php echo e(optional($item->expiry_date)->format('d M Y') ?? '—'); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="10" class="center">No received items found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="summary">
            <div class="summary-card">
                <div class="sum-row"><span>Total Product Lines</span><span><?php echo e($items->count()); ?></span></div>
                <div class="sum-row"><span>Total Received Quantity</span><span><?php echo e(number_format($totalQty, 3)); ?></span></div>
                <div class="sum-row total"><span>Total Received Value</span><span><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::currencySymbol()); ?><?php echo e(number_format($totalValue, 2)); ?></span></div>
            </div>
        </div>

        <?php if($grn->notes): ?>
            <section class="notes">
                <div class="notes-head">Receiving Notes / Remarks</div>
                <div class="notes-body"><?php echo e($grn->notes); ?></div>
            </section>
        <?php endif; ?>

        <section class="signatures">
            <div class="signature">Prepared By</div>
            <div class="signature">Checked By</div>
            <div class="signature">Received By</div>
            <div class="signature">Authorized By</div>
        </section>

        <footer class="footer">
            <span>Generated by Inventory / Purchase Management System</span>
            <span><?php echo e($shop->name ?? config('app.name')); ?> · <?php echo e($grn->grn_no); ?></span>
        </footer>
    </main>

    <script>
        const autoPrint = <?php echo json_encode($autoPrint, 15, 512) ?>;
        window.addEventListener('load', function () {
            if (!autoPrint) return;
            setTimeout(function () {
                window.focus();
                window.print();
            }, 250);
        });
    </script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\alefmart_main\resources\views/store_panel/grn/print.blade.php ENDPATH**/ ?>