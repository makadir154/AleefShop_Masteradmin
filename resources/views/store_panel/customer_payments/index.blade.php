@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Customer Payments</h1>
                    <p class="text-gray-500">
                        Receive payments by specific invoice or random FIFO. Opening balance is also included in due
                        calculation.
                    </p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">

                {{-- Left: form --}}
                <div class="lg:col-span-1 space-y-6">
                    <div class="border-2 border-gray-200 bg-white h-full">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold flex items-center gap-2">🧾 Receive Payment</h3>

                            {{-- Summary --}}
                            <div class="text-sm text-gray-600 mt-2 flex flex-wrap gap-x-3 gap-y-1 items-center">
                                <span>Opening Credit: <span class="font-mono font-bold" id="sumOpening">0.00</span></span>
                                <span class="text-gray-300">|</span>

                                <span>Sale Bill: <span class="font-mono font-bold" id="sumSales">0.00</span></span>
                                <span class="text-gray-300">|</span>

                                <span>Total Bill: <span class="font-mono font-bold" id="sumBill">0.00</span></span>
                                <span class="text-gray-300">|</span>

                                <span>Discount: <span class="font-mono font-bold" id="sumDiscount">0.00</span></span>
                                <span class="text-gray-300">|</span>

                                <span>Payable: <span class="font-mono font-bold" id="sumPayable">0.00</span></span>
                                <span class="text-gray-300">|</span>

                                <span>Paid: <span class="font-mono font-bold" id="sumPaid">0.00</span></span>
                                <span class="text-gray-300">|</span>

                                <span>Due: <span class="font-mono font-bold" id="sumDue">0.00</span></span>
                            </div>

                            <div class="text-xs text-gray-500 mt-2">
                                Invoice mode = pay selected invoice. FIFO mode = pay oldest due first, including opening
                                balance.
                            </div>
                        </div>

                        <form id="payForm" class="p-6 space-y-4">
                            <input type="hidden" id="pay_id" value="">

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Customer</label>
                                <select id="customer_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" disabled selected>Select customer</option>
                                    @foreach ($customers as $c)
                                        <option value="{{ $c->id }}" @selected((string) $selectedCustomerId === (string) $c->id)
                                            data-phone="{{ e($c->phone) }}" data-email="{{ e($c->email) }}"
                                            data-address="{{ e($c->address) }}"
                                            data-opening_balance="{{ (float) ($c->opening_balance ?? 0) }}">
                                            {{ $c->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="customer_id"></p>

                                <div id="customerInfo" class="mt-2 text-xs text-gray-600 hidden">
                                    <div><b>Phone:</b> <span data-ci="phone"></span></div>
                                    <div><b>Email:</b> <span data-ci="email"></span></div>
                                    <div><b>Address:</b> <span data-ci="address"></span></div>
                                    <div><b>Opening Balance:</b> <span data-ci="opening_balance" class="font-mono"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Apply Mode</label>
                                <select id="apply_mode"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="invoice" selected>Specific Invoice</option>
                                    <option value="fifo">Random / FIFO</option>
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="apply_mode"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Sale Invoice</label>
                                <select id="sale_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" disabled selected>Select invoice</option>
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="sale_id"></p>

                                {{-- Invoice details --}}
                                <div class="mt-2 text-xs text-gray-700 hidden border-2 border-gray-200 bg-gray-50 p-3"
                                    id="saleInfo">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>Bill Total: <span class="font-mono font-bold" id="saleBill">0.00</span></div>
                                        <div>Paid: <span class="font-mono font-bold" id="salePaid">0.00</span></div>

                                        <div>Discount: <span class="font-mono font-bold" id="saleDisc">0.00</span></div>
                                        <div>Payable: <span class="font-mono font-bold" id="salePayable">0.00</span></div>

                                        <div class="col-span-2">
                                            Due: <span class="font-mono font-bold" id="saleDue">0.00</span>
                                        </div>
                                    </div>

                                    <div class="text-[11px] text-gray-500 mt-2">
                                        Payable = Bill − Discount. Due = Payable − Paid.
                                    </div>
                                </div>

                                <div class="mt-2 text-xs text-gray-700 hidden border-2 border-gray-200 bg-gray-50 p-3"
                                    id="fifoInfo">
                                    <div class="font-semibold">FIFO Mode Active</div>
                                    <div class="mt-1 text-gray-600">
                                        Payment will be adjusted automatically:
                                        opening balance first, then oldest unpaid invoices.
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Payment Date</label>
                                <input id="payment_date" type="date" value="{{ date('Y-m-d') }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="payment_date"></p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Flat Discount</label>
                                    <input id="discount" type="number" step="0.01" min="0"
                                        placeholder="0.00"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="discount"></p>
                                    <div class="text-[11px] text-gray-500">Discount reduces due first.</div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Paid Amount</label>
                                    <input id="amount" type="number" step="0.01" min="0"
                                        placeholder="0.00"
                                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="amount"></p>
                                    <div class="text-[11px] text-gray-500">Invoice mode auto-fills invoice due.</div>
                                </div>
                            </div>

                            {{-- Quick buttons --}}
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" id="btnFillDue"
                                    class="h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium text-sm">
                                    Fill Due
                                </button>
                                <button type="button" id="btnClearAmount"
                                    class="h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium text-sm">
                                    Clear Paid
                                </button>
                                <button type="button" id="btnClearDiscount"
                                    class="h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium text-sm">
                                    Clear Disc
                                </button>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Payment Method</label>
                                <select id="payment_method_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" disabled selected>Select method</option>
                                    @foreach (\App\Models\PaymentMethod::where('is_active', 1)->orderBy('name')->get(['id', 'name']) as $pm)
                                        <option value="{{ $pm->id }}">{{ $pm->name }}</option>
                                    @endforeach
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="payment_method_id"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Account</label>
                                <select id="account_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" disabled selected>Select account</option>
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="account_id"></p>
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
                                    Filter customer: <span class="font-mono" id="filterCustomerText">All</span>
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
                                            <th class="px-4 py-3 font-bold">Customer</th>
                                            <th class="px-4 py-3 font-bold">Invoice</th>
                                            <th class="px-4 py-3 font-bold">Account</th>
                                            <th class="px-4 py-3 font-bold">Method</th>
                                            <th class="px-4 py-3 font-bold text-right">Paid</th>
                                            <th class="px-4 py-3 font-bold text-right">Discount</th>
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
                    <div>${msg}</div>
                    <button class="text-gray-500 hover:text-gray-900">✕</button>
                </div>`);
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
                return (parseFloat(n || 0)).toFixed(2);
            }

            let currentPage = 1;
            let currentQ = "";
            let currentCustomer = $("#customer_id").val() || "";
            let salesCache = [];
            let req = null;

            function isInvoiceMode() {
                return $("#apply_mode").val() === "invoice";
            }

            function updateCustomerInfo() {
                const id = $("#customer_id").val();
                const $opt = $("#customer_id option:selected");

                if (!id) {
                    $("#customerInfo").addClass("hidden");
                    return;
                }

                $("#customerInfo").removeClass("hidden");
                $('[data-ci="phone"]').text($opt.data("phone") || "-");
                $('[data-ci="email"]').text($opt.data("email") || "-");
                $('[data-ci="address"]').text($opt.data("address") || "-");
                $('[data-ci="opening_balance"]').text(fmtMoney($opt.data("opening_balance") || 0));
            }

            function applyModeUi() {
                if (isInvoiceMode()) {
                    $("#sale_id").prop("disabled", false).removeClass("bg-gray-100");
                    $("#fifoInfo").addClass("hidden");
                } else {
                    $("#sale_id").val("").prop("disabled", true).addClass("bg-gray-100");
                    $("#saleInfo").addClass("hidden");
                    $("#fifoInfo").removeClass("hidden");
                }
            }

            function setSummary(s) {
                const opening = parseFloat(s?.opening || 0);
                const sales = parseFloat(s?.sales || 0);
                const bill = parseFloat(s?.bill || 0);
                const discount = parseFloat(s?.discount || 0);
                const payable = parseFloat(s?.payable || Math.max(0, bill - discount));

                const openingPaid = parseFloat(s?.opening_paid || 0);
                const salePaid = parseFloat(s?.sale_paid || 0);
                const paid = parseFloat(s?.paid || (openingPaid + salePaid));

                const due = parseFloat(s?.due || s?.balance || Math.max(0, payable - paid));

                $("#sumOpening").text(fmtMoney(opening));
                $("#sumSales").text(fmtMoney(sales));
                $("#sumBill").text(fmtMoney(bill));
                $("#sumDiscount").text(fmtMoney(discount));
                $("#sumPayable").text(fmtMoney(payable));
                $("#sumPaid").text(fmtMoney(paid));

                const $due = $("#sumDue");
                $due.text(fmtMoney(due));
                $due.toggleClass("text-red-600", due > 0);
                $due.toggleClass("text-green-600", due <= 0);
            }

            function buildSaleOptions(items) {
                let html = `<option value="" disabled selected>Select invoice</option>`;
                items.forEach(s => {
                    const due = fmtMoney(s.due);
                    const total = fmtMoney(s.total);
                    html +=
                        `<option value="${s.id}">${s.invoice_no} • ${s.sale_date} • Bill ${total} • Due ${due}</option>`;
                });
                $("#sale_id").html(html);
                $("#saleInfo").addClass("hidden");
            }

            function getSelectedSale() {
                const sid = $("#sale_id").val();
                if (!sid) return null;
                return salesCache.find(x => String(x.id) === String(sid)) || null;
            }

            function renderSaleInfo() {
                if (!isInvoiceMode()) {
                    $("#saleInfo").addClass("hidden");
                    return;
                }

                const s = getSelectedSale();
                if (!s) {
                    $("#saleInfo").addClass("hidden");
                    return;
                }

                const bill = parseFloat(s.total || 0);
                const alreadyPaid = parseFloat(s.paid || 0);
                const alreadyDisc = parseFloat(s.discount || 0);

                const extraDisc = parseFloat($("#discount").val() || 0);
                const payNow = parseFloat($("#amount").val() || 0);

                const totalDisc = Math.max(0, alreadyDisc + extraDisc);
                const payable = Math.max(0, bill - totalDisc);
                const remaining = Math.max(0, payable - alreadyPaid);

                let payNowCapped = payNow;
                if (payNowCapped > remaining) {
                    payNowCapped = remaining;
                    $("#amount").val(fmtMoney(payNowCapped));
                }

                const dueAfter = Math.max(0, remaining - payNowCapped);

                $("#saleBill").text(fmtMoney(bill));
                $("#salePaid").text(fmtMoney(alreadyPaid));
                $("#saleDisc").text(fmtMoney(totalDisc));
                $("#salePayable").text(fmtMoney(payable));
                $("#saleDue").text(fmtMoney(dueAfter));

                $("#saleInfo").removeClass("hidden");
            }

            function fillAmountWithDue() {
                if (!isInvoiceMode()) return;

                const s = getSelectedSale();
                if (!s) return;

                const bill = parseFloat(s.total || 0);
                const alreadyPaid = parseFloat(s.paid || 0);
                const alreadyDisc = parseFloat(s.discount || 0);
                const extraDisc = parseFloat($("#discount").val() || 0);

                const payable = Math.max(0, bill - (alreadyDisc + extraDisc));
                const remaining = Math.max(0, payable - alreadyPaid);

                $("#amount").val(fmtMoney(remaining));
                renderSaleInfo();
            }

            function loadSalesForCustomer(selectedSaleId = null) {
                const cid = $("#customer_id").val();
                if (!cid) {
                    salesCache = [];
                    buildSaleOptions([]);
                    return;
                }

                $.get("{{ route('store-panel.customer_payments.sales') }}", {
                    customer_id: cid
                }).done(res => {
                    if (!res.ok) return;
                    salesCache = res.items || [];
                    buildSaleOptions(salesCache);

                    if (selectedSaleId) {
                        $("#sale_id").val(String(selectedSaleId)).trigger("change");
                    }
                });
            }

            function loadAccounts(methodId, selectedAccountId = null) {
                if (!methodId) {
                    $("#account_id").html(`<option value="" disabled selected>Select account</option>`);
                    return;
                }

                $.get("{{ route('store-panel.customer_payments.accounts') }}", {
                    payment_method_id: methodId
                }).done(res => {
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
                    `<tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`
                );

                req = $.get("{{ route('store-panel.customer_payments.fetch') }}", {
                    page: currentPage,
                    q: currentQ,
                    customer_id: currentCustomer
                }).done(res => {
                    if (!res.ok) return toast("Failed to load payments", "error");

                    $("#payTbody").html(res.rows_html);
                    $("#paginationWrap").html(res.pagination_html);
                    $("#totalText").text(`${res.total} total`);
                    setSummary(res.summary);

                    const customerText = $("#customer_id option:selected").text() || "All";
                    $("#filterCustomerText").text(currentCustomer ? customerText : "All");
                }).fail(() => toast("Failed to load payments", "error"));
            }

            function resetForm(keepCustomer = true) {
                const currentCid = keepCustomer ? $("#customer_id").val() : "";

                $("#pay_id").val("");
                $("#apply_mode").val("invoice");
                $("#payment_date").val("{{ date('Y-m-d') }}");
                $("#amount").val("");
                $("#discount").val("");
                $("#payment_method_id").val("");
                $("#account_id").html(`<option value="" disabled selected>Select account</option>`);
                $("#reference").val("");
                $("#notes").val("");
                $("#btnSave").text("+ Save Payment");
                $("#sale_id").val("");
                $("#saleInfo").addClass("hidden");
                $("#fifoInfo").addClass("hidden");
                clearErrors();

                if (!keepCustomer) {
                    $("#customer_id").val("");
                    $("#customerInfo").addClass("hidden");
                    salesCache = [];
                    buildSaleOptions([]);
                } else if (currentCid) {
                    $("#customer_id").val(currentCid);
                }

                applyModeUi();
            }

            $("#btnReset").on("click", function() {
                resetForm(false);
            });

            $("#customer_id").on("change", function() {
                currentCustomer = $(this).val() || "";
                updateCustomerInfo();
                loadSalesForCustomer();
                loadList(1);
            });

            $("#apply_mode").on("change", function() {
                applyModeUi();
                renderSaleInfo();
            });

            $("#sale_id").on("change", function() {
                renderSaleInfo();
                fillAmountWithDue();
            });

            $("#discount, #amount").on("input", function() {
                renderSaleInfo();
            });

            $("#btnFillDue").on("click", fillAmountWithDue);

            $("#btnClearAmount").on("click", function() {
                $("#amount").val("");
                renderSaleInfo();
            });

            $("#btnClearDiscount").on("click", function() {
                $("#discount").val("");
                renderSaleInfo();
            });

            $("#payment_method_id").on("change", function() {
                loadAccounts($(this).val());
            });

            updateCustomerInfo();
            loadSalesForCustomer();
            loadList(1);
            applyModeUi();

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
                    customer_id: $("#customer_id").val(),
                    apply_mode: $("#apply_mode").val(),
                    sale_id: isInvoiceMode() ? $("#sale_id").val() : null,
                    payment_date: $("#payment_date").val(),
                    amount: $("#amount").val(),
                    discount: $("#discount").val(),
                    payment_method_id: $("#payment_method_id").val(),
                    account_id: $("#account_id").val(),
                    reference: $("#reference").val(),
                    notes: $("#notes").val(),
                };
            }

            $("#payForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                if (!$("#customer_id").val()) {
                    showErrors({
                        customer_id: ["Please select customer."]
                    });
                    toast("Select customer", "error");
                    return;
                }

                if (isInvoiceMode()) {
                    const s = getSelectedSale();
                    if (!s) {
                        showErrors({
                            sale_id: ["Please select an invoice."]
                        });
                        toast("Select invoice", "error");
                        return;
                    }
                }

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

                const amt = parseFloat($("#amount").val() || 0);
                const disc = parseFloat($("#discount").val() || 0);
                if (amt <= 0 && disc <= 0) {
                    showErrors({
                        amount: ["Amount or discount required."]
                    });
                    toast("Enter amount or discount", "error");
                    return;
                }

                renderSaleInfo();

                const id = $("#pay_id").val();
                const isEdit = !!id;

                const url = isEdit ? `{{ url('/customer-payments') }}/${id}` :
                    `{{ route('store-panel.customer_payments.store') }}`;
                const data = isEdit ? {
                    ...getPayload(),
                    _method: "PUT"
                } : getPayload();

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                    url,
                    method: "POST",
                    data
                }).done(res => {
                    if (!res.ok) return toast(res.message || "Something went wrong", "error");

                    toast(res.message || (isEdit ? "Updated" : "Saved"));

                    if (res.print_url) window.open(res.print_url, "_blank");

                    resetForm(true);
                    loadSalesForCustomer();
                    loadList(currentPage);
                }).fail(xhr => {
                    if (xhr.status === 422) {
                        showErrors(xhr.responseJSON.errors || {});
                        toast(xhr.responseJSON.message || "Please fix the errors", "error");
                    } else {
                        toast("Request failed", "error");
                    }
                }).always(() => {
                    $("#btnSave").prop("disabled", false).removeClass("opacity-60");
                });
            });

            $(document).on("click", "[data-edit]", function() {
                clearErrors();

                const id = $(this).data("id");
                const customerId = $(this).data("customer_id");
                const saleId = $(this).data("sale_id");
                const applyMode = $(this).data("apply_mode") || "invoice";
                const pm = $(this).data("payment_method_id");
                const acc = $(this).data("account_id");

                $("#pay_id").val(id);
                $("#customer_id").val(customerId).trigger("change");

                setTimeout(() => {
                    $("#apply_mode").val(applyMode).trigger("change");

                    if (applyMode === "invoice" && saleId) {
                        $("#sale_id").val(String(saleId)).trigger("change");
                    }
                }, 250);

                $("#payment_date").val($(this).data("date"));
                $("#amount").val($(this).data("amount"));
                $("#discount").val($(this).data("discount"));

                $("#payment_method_id").val(pm);
                loadAccounts(pm, acc);

                $("#reference").val($(this).data("reference"));
                $("#notes").val($(this).data("notes"));
                $("#btnSave").text("Update Payment");

                toast("Edit mode enabled");
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const no = $(this).data("no");

                confirmToast(`Delete payment "${no}"?`, function() {
                    $.ajax({
                        url: `{{ url('/customer-payments') }}/${id}`,
                        method: "POST",
                        data: {
                            _method: "DELETE"
                        }
                    }).done(res => {
                        if (!res.ok) return toast("Delete failed", "error");

                        toast(res.message || "Deleted");
                        loadSalesForCustomer();
                        loadList(currentPage);
                    }).fail(() => toast("Delete failed", "error"));
                });
            });

            $(document).on("click", "[data-print]", function() {
                const url = $(this).data("print");
                if (url) window.open(url, "_blank");
            });
        })();
    </script>
@endpush
