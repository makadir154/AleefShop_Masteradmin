@extends('store-panel::layouts.app')
@section('content')
<div class="sp-rapid-report-page">
    <div class="sp-page-head">
        <div>
            <h1>All Reports</h1>
            <p>Trader, sales, order, purchase, financial, inventory and tax reports.</p>
        </div>
    </div>

    <div class="sp-report-catalog">
        @foreach($groups as $group => $reports)
            <section class="sp-report-catalog-group">
                <h3>{{ $group }}</h3>
                <div class="sp-report-catalog-links">
                    @foreach($reports as $slug => $label)
                        <a href="{{ route('store-panel.rapid_reports.show', $slug) }}">{{ $label }}</a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
@endsection
