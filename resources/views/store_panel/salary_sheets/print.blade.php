<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Sheet - {{ $sheet->salary_month }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Inter, "Segoe UI", Arial, Helvetica, sans-serif;
            margin: 24px;
            color: #111;
        }

        .wrap {
            max-width: 1100px;
            margin: 0 auto;
        }

        .top {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            align-items: flex-start;
            border: 2px solid #111;
            padding: 16px;
        }

        .brand h2 {
            margin: 0 0 6px;
            font-size: 18px;
        }

        .brand p {
            margin: 0;
            color: #444;
            font-size: 12px;
            line-height: 1.35;
        }

        .meta {
            text-align: right;
            font-size: 12px;
            min-width: 320px;
        }

        .meta div {
            margin-bottom: 4px;
        }

        .meta-grid {
            margin-top: 8px;
            border-top: 1px solid #111;
            padding-top: 8px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px 10px;
            font-size: 12px;
        }

        .pill {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            border: 1px solid #111;
            padding: 6px 8px;
        }

        .pill b {
            font-weight: 700;
        }

        .title {
            margin: 16px 0;
            padding: 10px 14px;
            border: 2px solid #111;
            font-weight: 700;
            font-size: 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #111;
            padding: 7px 8px;
            font-size: 11px;
        }

        th {
            background: #f2f2f2;
            text-align: left;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
        }

        .right {
            text-align: right;
        }

        .sig {
            height: 26px;
            border-bottom: 1px solid #111;
        }

        .note {
            margin-top: 10px;
            font-size: 11px;
            color: #444;
        }

        .foot {
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
            color: #444;
        }

        .muted {
            color: #444;
        }

        @media print {
            body {
                margin: 0;
            }

            .wrap {
                max-width: 100%;
            }
        }
    </style>
</head>

<body onload="window.print()">
    <div class="wrap">

        <div class="top">
            <div class="brand">
                <h2>Salary Sheet</h2>
                <p>Month: <span class="mono">{{ $sheet->salary_month }}</span></p>
                @if ($sheet->remark)
                    <p>Remark: {{ $sheet->remark }}</p>
                @endif
                <p class="muted" style="margin-top:6px;">
                    * Adj (Prev) = previous month Due/Overpay carried forward.
                </p>
            </div>

            <div class="meta">
                <div><b>Date:</b> {{ $sheet->sheet_date?->format('Y-m-d') }}</div>
                <div><b>Sheet ID:</b> <span class="mono">SS-{{ str_pad($sheet->id, 5, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="meta-grid">
                    <div class="pill">
                        <span>Total Gross</span>
                        <b class="mono">{{ number_format((float) ($sheet->total_gross ?? 0), 2) }}</b>
                    </div>
                    <div class="pill">
                        <span>Total Paid</span>
                        <b
                            class="mono">{{ number_format((float) ($sheet->total_advance ?? 0) + (float) ($sheet->total_payment ?? 0), 2) }}</b>
                    </div>
                    <div class="pill">
                        <span>Total Due</span>
                        <b class="mono">{{ number_format((float) ($sheet->total_due ?? 0), 2) }}</b>
                    </div>
                    <div class="pill">
                        <span>Employees</span>
                        <b class="mono">{{ $sheet->items->count() }}</b>
                    </div>
                </div>
            </div>
        </div>

        <div class="title">Vendor Employee Salary Sheet</div>

        <table>
            <thead>
                <tr>
                    <th style="width:38px;">#</th>
                    <th>Vendor Employee</th>
                    <th style="width:105px;">Code</th>

                    <th class="right" style="width:90px;">Basic</th>
                    <th class="right" style="width:85px;">Bonus</th>
                    <th class="right" style="width:90px;">Deduction</th>
                    <th class="right" style="width:90px;">Adj (Prev)</th>

                    <th class="right" style="width:95px;">Gross</th>
                    <th class="right" style="width:90px;">Advance</th>
                    <th class="right" style="width:90px;">Payment</th>
                    <th class="right" style="width:90px;"><b>Due</b></th>

                    <th style="width:160px;">Signature</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($sheet->items as $k => $it)
                    @php
                        $basic = (float) ($it->basic_salary ?? 0);
                        $bonus = (float) ($it->bonus ?? 0);
                        $ded = (float) ($it->deduction ?? 0);
                        $adj = (float) ($it->adjustment ?? 0);
                        $gross = (float) ($it->gross_salary ?? $basic + $bonus + $adj - $ded);
                        $adv = (float) ($it->advance_amount ?? 0);
                        $pay = (float) ($it->paid_amount ?? 0);
                        $due = (float) ($it->due_salary ?? $gross - ($adv + $pay));
                    @endphp
                    <tr>
                        <td>{{ $k + 1 }}</td>
                        <td>{{ $it->staff?->first_name }} {{ $it->staff?->last_name }}</td>
                        <td class="mono">{{ $it->staff?->employee_code }}</td>

                        <td class="right mono">{{ number_format($basic, 2) }}</td>
                        <td class="right mono">{{ number_format($bonus, 2) }}</td>
                        <td class="right mono">{{ number_format($ded, 2) }}</td>
                        <td class="right mono">{{ number_format($adj, 2) }}</td>

                        <td class="right mono"><b>{{ number_format($gross, 2) }}</b></td>
                        <td class="right mono">{{ number_format($adv, 2) }}</td>
                        <td class="right mono">{{ number_format($pay, 2) }}</td>

                        <td class="right mono">
                            <b>{{ number_format($due, 2) }}</b>
                        </td>

                        <td>
                            <div class="sig"></div>
                        </td>
                    </tr>
                @endforeach
            </tbody>

            <tfoot>
                <tr>
                    <th colspan="7" class="right">Grand Totals</th>
                    <th class="right mono">{{ number_format((float) ($sheet->total_gross ?? 0), 2) }}</th>
                    <th class="right mono">{{ number_format((float) ($sheet->total_advance ?? 0), 2) }}</th>
                    <th class="right mono">{{ number_format((float) ($sheet->total_payment ?? 0), 2) }}</th>
                    <th class="right mono">{{ number_format((float) ($sheet->total_due ?? 0), 2) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>

        <div class="note">
            <div><b>Notes:</b></div>
            <div>• Due (+) means payable to staff. Due (-) means staff was overpaid and will be adjusted next month.
            </div>
            <div>• Advance is any amount taken/paid outside salary before payment.</div>
        </div>

        <div class="foot">
            <div>Prepared By: ____________________</div>
            <div>Checked By: ____________________</div>
            <div>Approved By: ____________________</div>
        </div>
    </div>
</body>
</html>
