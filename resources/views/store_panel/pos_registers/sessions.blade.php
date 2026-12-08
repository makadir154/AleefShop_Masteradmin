@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-6">
    <div class="mx-auto space-y-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <h1 class="text-2xl font-black text-gray-900">POS Register Sessions</h1>
                <p class="mt-1 text-sm text-gray-500">Cashier opening, sales, cash movement, submission and finance reconciliation history.</p>
            </div>
            @if($canReviewReconciliations)
                <a href="{{ route('store-panel.pos-reconciliations.index') }}" class="inline-flex h-10 items-center bg-teal-800 px-4 text-sm font-black text-white">Finance Review Queue</a>
            @endif
            <div class="flex gap-2">
                <a href="{{ route('store-panel.pos-register-flow.start') }}" class="inline-flex h-10 items-center border border-gray-200 bg-white px-4 text-sm font-black hover:bg-gray-50">Open POS</a>
                <a href="{{ route('store-panel.pos-registers.index') }}" class="inline-flex h-10 items-center bg-green-900 px-4 text-sm font-black text-white hover:bg-gray-800">Manage Registers</a>
            </div>
        </div>

        <form method="GET" class="grid grid-cols-1 gap-2 border border-gray-200 bg-white p-3 md:grid-cols-12">
            <input name="q" value="{{ request('q') }}" placeholder="Session #, register, note..." class="h-10 border border-gray-200 px-3 text-sm md:col-span-3">
            <select name="register_id" class="h-10 border border-gray-200 bg-white px-3 text-sm md:col-span-2">
                <option value="">All Registers</option>
                @foreach($registers as $register)
                    <option value="{{ $register->id }}" @selected((string)request('register_id') === (string)$register->id)>{{ $register->name }}</option>
                @endforeach
            </select>
            <select name="status" class="h-10 border border-gray-200 bg-white px-3 text-sm md:col-span-2">
                <option value="">All Status</option>
                <option value="open" @selected(request('status') === 'open')>Open</option>
                <option value="closed" @selected(request('status') === 'closed')>Submitted / Closed</option>
            </select>
            <input type="date" name="from_date" value="{{ request('from_date') }}" class="h-10 border border-gray-200 px-3 text-sm md:col-span-2">
            <input type="date" name="to_date" value="{{ request('to_date') }}" class="h-10 border border-gray-200 px-3 text-sm md:col-span-2">
            <button class="h-10 bg-gray-900 px-4 text-sm font-black text-white md:col-span-1">Filter</button>
        </form>

        <div class="overflow-hidden border border-gray-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1250px] text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 text-left">
                        <tr>
                            <th class="px-3 py-3 font-black">Session</th>
                            <th class="px-3 py-3 font-black">Register / Cashier</th>
                            <th class="px-3 py-3 font-black">Opened</th>
                            <th class="px-3 py-3 text-right font-black">Opening</th>
                            <th class="px-3 py-3 text-right font-black">Sales</th>
                            <th class="px-3 py-3 text-right font-black">Cash Sales</th>
                            <th class="px-3 py-3 text-right font-black">Cash In</th>
                            <th class="px-3 py-3 text-right font-black">Cash Out</th>
                            <th class="px-3 py-3 text-right font-black">Refund</th>
                            <th class="px-3 py-3 text-right font-black">Expected</th>
                            <th class="px-3 py-3 text-right font-black">Counted</th>
                            <th class="px-3 py-3 text-right font-black">Difference</th>
                            <th class="px-3 py-3 font-black">Status / Closed</th>
                            <th class="px-3 py-3 text-right font-black">Report</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($sessions as $session)
                            @php
                                $openKey = ($session->opened_by_type ?? 'unknown') . ':' . $session->opened_by;
                                $closeKey = ($session->closed_by_type ?? 'unknown') . ':' . $session->closed_by;
                                $difference = (float)($session->cash_difference ?? 0);
                            @endphp
                            <tr class="align-top hover:bg-gray-50">
                                <td class="px-3 py-3 font-black">#{{ $session->id }}</td>
                                <td class="px-3 py-3">
                                    <div class="font-black">{{ $session->register?->name ?? ('Register #'.$session->pos_register_id) }}</div>
                                    <div class="text-xs text-gray-500">{{ $actorMaps[$openKey] ?? ucfirst(str_replace('_', ' ', $session->opened_by_type ?? 'cashier')).' #'.$session->opened_by }}</div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">{{ optional($session->opened_at)->format('d M Y h:i A') ?? '-' }}</td>
                                <td class="px-3 py-3 text-right">{{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->opening_cash) }}</td>
                                <td class="px-3 py-3 text-right">{{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->sales_total) }}</td>
                                <td class="px-3 py-3 text-right">@if($session->can_view_finance){{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->cash_sales_total) }}@else<span class="text-amber-700">Pending review</span>@endif</td>
                                <td class="px-3 py-3 text-right">@if($session->can_view_finance){{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->cash_in) }}@else<span class="text-amber-700">Pending review</span>@endif</td>
                                <td class="px-3 py-3 text-right">@if($session->can_view_finance){{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->cash_out) }}@else<span class="text-amber-700">Pending review</span>@endif</td>
                                <td class="px-3 py-3 text-right">@if($session->can_view_finance){{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->refund_total) }}@else<span class="text-amber-700">Pending review</span>@endif</td>
                                <td class="px-3 py-3 text-right font-bold">@if($session->can_view_finance){{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->expected_cash) }}@else<span class="text-amber-700">Pending review</span>@endif</td>
                                <td class="px-3 py-3 text-right font-bold">{{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($session->closing_cash) }}</td>
                                <td class="px-3 py-3 text-right font-black">@if($session->can_view_finance)<span class="{{ $difference < 0 ? 'text-red-700' : ($difference > 0 ? 'text-amber-700' : 'text-green-700') }}">{{ \App\StorePanel\Helpers\storeConfigHelper::formatAmount($difference) }}</span>@else<span class="text-amber-700">Pending review</span>@endif</td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex px-2 py-1 text-xs font-black {{ $session->status === 'open' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">{{ strtoupper($session->status) }}</span>
                                    @if($session->closed_at)
                                        <div class="mt-1 whitespace-nowrap text-xs text-gray-500">{{ optional($session->closed_at)->format('d M Y h:i A') }}</div>
                                        @if($session->closed_by)
                                            <div class="text-xs text-gray-500">{{ $actorMaps[$closeKey] ?? ('Cashier #'.$session->closed_by) }}</div>
                                        @endif
                                    @endif
                                    @if($session->closing_note)
                                        <div class="mt-1 max-w-[220px] text-xs text-gray-500">{{ $session->closing_note }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('store-panel.pos-register-flow.report', $session) }}" class="font-black text-teal-700">View</a>
                                    <a href="{{ route('store-panel.pos-register-flow.report.print', $session) }}" target="_blank" class="ml-2 font-black text-slate-700">Print</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="14" class="px-4 py-10 text-center text-gray-500">No register session found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-200 p-4">{{ $sessions->links() }}</div>
        </div>
    </div>
</div>
@endsection
