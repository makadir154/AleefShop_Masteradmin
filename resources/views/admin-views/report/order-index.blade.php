@extends('layouts.admin.app')
@section('title', translate('messages.order_report'))
@section('content')
<div class="content container-fluid"><div class="page-header"><h1 class="page-header-title">{{ translate('messages.order_report') }}</h1></div><div class="card"><div class="card-body"><p class="text-muted">{{ translate('messages.select_a_report_to_continue') }}</p><div class="btn--container"><a class="btn btn--primary" href="{{ route('admin.transactions.report.order-report') }}">{{ translate('messages.order_report') }}</a><a class="btn btn--secondary" href="{{ route('admin.transactions.report.order-transaction') }}">{{ translate('messages.order_transactions') }}</a><a class="btn btn-outline-primary" href="{{ route('admin.transactions.report.day-wise-report') }}">{{ translate('messages.transaction_report') }}</a></div></div></div></div>
@endsection
