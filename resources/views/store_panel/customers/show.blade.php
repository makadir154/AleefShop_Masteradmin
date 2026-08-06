@extends('store-panel::layouts.app')

@section('content')
    @php
        $money = function ($value, $currency = null) {
            $amount = number_format((float) ($value ?? 0), 2);
            return $currency ? strtoupper($currency) . ' ' . $amount : $amount;
        };

        $num = fn ($value, $decimals = 2) => number_format((float) ($value ?? 0), $decimals);

        $dateTimeValue = function ($value) {
            if (!$value) return '-';

            try {
                return \Carbon\Carbon::parse($value)->format('Y-m-d H:i');
            } catch (\Throwable $e) {
                return '-';
            }
        };

        $isActive = in_array($customer->status, [1, '1', true, 'active'], true);
        $statusClass = $isActive ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700';

        $currencyWallets = collect();
        $currencyPreference = null;

        if (\Illuminate\Support\Facades\Schema::hasTable('customer_currency_wallets')) {
            $currencyWallets = \Illuminate\Support\Facades\DB::table('customer_currency_wallets')
                ->where('customer_id', $customer->id)
                ->orderBy('currency_code')
                ->get();
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('customer_currency_preferences')) {
            $currencyPreference = \Illuminate\Support\Facades\DB::table('customer_currency_preferences')
                ->where('customer_id', $customer->id)
                ->first();
        }

        $fullName = trim(($customer->f_name ?? '') . ' ' . ($customer->l_name ?? ''));
        $displayName = $fullName !== '' ? $fullName : ($customer->name ?? 'Customer');
    @endphp

    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">{{ $displayName }}</h1>
                    <p class="text-gray-500">
                        Code: <span class="font-mono">{{ $customer->code }}</span>
                        @if ($customer->phone) • {{ $customer->phone }} @endif
                        @if ($customer->email) • {{ $customer->email }} @endif
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('store-panel.customers.index') }}"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-gray-900 bg-white border-2 border-gray-200 hover:bg-gray-50">
                        ← Back
                    </a>

                    <a href="{{ route('store-panel.customers.edit', $customer) }}"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-gray-900 bg-white border-2 border-gray-900 hover:bg-gray-50">
                        Edit
                    </a>

                    <a target="_blank" href="{{ route('store-panel.customers.ledger.print', [$customer->id] + request()->query()) }}"
                        id="printBtn"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800">
                        Print Ledger
                    </a>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row gap-6">
                    <div class="w-full lg:w-[240px] shrink-0">
                        @if ($customer->image)
                            <img src="{{ asset($customer->image) }}"
                                class="w-full h-[220px] object-cover border-2 border-gray-200 bg-white"
                                alt="{{ $displayName }}">
                        @else
                            <div class="w-full h-[220px] border-2 border-gray-200 bg-gray-50 flex items-center justify-center text-gray-500">
                                No Image
                            </div>
                        @endif
                    </div>

                    <div class="flex-1">
                        <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                            <div>
                                <div class="text-2xl font-bold text-gray-900">{{ $displayName }}</div>
                                <div class="text-sm text-gray-500 mt-1">
                                    {{ $customer->f_name ?: '-' }} {{ $customer->l_name ?: '' }}
                                </div>

                                <div class="text-sm text-gray-500 font-mono mt-1">
                                    User ID: #{{ $customer->id }}
                                    • Zone ID: {{ $customer->zone_id ?: '-' }}
                                    • Ref: {{ $customer->ref_code ?: '-' }}
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <span class="inline-flex items-center px-3 h-9 text-sm font-semibold {{ $statusClass }}">
                                    {{ $isActive ? 'Active' : 'Inactive' }}
                                </span>

                                @if ($customer->is_from_pos)
                                    <span class="inline-flex items-center px-3 h-9 text-sm font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                        From POS
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Phone</div>
                                <div class="font-semibold text-gray-900">{{ $customer->phone ?: '-' }}</div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Email</div>
                                <div class="font-semibold text-gray-900 break-all">{{ $customer->email ?: '-' }}</div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Type</div>
                                <div class="font-semibold text-gray-900">{{ ucfirst($customer->type ?? 'both') }}</div>
                            </div>

                            <div class="border-2 border-gray-200 p-4">
                                <div class="text-xs text-gray-500">Preferred Currency</div>
                                <div class="font-semibold text-gray-900 font-mono">
                                    {{ $currencyPreference->currency_code ?? '-' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-5">
                <div class="border-2 border-gray-200 bg-white p-4">
                    <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Opening Balance</div>
                    <div class="text-2xl font-bold mt-2 font-mono">{{ $money($customer->opening_balance) }}</div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-4">
                    <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Wallet Balance</div>
                    <div class="text-2xl font-bold mt-2 font-mono">{{ $money($customer->wallet_balance) }}</div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-4">
                    <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Loyalty Point</div>
                    <div class="text-2xl font-bold mt-2 font-mono">{{ $num($customer->loyalty_point, 3) }}</div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-4">
                    <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Order Count</div>
                    <div class="text-2xl font-bold mt-2 font-mono">{{ $customer->order_count ?? 0 }}</div>
                </div>

                <div class="border-2 border-gray-200 bg-white p-4">
                    <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Available Balance</div>
                    <div class="text-2xl font-bold mt-2 font-mono">{{ $money(($customer->opening_balance ?? 0) + ($customer->wallet_balance ?? 0)) }}</div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Verification & Account</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Phone Verified</div>
                            <div class="font-semibold">{{ $customer->is_phone_verified ? 'Yes' : 'No' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Email Verified</div>
                            <div class="font-semibold">{{ $customer->is_email_verified ? 'Yes' : 'No' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Email Verified At</div>
                            <div class="font-semibold font-mono">{{ $dateTimeValue($customer->email_verified_at) }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Default Customer</div>
                            <div class="font-semibold">{{ $customer->is_default ? 'Yes' : 'No' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Login Medium</div>
                            <div class="font-semibold">{{ $customer->login_medium ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Language</div>
                            <div class="font-semibold">{{ $customer->current_language_key ?: '-' }}</div>
                        </div>
                    </div>
                </div>

                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Referral, Pro & Affiliate</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Ref Code</div>
                            <div class="font-semibold font-mono">{{ $customer->ref_code ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Ref By</div>
                            <div class="font-semibold font-mono">{{ $customer->ref_by ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Pro Activated At</div>
                            <div class="font-semibold font-mono">{{ $dateTimeValue($customer->pro_activated_at) }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Pro Account Coin</div>
                            <div class="font-semibold font-mono">{{ $customer->pro_account_coin ?? 0 }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Affiliate Requested</div>
                            <div class="font-semibold font-mono">{{ $dateTimeValue($customer->affiliate_requested_at) }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Affiliate Approved</div>
                            <div class="font-semibold font-mono">{{ $dateTimeValue($customer->affiliate_request_approved_at) }}</div>
                        </div>
                    </div>
                </div>

                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Address Information</h3>
                    </div>

                    <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Address Type</div>
                            <div class="font-semibold">{{ $customer->address_type ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Contact Person</div>
                            <div class="font-semibold">{{ $customer->contact_person_name ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Contact Number</div>
                            <div class="font-semibold">{{ $customer->contact_person_number ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Area / City</div>
                            <div class="font-semibold">{{ $customer->area ?: '-' }}{{ $customer->city ? ' • ' . $customer->city : '' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3 md:col-span-2">
                            <div class="text-xs text-gray-500">Full Address</div>
                            <div class="font-semibold whitespace-pre-line">{{ $customer->address ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Floor / Road / House</div>
                            <div class="font-semibold">{{ $customer->floor ?: '-' }} / {{ $customer->road ?: '-' }} / {{ $customer->house ?: '-' }}</div>
                        </div>

                        <div class="border border-gray-200 p-3">
                            <div class="text-xs text-gray-500">Lat / Long</div>
                            <div class="font-semibold font-mono">{{ $customer->latitude ?: '-' }} / {{ $customer->longitude ?: '-' }}</div>
                        </div>
                    </div>
                </div>

                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-5 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Currency Wallets</h3>
                    </div>

                    <div class="p-5">
                        @if ($currencyWallets->count())
                            <div class="border border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-100 text-gray-900">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Currency</th>
                                            <th class="px-3 py-2 text-right">Balance</th>
                                            <th class="px-3 py-2 text-right">Pending</th>
                                            <th class="px-3 py-2 text-right">Reserved</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        @foreach ($currencyWallets as $wallet)
                                            <tr>
                                                <td class="px-3 py-2 font-mono">{{ $wallet->currency_code }}</td>
                                                <td class="px-3 py-2 text-right font-mono">{{ $num($wallet->balance, 6) }}</td>
                                                <td class="px-3 py-2 text-right font-mono">{{ $num($wallet->pending_balance, 6) }}</td>
                                                <td class="px-3 py-2 text-right font-mono">{{ $num($wallet->reserved_balance, 6) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-sm text-gray-500 border border-gray-200 p-4">
                                No currency wallet found.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                        <div>
                            <h3 class="text-xl font-bold text-gray-900">Customer Ledger</h3>
                            <p class="text-sm text-gray-500">Opening due, credit sales, payments, returns and running balance.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 w-full lg:w-auto">
                            <div>
                                <label class="block text-sm font-medium mb-2">From</label>
                                <input id="fromDate" type="date" value="{{ $fromDate->format('Y-m-d') }}"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">To</label>
                                <input id="toDate" type="date" value="{{ $toDate->format('Y-m-d') }}"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-2">Per Page</label>
                                <select id="perPage"
                                    class="w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                    @foreach ([10, 20, 30, 40, 50, 100] as $n)
                                        <option value="{{ $n }}" @selected($n == 20)>{{ $n }} / page</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="flex items-end">
                                <button id="applyBtn"
                                    class="w-full h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800">
                                    Apply
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-6 grid gap-4 md:grid-cols-2 lg:grid-cols-4 border-b border-gray-200">
                    <div class="border-2 border-gray-200 p-4">
                        <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Opening Due</div>
                        <div class="text-2xl font-bold mt-2 font-mono" id="sumOpening">0.00</div>
                    </div>

                    <div class="border-2 border-gray-200 p-4">
                        <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Debit (Sales)</div>
                        <div class="text-2xl font-bold mt-2 font-mono" id="sumDebit">0.00</div>
                    </div>

                    <div class="border-2 border-gray-200 p-4">
                        <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Credit (Payments/Returns)</div>
                        <div class="text-2xl font-bold mt-2 font-mono" id="sumCredit">0.00</div>
                    </div>

                    <div class="border-2 border-gray-200 p-4">
                        <div class="text-xs font-bold text-gray-500 uppercase tracking-wider">Closing Due</div>
                        <div class="text-2xl font-bold mt-2 font-mono" id="sumClosing">0.00</div>
                    </div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold whitespace-nowrap">Date</th>
                                    <th class="px-4 py-3 font-bold whitespace-nowrap">Particulars</th>
                                    <th class="px-4 py-3 font-bold whitespace-nowrap">Ref</th>
                                    <th class="px-4 py-3 font-bold text-right whitespace-nowrap">Debit</th>
                                    <th class="px-4 py-3 font-bold text-right whitespace-nowrap">Credit</th>
                                    <th class="px-4 py-3 font-bold text-right whitespace-nowrap">Balance</th>
                                </tr>
                            </thead>

                            <tbody id="ledgerTbody" class="divide-y divide-gray-200">
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">Loading...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="text-sm text-gray-500" id="ledgerTotalText">Loading...</div>
                        <div id="ledgerPaginationWrap"></div>
                    </div>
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

            function money(n) {
                n = parseFloat(n || 0);

                return n.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";

                const $t = $(`
                    <div class="${base} ${color} flex items-center justify-between gap-3">
                        <div>${msg}</div>
                        <button type="button" class="text-gray-500 hover:text-gray-900">✕</button>
                    </div>
                `);

                $t.find("button").on("click", () => $t.remove());
                $c.append($t);

                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            let currentPage = 1;
            let req = null;

            function setLoading() {
                $("#ledgerTbody").html(`
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">Loading...</td>
                    </tr>
                `);
            }

            function emptyLedger() {
                $("#ledgerTbody").html(`
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">No ledger data found.</td>
                    </tr>
                `);
            }

            function updatePrintUrl(from, to) {
                const url = new URL($("#printBtn").attr("href"), window.location.origin);

                if (from) {
                    url.searchParams.set("from_date", from);
                } else {
                    url.searchParams.delete("from_date");
                }

                if (to) {
                    url.searchParams.set("to_date", to);
                } else {
                    url.searchParams.delete("to_date");
                }

                $("#printBtn").attr("href", url.pathname + url.search);
            }

            function loadLedger(page = 1) {
                currentPage = page;

                if (req) {
                    req.abort();
                }

                const from = $("#fromDate").val();
                const to = $("#toDate").val();
                const perPage = parseInt($("#perPage").val(), 10) || 20;

                if (from && to && from > to) {
                    toast("From date cannot be greater than To date.", "error");
                    return;
                }

                setLoading();

                req = $.get("{{ route('store-panel.customers.ledger.fetch', $customer) }}", {
                    page: currentPage,
                    per_page: perPage,
                    from_date: from,
                    to_date: to
                });

                req.done(function(res) {
                    if (!res || !res.ok) {
                        toast("Failed to load ledger.", "error");
                        emptyLedger();
                        return;
                    }

                    if (!res.rows_html || parseInt(res.total || 0, 10) === 0) {
                        emptyLedger();
                    } else {
                        $("#ledgerTbody").html(res.rows_html);
                    }

                    $("#ledgerPaginationWrap").html(res.pagination_html || "");
                    $("#ledgerTotalText").text(`${res.total || 0} rows found`);

                    $("#sumOpening").text(money(res.opening));
                    $("#sumDebit").text(money(res.debit));
                    $("#sumCredit").text(money(res.credit));
                    $("#sumClosing").text(money(res.closing));

                    updatePrintUrl(from, to);
                });

                req.fail(function(xhr, status) {
                    if (status === "abort") return;

                    toast("Failed to load ledger.", "error");
                    emptyLedger();
                });
            }

            loadLedger(1);

            $("#applyBtn").on("click", function(e) {
                e.preventDefault();
                loadLedger(1);
            });

            $("#fromDate, #toDate, #perPage").on("change", function() {
                loadLedger(1);
            });

            $(document).on("keydown", "#fromDate, #toDate", function(e) {
                if (e.key === "Enter") {
                    e.preventDefault();
                    loadLedger(1);
                }
            });

            $(document).on("click", "[data-ledger-page]", function(e) {
                e.preventDefault();

                const p = parseInt($(this).attr("data-ledger-page"), 10);

                if (!isNaN(p) && p > 0) {
                    loadLedger(p);
                }
            });
        })();
    </script>
@endpush
