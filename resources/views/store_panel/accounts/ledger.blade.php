@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

    <div class="mx-auto space-y-6">

        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Account Ledger</h1>
                <p class="text-gray-500">
                    {{ $account->name }} • {{ $account->account_no ?: '—' }} • {{ $account->provider ?: '—' }}
                </p>
            </div>

            <div class="flex gap-2">
                <a target="_blank"
                   href="{{ route('store-panel.accounts.ledger.print', ['account' => $account->id, 'from_date' => $fromDate->format('Y-m-d'), 'to_date' => $toDate->format('Y-m-d')]) }}"
                   class="inline-flex items-center justify-center h-10 px-6 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50">
                    Print
                </a>
            </div>
        </div>

        {{-- Filters (double row) --}}
        <div class="border-2 border-gray-200 bg-white p-4">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="block text-sm font-medium mb-1">From</label>
                    <input id="fromDate" type="date" value="{{ $fromDate->format('Y-m-d') }}"
                        class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">To</label>
                    <input id="toDate" type="date" value="{{ $toDate->format('Y-m-d') }}"
                        class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Per Page</label>
                    <select id="perPageSelect"
                        class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                        @foreach([20, 30, 50, 100, 200] as $n)
                            <option value="{{ $n }}" @selected($n==20)>{{ $n }} / page</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3 flex justify-end">
                    <button id="btnReset"
                        class="h-10 px-4 border-2 border-gray-200 hover:bg-gray-50 font-medium">
                        Reset
                    </button>
                </div>
            </div>
        </div>

        {{-- Summary --}}
        <div class="grid gap-4 md:grid-cols-3">
            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm text-gray-500">Opening Balance</div>
                <div class="text-3xl font-bold mt-2 font-mono" id="openingTxt">0.00</div>
            </div>
            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm text-gray-500">Closing Balance</div>
                <div class="text-3xl font-bold mt-2 font-mono" id="closingTxt">0.00</div>
            </div>
            <div class="border-2 border-gray-200 p-6 bg-white">
                <div class="text-sm text-gray-500">Rows</div>
                <div class="text-3xl font-bold mt-2 font-mono" id="rowsTxt">0</div>
            </div>
        </div>

        {{-- Table --}}
        <div class="border-2 border-gray-200 bg-white">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-bold">Statement</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b-2 border-gray-200">
                        <tr>
                            <th class="text-left py-3 px-4 font-bold">Date</th>
                            <th class="text-left py-3 px-4 font-bold">Type</th>
                            <th class="text-left py-3 px-4 font-bold">Ref</th>
                            <th class="text-left py-3 px-4 font-bold">Remark</th>
                            <th class="text-right py-3 px-4 font-bold">Debit</th>
                            <th class="text-right py-3 px-4 font-bold">Credit</th>
                            <th class="text-right py-3 px-4 font-bold">Balance</th>
                        </tr>
                    </thead>
                    <tbody id="ledgerTbody"></tbody>
                </table>
            </div>

            <div class="p-4 flex items-center justify-between gap-4">
                <div class="text-sm text-gray-500" id="pageInfo"></div>
                <div id="paginationWrap"></div>
            </div>
        </div>

    </div>
</div>
@endsection

@push('script')
<script>
(function(){
    $.ajaxSetup({
        headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") }
    });

    let req = null, currentPage = 1;
    let currentFrom = $("#fromDate").val() || "";
    let currentTo   = $("#toDate").val() || "";
    let currentPerPage = parseInt($("#perPageSelect").val(), 10) || 20;

    function money(n){
        n = parseFloat(n || 0);
        return n.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    function loadList(page=1){
        currentPage = page;
        if(req) req.abort();

        $("#ledgerTbody").html(`<tr><td colspan="7" class="py-8 px-4 text-center text-gray-500">Loading...</td></tr>`);

        req = $.get("{{ route('store-panel.accounts.ledger.fetch', $account) }}", {
            page: currentPage,
            from_date: currentFrom,
            to_date: currentTo,
            per_page: currentPerPage
        }).done(res=>{
            if(!res.ok) return;

            $("#ledgerTbody").html(res.rows_html);
            $("#paginationWrap").html(res.pagination_html);

            $("#openingTxt").text(money(res.opening_balance));
            $("#closingTxt").text(money(res.closing_balance));
            $("#rowsTxt").text(res.total);

            $("#pageInfo").text(`Page ${res.current_page} of ${res.last_page} • ${res.per_page}/page`);
        });
    }

    loadList(1);

    $("#fromDate").on("change", function(){ currentFrom = $(this).val()||""; loadList(1); });
    $("#toDate").on("change", function(){ currentTo = $(this).val()||""; loadList(1); });
    $("#perPageSelect").on("change", function(){ currentPerPage = parseInt($(this).val(),10)||20; loadList(1); });

    $("#btnReset").on("click", function(){
        const d1 = "{{ now()->startOfMonth()->format('Y-m-d') }}";
        const d2 = "{{ now()->format('Y-m-d') }}";
        $("#fromDate").val(d1);
        $("#toDate").val(d2);
        $("#perPageSelect").val("20");

        currentFrom = d1;
        currentTo = d2;
        currentPerPage = 20;
        loadList(1);
    });

    $(document).on("click", "[data-page]", function(e){
        e.preventDefault();
        const p = parseInt($(this).attr("data-page"),10);
        if(!isNaN(p)) loadList(p);
    });
})();
</script>
@endpush
