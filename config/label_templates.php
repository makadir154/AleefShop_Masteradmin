<?php

return [
    'a4_24_3x8' => [
        'name' => 'A4 • 24 Labels (3 × 8) — 63 × 32 mm',
        'page' => ['w' => 210, 'h' => 297],
        'cols' => 3,
        'rows' => 8,
        'label' => ['w' => 63, 'h' => 32],
        'gap' => ['x' => 3, 'y' => 2],
        'margin' => ['top' => 13.5, 'right' => 7.5, 'bottom' => 13.5, 'left' => 7.5],
        'barcode' => ['h' => 11, 'w' => 1.25],
        'defaults' => [
            'show_company' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_mfg_date' => false,
            'show_expiry_date' => false,
        ],
    ],

    'a4_30_3x10' => [
        'name' => 'A4 • 30 Labels (3 × 10) — 63 × 25 mm',
        'page' => ['w' => 210, 'h' => 297],
        'cols' => 3,
        'rows' => 10,
        'label' => ['w' => 63, 'h' => 25],
        'gap' => ['x' => 3, 'y' => 2],
        'margin' => ['top' => 14.5, 'right' => 7.5, 'bottom' => 14.5, 'left' => 7.5],
        'barcode' => ['h' => 8, 'w' => 1.15],
        'defaults' => [
            'show_company' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_mfg_date' => false,
            'show_expiry_date' => false,
        ],
    ],

    'a4_40_4x10' => [
        'name' => 'A4 • 40 Labels (4 × 10) — 46 × 25 mm',
        'page' => ['w' => 210, 'h' => 297],
        'cols' => 4,
        'rows' => 10,
        'label' => ['w' => 46, 'h' => 25],
        'gap' => ['x' => 3, 'y' => 2],
        'margin' => ['top' => 14.5, 'right' => 8.5, 'bottom' => 14.5, 'left' => 8.5],
        'barcode' => ['h' => 8, 'w' => 1.0],
        'defaults' => [
            'show_company' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_mfg_date' => false,
            'show_expiry_date' => false,
        ],
    ],

    'a4_21_3x7' => [
        'name' => 'A4 • 21 Labels (3 × 7) — 63 × 38 mm',
        'page' => ['w' => 210, 'h' => 297],
        'cols' => 3,
        'rows' => 7,
        'label' => ['w' => 63, 'h' => 38],
        'gap' => ['x' => 3, 'y' => 2],
        'margin' => ['top' => 9.5, 'right' => 7.5, 'bottom' => 9.5, 'left' => 7.5],
        'barcode' => ['h' => 13, 'w' => 1.3],
        'defaults' => [
            'show_company' => true,
            'show_name' => true,
            'show_price' => true,
            'show_code' => true,
            'show_mfg_date' => false,
            'show_expiry_date' => false,
        ],
    ],
];
