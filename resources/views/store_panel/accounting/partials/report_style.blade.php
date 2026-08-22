@once
    @push('style')
        <style>
            .rs-report-toolbar { border: 2px solid #e5e7eb; background: #fff; }
            .rs-report-frame { border: 2px solid #d1d5db; background: #fff; box-shadow: 0 1px 0 rgba(17,24,39,.04); }
            .rs-report-frame > .rs-report-title { border-bottom: 2px solid #e5e7eb; }
            @media print {
                .rs-report-toolbar, .no-print { display: none !important; }
                .rs-report-frame { border-color: #111827 !important; box-shadow: none !important; }
            }
        </style>
    @endpush
@endonce
