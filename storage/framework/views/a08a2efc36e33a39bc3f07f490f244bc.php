<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Account Statement</title>

    <style>
        :root {
            --ink: #111827;
            --muted: #6b7280;
            --line: #e5e7eb;
            --soft: #f3f4f6;
            --soft2: #f9fafb;
            --paper: #fff;
            --danger: #b91c1c;
            --ok: #166534;
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
            color: var(--ink);
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin: 10px auto;
          
            padding: 0 12mm
        }

        .btn {
            height: 38px;
            padding: 0 14px;
            border: 2px solid var(--ink);
            background: #fff;
            cursor: pointer;
            font-weight: 900;
            font-size: 12px
        }

        .btn.primary {
            background: var(--ink);
            color: #fff
        }

        .page {
          
            min-height: 297mm;
            padding: 12mm;
            margin: 0 auto
        }

        .resto {
            text-align: center;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px
        }

        .logo {
            width: 62px;
            height: 62px;
            object-fit: cover;
            border-radius: 16px;
            border: 1px solid var(--line);
            background: #fff;
            margin-bottom: 8px
        }

        .resto h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 900;
            letter-spacing: .3px
        }

        .resto .addr {
            margin-top: 4px;
            font-size: 12px;
            color: var(--muted);
            line-height: 1.4
        }

        .resto .contact {
            margin-top: 6px;
            font-size: 12px;
            color: var(--muted);
            display: flex;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap
        }

        .resto .contact b {
            color: var(--ink);
            font-weight: 900
        }

        .sep {
            width: 140px;
            height: 2px;
            background: var(--line);
            margin: 12px auto 0
        }

        .head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--line);
            margin-bottom: 14px
        }

        .head h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 1000;
            letter-spacing: .10em
        }

        .sub {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45
        }

        .mono {
            font-family: ui-monospace, Menlo, Consolas, "Courier New", monospace
        }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--line);
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11px;
            background: #fff;
            font-weight: 900
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--muted)
        }

        .dot.ok {
            background: var(--ok)
        }

        .dot.due {
            background: var(--danger)
        }

        .grid {
            display: grid;
            grid-template-columns: 1.3fr .7fr;
            gap: 12px;
            margin-bottom: 14px
        }

        .card {
            border: 2px solid var(--line);
            padding: 12px;
            background: var(--paper)
        }

        .card h3 {
            margin: 0 0 10px 0;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
            font-weight: 900
        }

        .kv {
            display: grid;
            grid-template-columns: 160px 1fr;
            gap: 6px 10px;
            font-size: 12px
        }

        .kv .k {
            color: var(--muted)
        }

        .kv .v {
            font-weight: 900;
            color: var(--ink)
        }

        .balanceNeg {
            color: var(--danger)
        }

        .balancePos {
            color: var(--ok)
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid var(--line)
        }

        thead th {
            background: var(--soft);
            border: 1px solid var(--line);
            font-size: 11px;
            text-align: left;
            padding: 10px 12px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
            white-space: nowrap
        }

        tbody td {
            border: 1px solid var(--line);
            padding: 9px 12px;
            font-size: 12px;
            vertical-align: top
        }

        tfoot td {
            border: 1px solid var(--line);
            padding: 10px 12px;
            font-size: 12px;
            background: var(--soft2);
            font-weight: 900
        }

        .right {
            text-align: right
        }

        .row-opening td {
            background: #fff7ed;
            font-weight: 900
        }

        tr,
        td,
        th {
            page-break-inside: avoid
        }

        .footer {
            margin-top: 18px;
            border-top: 2px solid var(--line);
            padding-top: 10px;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 14px;
            font-size: 12px
        }

        .sig {
            border: 2px solid var(--line);
            padding: 12px;
            height: 72px;
            display: flex;
            flex-direction: column;
            justify-content: space-between
        }

        .sig .label {
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-weight: 900
        }

        .sig .line {
            border-top: 1px dashed var(--muted);
            margin-top: 10px
        }

        .note-bottom {
            margin-top: 10px;
            font-size: 11px;
            color: var(--muted);
            line-height: 1.45
        }

        @page {
            size: A4;
            margin: 10mm
        }

        @media print {

            .no-print,
            .actions {
                display: none !important
            }

            .page {
                padding: 0;
                width: auto;
                min-height: auto
            }
        }
    </style>
</head>

<body>
    <?php
        $rs = restaurant();

        $accName = $account?->name ?? '—';
        $accNo = $account?->account_no ?? '';
        $prov = $account?->provider ?? '';
        $ending = (float) ($endingBalance ?? 0);

        // In accounts, negative means over spent / deficit (depends on your logic), but we color:
        $isNeg = $ending < 0;
        $statusText = $isNeg ? 'NEGATIVE' : 'OK';
    ?>

    <div class="actions no-print">
        <button class="btn primary" onclick="window.print()">Print</button>
    </div>

    <div class="page">

        
        <div class="resto">
            

            <h1><?php echo e($rs?->name ?? config('app.name')); ?></h1>

            <?php if($rs?->address): ?>
                <div class="addr"><?php echo e($rs->address); ?></div>
            <?php endif; ?>

            <div class="contact">
                <?php if($rs?->mobile): ?>
                    <span><b>Mobile:</b> <?php echo e($rs->mobile); ?></span>
                <?php endif; ?>
                <?php if($rs?->email): ?>
                    <span><b>Email:</b> <?php echo e($rs->email); ?></span>
                <?php endif; ?>
            </div>

            <div class="sep"></div>
        </div>

        
        <div class="head">
            <div>
                <h2>ACCOUNT STATEMENT</h2>
                <div class="sub">
                    Account:
                    <span class="mono" style="font-weight:900;color:var(--ink)"><?php echo e($accName); ?></span>
                    <?php if($prov || $accNo): ?>
                        <span class="mono" style="color:var(--muted)">(<?php echo e(trim($prov . ' ' . $accNo)); ?>)</span>
                    <?php endif; ?>
                    &nbsp; • &nbsp;
                    <span class="pill">
                        <span class="dot <?php echo e($isNeg ? 'due' : 'ok'); ?>"></span>
                        <?php echo e($statusText); ?>

                    </span>
                    <br>
                    Period:
                    <span class="mono"
                        style="font-weight:900;color:var(--ink)"><?php echo e($fromDate->format('Y-m-d')); ?></span>
                    to
                    <span class="mono" style="font-weight:900;color:var(--ink)"><?php echo e($toDate->format('Y-m-d')); ?></span>
                </div>
            </div>

            <div class="sub" style="text-align:right">
                Generated:<br>
                <span class="mono" style="font-weight:900;color:var(--ink)"><?php echo e(now()->format('Y-m-d h:i A')); ?></span>
            </div>
        </div>

        
        <div class="grid">
            <div class="card">
                <h3>Summary</h3>
                <div class="kv">
                    <div class="k">Opening (Before Period)</div>
                    <div class="v mono"><?php echo e(number_format((float) ($openingBeforePeriod ?? 0), 2)); ?></div>

                    <div class="k">Total Debit (OUT)</div>
                    <div class="v mono"><?php echo e(number_format((float) ($totalDebit ?? 0), 2)); ?></div>

                    <div class="k">Total Credit (IN)</div>
                    <div class="v mono"><?php echo e(number_format((float) ($totalCredit ?? 0), 2)); ?></div>

                    <div class="k">Closing Balance</div>
                    <div class="v mono <?php echo e($ending < 0 ? 'balanceNeg' : 'balancePos'); ?>">
                        <?php echo e(number_format($ending, 2)); ?>

                    </div>

                    <div class="k">Prepared By</div>
                    <div class="v"><?php echo e(\App\StorePanel\Helpers\storeConfigHelper::actor()->name ?? 'System'); ?></div>
                </div>
            </div>

            <div class="card">
                <h3>How to read</h3>
                <div class="sub">
                    Credit = money received (IN).<br>
                    Debit = money spent (OUT).<br>
                    Running Balance = Previous + Credit − Debit.
                </div>
            </div>
        </div>

        
        <table>
            <thead>
                <tr>
                    <th style="width:115px;">Date</th>
                    <th style="width:160px;">Ref</th>
                    <th>Description</th>
                    <th class="right" style="width:120px;">Debit</th>
                    <th class="right" style="width:120px;">Credit</th>
                    <th class="right" style="width:140px;">Balance</th>
                </tr>
            </thead>

            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $isOpeningRow = ($r->type ?? '') === 'opening' || ($r->ref ?? '') === 'OPENING';
                        $bal = (float) ($r->balance ?? 0);
                    ?>
                    <tr class="<?php echo e($isOpeningRow ? 'row-opening' : ''); ?>">
                        <td class="mono"><?php echo e(\Carbon\Carbon::parse($r->date)->format('Y-m-d')); ?></td>
                        <td class="mono"><?php echo e($r->ref); ?></td>
                        <td><?php echo e($r->description); ?></td>
                        <td class="right mono" style="font-weight:900;"><?php echo e(number_format((float) $r->debit, 2)); ?></td>
                        <td class="right mono" style="font-weight:900;"><?php echo e(number_format((float) $r->credit, 2)); ?></td>
                        <td class="right mono"
                            style="font-weight:900; color: <?php echo e($bal < 0 ? 'var(--danger)' : 'var(--ok)'); ?>;">
                            <?php echo e(number_format($bal, 2)); ?>

                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" style="padding:14px;color:var(--muted);text-align:center;">No entries found.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>

            <tfoot>
                <tr>
                    <td colspan="3">Total</td>
                    <td class="right mono"><?php echo e(number_format((float) ($totalDebit ?? 0), 2)); ?></td>
                    <td class="right mono"><?php echo e(number_format((float) ($totalCredit ?? 0), 2)); ?></td>
                    <td class="right mono"><?php echo e(number_format($ending, 2)); ?></td>
                </tr>
            </tfoot>
        </table>

        
        <div class="footer">
            <div class="sig">
                <div class="label">Prepared By</div>
                <div class="line"></div>
            </div>
            <div class="sig">
                <div class="label">Checked By</div>
                <div class="line"></div>
            </div>
            <div class="sig">
                <div class="label">Approved By</div>
                <div class="line"></div>
            </div>
        </div>

        <div class="note-bottom">
            This statement is system-generated. Please verify against vouchers and references if needed.
        </div>

    </div>
</body>

</html>
<?php /**PATH C:\xampp\htdocs\aleefmart\alefmart-final\resources\views/store_panel/reports/account_statement/print.blade.php ENDPATH**/ ?>