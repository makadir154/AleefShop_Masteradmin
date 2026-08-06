@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Supplier Payments</h1>
                    <p class="text-gray-500">Pay suppliers against their total bill (Opening + Purchases).</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">

                {{-- Left: form --}}
                <div class="lg:col-span-1 space-y-6">
                    <div class="border-2 border-gray-200 bg-white h-full">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold flex items-center gap-2">💳 Record Payment</h3>
                            <div class="text-sm text-gray-600 mt-1">
                                Bill: <span class="font-mono font-bold" id="sumBill">0.00</span>
                                <span class="text-gray-300 mx-2">|</span>
                                Paid: <span class="font-mono font-bold" id="sumPaid">0.00</span>
                                <span class="text-gray-300 mx-2">|</span>
                                Balance: <span class="font-mono font-bold" id="sumBalance">0.00</span>
                            </div>
                        </div>

                        <form id="payForm" class="p-6 space-y-4">
                            <input type="hidden" id="pay_id" value="">

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Supplier</label>
                                <select id="supplier_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" disabled selected>Select supplier</option>
                                    @foreach ($suppliers as $s)
                                        <option value="{{ $s->id }}" @selected((string) $selectedSupplierId === (string) $s->id)>
                                            {{ $s->name }} ({{ $s->code }})
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="supplier_id"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Payment Date</label>
                                <input id="payment_date" type="date" value="{{ date('Y-m-d') }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="payment_date"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Amount</label>
                                <input id="amount" type="number" step="0.01" placeholder="0.00"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="amount"></p>
                            </div>

                            {{-- ✅ NEW: Payment Method --}}
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Payment Method</label>
                                <select id="payment_method_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" disabled selected>Select payment method</option>
                                    @foreach (\App\Models\PaymentMethod::where('is_active', 1)->orderBy('name')->get(['id', 'name']) as $pm)
                                        <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                                    @endforeach
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="payment_method_id"></p>
                            </div>

                            {{-- ✅ NEW: Account --}}
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Account</label>
                                <select id="account_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" disabled selected>Select account</option>
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="account_id"></p>
                                <div class="text-[11px] text-gray-500">Accounts load based on selected payment method.</div>
                            </div>
                            
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Reference</label>
                                <input id="reference" type="text" placeholder="TRX / Cheque No / Ref..."
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="reference"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Notes</label>
                                <input id="notes" type="text" placeholder="Optional remarks..."
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="notes"></p>
                            </div>

                            <div class="grid grid-cols-2 gap-3 pt-2">
                                <button id="btnSave"
                                    class="w-full h-10 bg-green-900 text-white font-medium hover:bg-gray-800 transition-colors flex items-center justify-center">
                                    + Save Payment
                                </button>
                                <button type="button" id="btnReset"
                                    class="w-full h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium">
                                    Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Right: list --}}
                <div class="lg:col-span-2 space-y-6">
                    <div class="border-2 border-gray-200 bg-white h-full">
                        <div class="p-6 border-b border-gray-200 flex items-center justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-bold">Payment History</h3>
                                <div class="text-sm text-gray-600 mt-1">
                                    Filter supplier: <span class="font-mono" id="filterSupplierText">All</span>
                                </div>
                            </div>

                            <div class="relative w-56">
                                <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                                <input id="searchInput" type="text" placeholder="Search..."
                                    class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                            </div>
                        </div>

                        <div class="p-6">
                            <div class="border-2 border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-gray-100 text-gray-900">
                                        <tr>
                                            <th class="px-4 py-3 font-bold">Date</th>
                                            <th class="px-4 py-3 font-bold">Supplier</th>
                                            <th class="px-4 py-3 font-bold">Payment No</th>
                                            <th class="px-4 py-3 font-bold">Account</th>
                                            <th class="px-4 py-3 font-bold text-right">Amount</th>
                                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="payTbody" class="divide-y divide-gray-200"></tbody>
                                </table>
                            </div>

                            <div class="mt-4 flex items-center justify-between">
                                <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                                <div id="paginationWrap"></div>
                            </div>
                        </div>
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

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function confirmToast(message, onYes) {
                const $c = $("#toastContainer");
                const $t = $(`
            <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow">
                <div class="font-semibold text-gray-900 mb-1">Confirm</div>
                <div class="text-gray-700 mb-3">${message}</div>
                <div class="flex gap-2 justify-end">
                    <button class="px-3 h-9 border-2 border-gray-200 hover:bg-gray-50">Cancel</button>
                    <button class="px-3 h-9 bg-green-900 text-white hover:bg-gray-800">Yes, Delete</button>
                </div>
            </div>
        `);
                $t.find("button").eq(0).on("click", () => $t.remove());
                $t.find("button").eq(1).on("click", () => {
                    $t.remove();
                    onYes && onYes();
                });
                $c.append($t);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
                });
            }

            function fmtMoney(n) {
                const x = parseFloat(n || 0);
                return x.toFixed(2);
            }

            let currentPage = 1,
                currentQ = "",
                currentSupplier = $("#supplier_id").val() || "",
                req = null;

            function setSummary(s) {
                $("#sumBill").text(fmtMoney(s?.bill));
                $("#sumPaid").text(fmtMoney(s?.paid));
                const bal = parseFloat(s?.balance || 0);
                const $b = $("#sumBalance");
                $b.text(fmtMoney(bal));
                $b.toggleClass("text-red-600", bal > 0).toggleClass("text-green-600", bal <= 0);
            }

            // ✅ NEW: load accounts by payment method
            function loadAccounts(methodId, selectedAccountId = null) {
                if (!methodId) {
                    $("#account_id").html(`<option value="" disabled selected>Select account</option>`);
                    return;
                }

                $.get("{{ route('store-panel.supplier_payments.accounts') }}", {
                        payment_method_id: methodId
                    })
                    .done(res => {
                        if (!res.ok) return;

                        let html = `<option value="" disabled selected>Select account</option>`;
                        (res.items || []).forEach(a => {
                            const extra = [a.provider, a.account_no].filter(Boolean).join(" • ");
                            html +=
                                `<option value="${a.id}">${a.name}${extra ? " • " + extra : ""}</option>`;
                        });

                        $("#account_id").html(html);

                        if (selectedAccountId) {
                            $("#account_id").val(String(selectedAccountId));
                        }
                    });
            }

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#payTbody").html(
                    `<tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`);

                req = $.get("{{ route('store-panel.supplier_payments.fetch') }}", {
                        page: currentPage,
                        q: currentQ,
                        supplier_id: currentSupplier
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load payments", "error");
                        $("#payTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                        setSummary(res.summary);

                        const supplierText = $("#supplier_id option:selected").text() || "All";
                        $("#filterSupplierText").text(currentSupplier ? supplierText : "All");
                    })
                    .fail(() => toast("Failed to load payments", "error"));
            }

            function resetForm() {
                $("#pay_id").val("");
                $("#payment_date").val("{{ date('Y-m-d') }}");
                $("#amount").val("");

                $("#payment_method_id").val("");
                $("#account_id").html(`<option value="" disabled selected>Select account</option>`);

                $("#method").val("cash");
                $("#reference").val("");
                $("#notes").val("");
                $("#btnSave").text("+ Save Payment");
                clearErrors();
            }

            $("#btnReset").on("click", resetForm);

            $("#supplier_id").on("change", function() {
                currentSupplier = $(this).val() || "";
                loadList(1);
            });

            // ✅ payment method change => accounts load
            $("#payment_method_id").on("change", function() {
                loadAccounts($(this).val());
            });

            // initial
            loadList(1);

            let t = null;
            $("#searchInput").on("input", function() {
                clearTimeout(t);
                t = setTimeout(() => {
                    currentQ = $(this).val().trim();
                    loadList(1);
                }, 300);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) loadList(p);
            });

            function getPayload() {
                return {
                    supplier_id: $("#supplier_id").val(),
                    payment_date: $("#payment_date").val(),
                    amount: $("#amount").val(),
                    payment_method_id: $("#payment_method_id").val(),
                    account_id: $("#account_id").val(),
                    reference: $("#reference").val(),
                    notes: $("#notes").val(),
                };
            }

            $("#payForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                // ✅ front validation
                if (!$("#payment_method_id").val()) {
                    showErrors({
                        payment_method_id: ["Please select payment method."]
                    });
                    toast("Select payment method", "error");
                    return;
                }
                if (!$("#account_id").val()) {
                    showErrors({
                        account_id: ["Please select account."]
                    });
                    toast("Select account", "error");
                    return;
                }

                const id = $("#pay_id").val();
                const isEdit = !!id;

                const url = isEdit ? `{{ url('/supplier-payments') }}/${id}` :
                    `{{ route('store-panel.supplier_payments.store') }}`;
                const data = isEdit ? {
                    ...getPayload(),
                    _method: "PUT"
                } : getPayload();

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url,
                        method: "POST",
                        data
                    })
                    .done(res => {
                        if (!res.ok) return toast(res.message || "Something went wrong", "error");
                        toast(res.message || (isEdit ? "Updated" : "Saved"));
                        resetForm();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Please fix the errors", "error");
                        } else {
                            toast("Request failed", "error");
                        }
                    })
                    .always(() => {
                        $("#btnSave").prop("disabled", false).removeClass("opacity-60");
                    });
            });

            // ✅ edit (needs rows partial to provide data-payment_method_id + data-account_id)
            $(document).on("click", "[data-edit]", function() {
                clearErrors();

                $("#pay_id").val($(this).data("id"));
                $("#supplier_id").val($(this).data("supplier_id")).trigger("change");

                $("#payment_date").val($(this).data("date"));
                $("#amount").val($(this).data("amount"));

                const pm = $(this).data("payment_method_id") || "";
                const acc = $(this).data("account_id") || "";

                $("#payment_method_id").val(pm);
                loadAccounts(pm, acc);

                $("#method").val($(this).data("method"));
                $("#reference").val($(this).data("reference"));
                $("#notes").val($(this).data("notes"));

                $("#btnSave").text("Update Payment");
                toast("Edit mode enabled");
            });

            // delete
            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const no = $(this).data("no");

                confirmToast(`Delete payment "${no}"?`, function() {
                    $.ajax({
                            url: `{{ url('/supplier-payments') }}/${id}`,
                            method: "POST",
                            data: {
                                _method: "DELETE"
                            }
                        })
                        .done(res => {
                            if (!res.ok) return toast("Delete failed", "error");
                            toast(res.message || "Deleted");
                            loadList(currentPage);
                        })
                        .fail(() => toast("Delete failed", "error"));
                });
            });

        })();
    </script>
@endpush
