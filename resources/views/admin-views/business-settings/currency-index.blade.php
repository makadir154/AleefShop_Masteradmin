@extends('layouts.admin.app')
@section('title', translate('messages.currency'))
@section('content')
<div class="content container-fluid">
    <div class="page-header d-flex flex-wrap align-items-center justify-content-between">
        <h1 class="page-header-title">{{ translate('messages.currency_management') }}</h1>
        <a href="{{ route('admin.business-settings.update-exchange-rates') }}" class="btn btn--secondary">{{ translate('messages.update_exchange_rates') }}</a>
    </div>
    <div class="row g-3">
        <div class="col-lg-4"><div class="card"><div class="card-header"><h5 class="mb-0">{{ translate('messages.add_currency') }}</h5></div><div class="card-body">
            <form method="POST" action="{{ route('admin.business-settings.currency-add') }}">@csrf
                <div class="form-group"><label>{{ translate('messages.country') }}</label><input name="country" value="{{ old('country') }}" class="form-control" required></div>
                <div class="form-group"><label>{{ translate('messages.currency_code') }}</label><input name="currency_code" value="{{ old('currency_code') }}" maxlength="3" class="form-control text-uppercase" required></div>
                <div class="form-group"><label>{{ translate('messages.currency_symbol') }}</label><input name="currency_symbol" value="{{ old('currency_symbol') }}" class="form-control" required></div>
                <div class="form-group"><label>{{ translate('messages.exchange_rate') }}</label><input type="number" step="0.00000001" min="0" name="exchange_rate" value="{{ old('exchange_rate', 1) }}" class="form-control" required></div>
                <div class="form-group"><label>{{ translate('messages.decimal_places') }}</label><input type="number" min="0" max="8" name="decimal_places" value="{{ old('decimal_places', 2) }}" class="form-control" required></div>
                <div class="form-group form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="currency-active" checked><label class="form-check-label" for="currency-active">{{ translate('messages.active') }}</label></div>
                <button class="btn btn--primary btn-block" type="submit">{{ translate('messages.save') }}</button>
            </form>
        </div></div></div>
        <div class="col-lg-8"><div class="card"><div class="card-header"><h5 class="mb-0">{{ translate('messages.currency_list') }}</h5></div><div class="table-responsive">
            <table class="table table-hover table-borderless table-thead-bordered table-nowrap table-align-middle card-table"><thead class="thead-light"><tr><th>#</th><th>{{ translate('messages.country') }}</th><th>{{ translate('messages.code') }}</th><th>{{ translate('messages.symbol') }}</th><th>{{ translate('messages.exchange_rate') }}</th><th>{{ translate('messages.status') }}</th><th class="text-center">{{ translate('messages.action') }}</th></tr></thead><tbody>
            @forelse($currencies as $key => $currency)
                <tr><td>{{ $currencies->firstItem() + $key }}</td><td>{{ $currency->country }}</td><td><strong>{{ $currency->currency_code }}</strong> @if($currency->is_default)<span class="badge badge-soft-success">{{ translate('messages.default') }}</span>@endif</td><td>{{ $currency->currency_symbol }}</td><td>{{ $currency->exchange_rate }}</td><td><a href="{{ route('admin.business-settings.currency-status', $currency->id) }}" class="badge {{ $currency->is_active ? 'badge-soft-success' : 'badge-soft-danger' }}">{{ $currency->is_active ? translate('messages.active') : translate('messages.inactive') }}</a></td><td><div class="btn--container justify-content-center">
                    <a href="{{ route('admin.business-settings.currency-update', $currency->id) }}" class="btn btn-sm btn-outline-primary">{{ translate('messages.edit') }}</a>
                    @if(!$currency->is_default && $currency->is_active)<a href="{{ route('admin.business-settings.set-default-currency', $currency->id) }}" class="btn btn-sm btn-outline-success">{{ translate('messages.set_default') }}</a>@endif
                    @if(!$currency->is_default)<form method="POST" action="{{ route('admin.business-settings.currency-delete', $currency->id) }}" onsubmit="return confirm('{{ translate('messages.are_you_sure') }}')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">{{ translate('messages.delete') }}</button></form>@endif
                </div></td></tr>
            @empty<tr><td colspan="7" class="text-center py-5">{{ translate('messages.no_data_found') }}</td></tr>@endforelse
            </tbody></table>
        </div>@if($currencies->hasPages())<div class="card-footer">{{ $currencies->links() }}</div>@endif</div></div>
    </div>
</div>
@endsection
