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
            font-family: Inter, "Segoe UI", Arial;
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
            padding: 1.35mm 1.6mm 1.15mm;
            display: flex;
            flex-direction: column;
            align-items: stretch;
        }

        .labelTop {
            text-align: center;
            flex: 0 0 auto;
        }

        .company {
            font-size: 8.5px;
            font-weight: 800;
            line-height: 1.1;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .name {
            margin-top: 0.25mm;
            font-size: 8.5px;
            font-weight: 700;
            line-height: 1.1;
            text-align: center;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .price {
            margin-top: 0.55mm;
            font-size: 11px;
            font-weight: 900;
            line-height: 1;
            text-align: center;
            flex: 0 0 auto;
        }

        .dateRow {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.2mm;
            margin-top: 0.55mm;
            padding-top: 0.45mm;
            border-top: 0.2mm solid #e5e7eb;
            font-size: 6.7px;
            line-height: 1.05;
            white-space: nowrap;
            flex: 0 0 auto;
        }

        .dateItem {
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dateKey {
            font-weight: 800;
            color: #374151;
        }

        .dateValue {
            font-weight: 700;
            color: #111827;
        }

        /* Keep compact A4 labels readable when both date fields are enabled. */
        .label.has-dates .company {
            font-size: 7.5px;
        }

        .label.has-dates .name {
            font-size: 7.8px;
            -webkit-line-clamp: 1;
        }

        .label.has-dates .price {
            font-size: 10px;
        }

        .label.has-dates .barcode {
            margin-top: 0.4mm;
        }

        .label.has-dates .barcode svg,
        .label.has-dates .barcode img {
            max-height: 7mm;
        }

        .barcode {
            display: flex;
            flex: 1 1 auto;
            min-height: 0;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin-top: 0.7mm;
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
            font-size: 7.2px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            margin-top: 0.4mm;
            text-align: center;
            line-height: 1;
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
        // Chunk labels into pages.
        $pages = array_chunk($labels, $perPage);

        // Self-contained Code 128-B SVG generator.
        // This intentionally avoids the DNS1D facade/package so label printing works
        // even when milon/barcode is not installed or its alias is not registered.
        $code128Patterns = [
            '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213',
            '221312','231212','112232','122132','122231','113222','123122','123221','223211','221132',
            '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211',
            '212123','212321','232121','111323','131123','131321','112313','132113','132311','211313',
            '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331',
            '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111',
            '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214',
            '112412','122114','122411','142112','142211','241211','221114','413111','241112','134111',
            '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141',
            '214121','412121','111143','111341','131141','114113','114311','411113','411311','113141',
            '114131','311141','411131','211412','211214','211232','2331112',
        ];

        $makeCode128Svg = static function (string $rawCode, float $requestedBarWidth, float $requestedHeightMm) use ($code128Patterns): ?string {
            // Code 128-B supports printable ASCII (32-126). Replace unsupported characters
            // rather than failing the entire label.
            $code = preg_replace('/[^\x20-\x7E]/', '?', $rawCode) ?? '';
            if ($code === '') {
                return null;
            }

            $values = [];
            $checksum = 104; // Start Code B.
            $position = 1;

            foreach (str_split($code) as $char) {
                $value = ord($char) - 32;
                if ($value < 0 || $value > 94) {
                    $value = ord('?') - 32;
                }
                $values[] = $value;
                $checksum += $value * $position;
                $position++;
            }

            $checksum %= 103;
            $symbols = array_merge([104], $values, [$checksum, 106]);

            // Keep the user-controlled width useful without allowing extreme SVG sizes.
            $moduleWidth = max(0.7, min(3.0, $requestedBarWidth));
            $height = max(20.0, $requestedHeightMm * 3.78); // mm -> approx px.
            $quiet = 10.0 * $moduleWidth;
            $x = $quiet;
            $rects = [];

            foreach ($symbols as $symbol) {
                $pattern = $code128Patterns[$symbol] ?? null;
                if ($pattern === null) {
                    return null;
                }

                foreach (str_split($pattern) as $index => $widthDigit) {
                    $segmentWidth = ((int) $widthDigit) * $moduleWidth;
                    if ($index % 2 === 0) {
                        $rects[] = '<rect x="' . number_format($x, 3, '.', '') . '" y="0" width="' . number_format($segmentWidth, 3, '.', '') . '" height="' . number_format($height, 3, '.', '') . '" fill="#000"/>';
                    }
                    $x += $segmentWidth;
                }
            }

            $totalWidth = $x + $quiet;

            return '<svg xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Barcode" viewBox="0 0 ' . number_format($totalWidth, 3, '.', '') . ' ' . number_format($height, 3, '.', '') . '" preserveAspectRatio="none">'
                . '<rect width="100%" height="100%" fill="#fff"/>'
                . implode('', $rects)
                . '</svg>';
        };

        // Cache generated SVG per code because a product may be printed many times.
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

                        $mfgDate = $p->label_mfg_date ?? null;
                        $expiryDate = $p->label_expiry_date ?? null;
                        $mfgText = $mfgDate ? \Illuminate\Support\Carbon::parse($mfgDate)->format('d-m-Y') : null;
                        $expiryText = $expiryDate ? \Illuminate\Support\Carbon::parse($expiryDate)->format('d-m-Y') : null;

                        // Generate the barcode locally as SVG; no external barcode facade is required.
                        $barcodeSvg = null;
                        if ($code !== 'N/A') {
                            $cacheKey = $code . '|' . $barWidth . '|' . $barcodeHeight;
                            if (!array_key_exists($cacheKey, $barcodeCache)) {
                                $barcodeCache[$cacheKey] = $makeCode128Svg(
                                    $code,
                                    (float) $barWidth,
                                    (float) $barcodeHeight,
                                );
                            }
                            $barcodeSvg = $barcodeCache[$cacheKey];
                        }
                    @endphp

                    <div class="label {{ (($show_mfg_date && $mfgText) || ($show_expiry_date && $expiryText)) ? 'has-dates' : '' }}">
                        <div class="labelTop">
                            @if ($show_company)
                                <div class="company">{{ $companyName }}</div>
                            @endif

                            @if ($show_name)
                                <div class="name">{{ $p->name }}</div>
                            @endif
                        </div>

                        @if (($show_mfg_date && $mfgText) || ($show_expiry_date && $expiryText))
                            <div class="dateRow">
                                @if ($show_mfg_date && $mfgText)
                                    <div class="dateItem"><span class="dateKey">MFG:</span> <span class="dateValue">{{ $mfgText }}</span></div>
                                @endif
                                @if ($show_expiry_date && $expiryText)
                                    <div class="dateItem"><span class="dateKey">EXP:</span> <span class="dateValue">{{ $expiryText }}</span></div>
                                @endif
                            </div>
                        @endif

                        <div class="barcode">
                            @if ($code !== 'N/A' && $barcodeSvg)
                                {!! $barcodeSvg !!}
                                @if ($show_code)
                                    <div class="codeUnder">{{ $code }}</div>
                                @endif
                            @else
                                <div class="codeUnder">NO CODE</div>
                            @endif
                        </div>

                        @if ($show_price)
                            <div class="price">@storeCurrency() {{ number_format((float) $p->sell_price, 2) }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

</body>

</html>
