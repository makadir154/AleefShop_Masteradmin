@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8 bg-gray-50">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="max-w-7xl mx-auto space-y-5">

            {{-- Header --}}
            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <div class="flex items-center gap-2 text-sm text-gray-500">
                        <span>Supplier</span>
                        <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-bold rounded-full
                            {{ $supplier->is_active ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                            {{ $supplier->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <h1 class="text-2xl lg:text-3xl font-bold tracking-tight text-gray-900 mt-1">{{ $supplier->name }}</h1>

                    <div class="text-sm text-gray-500 mt-1 font-mono">
                        {{ $supplier->code }}
                        @if ($supplier->phone)
                            • {{ $supplier->phone }}
                        @endif
                        @if ($supplier->email)
                            • {{ $supplier->email }}
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('store-panel.suppliers.index') }}"
                       class="inline-flex items-center justify-center h-10 px-4 rounded-xl font-semibold text-gray-700 bg-white hover:bg-gray-100">
                        ← Suppliers
                    </a>

                    <a target="_blank" id="printBtn"
                       href="{{ route('store-panel.suppliers.ledger.print', $supplier) }}?from_date={{ $fromDate->format('Y-m-d') }}&to_date={{ $toDate->format('Y-m-d') }}"
                       class="inline-flex items-center justify-center h-10 px-4 rounded-xl font-semibold text-gray-900 bg-white hover:bg-gray-100">
                        Print Statement
                    </a>

                    <a href="{{ route('store-panel.suppliers.edit', $supplier) }}"
                       class="inline-flex items-center justify-center h-10 px-4 rounded-xl font-semibold text-white bg-green-700 hover:bg-green-800">
                        Edit
                    </a>
                </div>
            </div>

            {{-- Filters --}}
            <div class="bg-white rounded-2xl p-4">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">From Date</label>
                        <input id="fromDate" type="date" value="{{ $fromDate->format('Y-m-d') }}"
                               class="w-full h-10 px-3 rounded-xl bg-gray-50 focus:ring-2 focus:ring-gray-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">To Date</label>
                        <input id="toDate" type="date" value="{{ $toDate->format('Y-m-d') }}"
                               class="w-full h-10 px-3 rounded-xl bg-gray-50 focus:ring-2 focus:ring-gray-900 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1.5">Per Page</label>
                        <select id="perPage"
                                class="w-full h-10 px-3 rounded-xl bg-gray-50 focus:ring-2 focus:ring-gray-900 focus:outline-none">
                            @foreach ([10, 20, 30, 50, 100] as $n)
                                <option value="{{ $n }}" @selected($n === 20)>{{ $n }} / page</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button id="applyBtn"
                                class="w-full h-10 px-4 rounded-xl font-semibold text-white bg-green-700 hover:bg-green-800">
                            Apply
                        </button>
                    </div>
                </div>
            </div>

            {{-- Summary Cards --}}
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                <div class="p-5 rounded-2xl bg-white">
                    <div class="text-sm text-gray-500">Opening Balance</div>
                    <div class="text-2xl font-bold mt-2 font-mono" id="sumOpening">—</div>
                </div>
                <div class="p-5 rounded-2xl bg-white">
                    <div class="text-sm text-gray-500">Total Debit</div>
                    <div class="text-2xl font-bold mt-2 font-mono text-green-700" id="sumDebit">—</div>
                </div>
                <div class="p-5 rounded-2xl bg-white">
                    <div class="text-sm text-gray-500">Total Credit</div>
                    <div class="text-2xl font-bold mt-2 font-mono text-blue-700" id="sumCredit">—</div>
                </div>
                <div class="p-5 rounded-2xl bg-white">
                    <div class="text-sm text-gray-500">Closing Balance</div>
                    <div class="text-2xl font-bold mt-2 font-mono" id="sumClosing">—</div>
                </div>
            </div>

            {{-- Ledger Table --}}
            <div class="bg-white rounded-2xl overflow-hidden">
                <div class="p-5 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold">Supplier Statement</h3>
                    </div>
                    <div class="text-sm text-gray-300" id="totalText">Loading...</div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-100 text-gray-900">
                            <tr>
                                <th class="px-4 py-3 font-bold w-[120px]">Date</th>
                                <th class="px-4 py-3 font-bold w-[150px]">Type</th>
                                <th class="px-4 py-3 font-bold w-[160px]">Reference</th>
                                <th class="px-4 py-3 font-bold">Note</th>
                                <th class="px-4 py-3 font-bold text-right w-[130px]">Debit</th>
                                <th class="px-4 py-3 font-bold text-right w-[130px]">Credit</th>
                                <th class="px-4 py-3 font-bold text-right w-[150px]">Balance</th>
                            </tr>
                        </thead>

                        <tbody id="ledgerTbody" class="divide-y divide-gray-100">
                            {{-- AJAX rows --}}
                        </tbody>
                    </table>
                </div>

                <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="text-sm text-gray-500" id="rangeText"></div>
                    <div id="paginationWrap"></div>
                </div>
            </div>

        </div>
    </div>
@endsection

@push('script')
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            let req = null,
                currentPage = 1;

            function nf(n) {
                n = parseFloat(n || 0);
                return n.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function load(page = 1) {
                currentPage = page;
                if (req) req.abort();

                const from = $("#fromDate").val();
                const to = $("#toDate").val();
                const per = parseInt($("#perPage").val(), 10) || 20;

                $("#ledgerTbody").html(
                    `<tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>`);

                const printUrl =
                    `{{ route('store-panel.suppliers.ledger.print', $supplier) }}?from_date=${encodeURIComponent(from)}&to_date=${encodeURIComponent(to)}`;
                $("#printBtn").attr("href", printUrl);

                req = $.get(`{{ route('store-panel.suppliers.ledger.fetch', $supplier) }}`, {
                    page: currentPage,
                    per_page: per,
                    from_date: from,
                    to_date: to,
                }).done(res => {
                    if (!res.ok) return;

                    $("#ledgerTbody").html(res.rows_html);
                    $("#paginationWrap").html(res.pagination_html);
                    $("#totalText").text(`${res.total} rows`);

                    $("#sumOpening").text(nf(res.summary.opening));
                    $("#sumDebit").text(nf(res.summary.debit));
                    $("#sumCredit").text(nf(res.summary.credit));
                    $("#sumClosing").text(nf(res.summary.closing));

                    $("#rangeText").text(`Period: ${from} to ${to}`);
                }).fail(() => {
                    $("#ledgerTbody").html(
                        `<tr><td colspan="7" class="px-4 py-8 text-center text-red-600">Failed to load</td></tr>`
                    );
                });
            }

            load(1);

            $("#applyBtn").on("click", function(e) {
                e.preventDefault();
                load(1);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) load(p);
            });
        })();
    </script>
@endpush
