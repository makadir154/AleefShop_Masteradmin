<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <title>Print Labels</title>

    <style>
        :root {
            --page-w: {{ $tpl['page']['w'] }}mm;
            --page-h: {{ $tpl['page']['h'] }}mm;

            --label-w: {{ $tpl['label']['w'] }}mm;
            --label-h: {{ $tpl['label']['h'] }}mm;

            --cols: {{ $tpl['cols'] }};
            --rows: {{ $tpl['rows'] }};

            --gap-x: {{ $tpl['gap']['x'] }}mm;
            --gap-y: {{ $tpl['gap']['y'] }}mm;

            --m-top: {{ $tpl['margin']['top'] }}mm;
            --m-right: {{ $tpl['margin']['right'] }}mm;
            --m-bottom: {{ $tpl['margin']['bottom'] }}mm;
            --m-left: {{ $tpl['margin']['left'] }}mm;

            --bc-h: {{ $barcodeHeight }}mm;
            --bc-w: {{ $barWidth }};
        }

        @page {
            size: A4;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial;
            color: #111827;
            background: #fff;
        }

        .page {
            width: var(--page-w);
            min-height: var(--page-h);
            padding: var(--m-top) var(--m-right) var(--m-bottom) var(--m-left);
            page-break-after: always;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(var(--cols), var(--label-w));
            grid-auto-rows: var(--label-h);
            gap: var(--gap-y) var(--gap-x);
        }

        .label {
            width: var(--label-w);
            height: var(--label-h);
            overflow: hidden;
            padding: 1.6mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .company {
            font-size: 8.5px;
            font-weight: 700;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .name {
            font-size: 8.5px;
            font-weight: 600;
            line-height: 1.15;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .priceRow {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 6px;
        }

        .price {
            font-size: 10.5px;
            font-weight: 800;
        }

        .codeTxt {
            font-size: 8px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            color: #374151;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .barcode {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin-top: 1mm;
        }

        .barcode svg,
        .barcode img {
            height: var(--bc-h);
            width: 100%;
            display: block;
        }

        /* ✅ print reliability */
        .barcode img {
            image-rendering: crisp-edges;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .codeUnder {
            font-size: 7.5px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            margin-top: 0.5mm;
        }

        .tools {
            position: fixed;
            top: 12px;
            right: 12px;
            display: flex;
            gap: 8px;
            z-index: 9999;
        }

        .btn {
            height: 36px;
            padding: 0 12px;
            border: 2px solid #111827;
            background: #111827;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .btn2 {
            background: #fff;
            color: #111827;
        }

        @media print {
            .tools {
                display: none;
            }
        }
    </style>
</head>

<body>

    <div class="tools">
        <button class="btn" onclick="window.print()">Print</button>
        <button class="btn btn2" onclick="window.close()">Close</button>
    </div>

    @php
        // chunk labels into pages
        $pages = array_chunk($labels, $perPage);

        // ✅ cache barcode PNG per code (fast when qty is high)
        $barcodeCache = [];
    @endphp

    @foreach ($pages as $page)
        <div class="page">
            <div class="grid">
                @foreach ($page as $p)
                    @if (!$p)
                        <div class="label empty"></div>
                        @continue
                    @endif

                    @php
                        $code = null;

                        if ($code_source === 'barcode') {
                            $code = $p->barcode ?? null;
                        }
                        if ($code_source === 'product_code') {
                            $code = $p->product_code ?? null;
                        }
                        if ($code_source === 'sku') {
                            $code = $p->sku ?? null;
                        }

                        $code = trim((string) $code);
                        if ($code === '') {
                            $code = 'N/A';
                        }

                        // mm -> px (approx). DNS1D expects pixel height for PNG.
                        $hPx = max(20, (int) round(((float) $barcodeHeight) * 3.78));

                        // prepare PNG base64 only when code valid
                        $png = null;
                        if ($code !== 'N/A') {
                            if (!isset($barcodeCache[$code])) {
                                // C128 barcode, scale width = $barWidth, height px = $hPx, black color, no text
                                $barcodeCache[$code] = DNS1D::getBarcodePNG(
                                    $code,
                                    'C128',
                                    (float) $barWidth,
                                    $hPx,
                                    [0, 0, 0],
                                    false,
                                );
                            }
                            $png = $barcodeCache[$code];
                        }
                    @endphp

                    <div class="label">
                        <div>
                            @if ($show_company)
                                <div class="company">{{ $companyName }}</div>
                            @endif

                            @if ($show_name)
                                <div class="name">{{ $p->name }}</div>
                            @endif

                            <div class="priceRow">
                                @if ($show_price)
                                    <div class="price">@storeCurrency() {{ number_format((float) $p->sell_price, 2) }}</div>
                                @endif

                                @if ($show_code)
                                    <div class="codeTxt">{{ $code }}</div>
                                @endif
                            </div>
                        </div>

                        <div class="barcode">
                            @if ($code !== 'N/A' && $png)
                                <img src="data:image/png;base64,{{ $png }}" alt="barcode">
                                <div class="codeUnder">{{ $code }}</div>
                            @else
                                <div class="codeUnder">NO CODE</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

</body>

</html>
