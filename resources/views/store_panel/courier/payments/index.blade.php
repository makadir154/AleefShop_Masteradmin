@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Courier Payments</h1>
                    <p class="text-gray-500">Receive courier charge by selected shipment or FIFO oldest due shipment.</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-bold">💳 Receive Payment</h3>
                        <div class="text-sm text-gray-600 mt-2 flex flex-wrap gap-x-3 gap-y-1 items-center">
                            <span>Shipments: <span class="font-mono font-bold" id="sumShipments">0</span></span>
                            <span class="text-gray-300">|</span>
                            <span>Bill: <span class="font-mono font-bold" id="sumBill">0.00</span></span>
                            <span class="text-gray-300">|</span>
                            <span>Discount: <span class="font-mono font-bold" id="sumDiscount">0.00</span></span>
                            <span class="text-gray-300">|</span>
                            <span>Paid: <span class="font-mono font-bold" id="sumPaid">0.00</span></span>
                            <span class="text-gray-300">|</span>
                            <span>Due: <span class="font-mono font-bold text-red-600" id="sumDue">0.00</span></span>
                        </div>
                    </div>

                    <form id="payForm" class="p-6 space-y-4">
                        <input type="hidden" id="pay_id">

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Sender / Merchant</label>
                            <select id="sender_id"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="" disabled selected>Select sender</option>
                                @foreach ($senders as $s)
                                    <option value="{{ $s->id }}" @selected((string) $selectedSenderId === (string) $s->id)
                                        data-phone="{{ e($s->phone) }}" data-email="{{ e($s->email) }}"
                                        data-address="{{ e($s->address) }}">
                                        {{ $s->name }} • {{ $s->phone }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-sm text-red-600 hidden" data-err="sender_id"></p>

                            <div id="senderInfo"
                                class="hidden text-xs text-gray-600 border-2 border-gray-200 bg-gray-50 p-3">
                                <div><b>Phone:</b> <span data-si="phone"></span></div>
                                <div><b>Email:</b> <span data-si="email"></span></div>
                                <div><b>Address:</b> <span data-si="address"></span></div>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Apply Mode</label>
                            <select id="apply_mode"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="shipment">Specific Shipment</option>
                                <option value="fifo">FIFO / Multiple</option>
                            </select>
                            <p class="text-sm text-red-600 hidden" data-err="apply_mode"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Shipment</label>
                            <select id="courier_shipment_id"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="" disabled selected>Select shipment</option>
                            </select>
                            <p class="text-sm text-red-600 hidden" data-err="courier_shipment_id"></p>

                            <div id="shipmentInfo"
                                class="hidden text-xs text-gray-700 border-2 border-gray-200 bg-gray-50 p-3">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>Total: <span class="font-mono font-bold" id="shipTotal">0.00</span></div>
                                    <div>Paid: <span class="font-mono font-bold" id="shipPaid">0.00</span></div>
                                    <div class="col-span-2">Due: <span class="font-mono font-bold text-red-600"
                                            id="shipDue">0.00</span></div>
                                </div>
                            </div>

                            <div id="fifoInfo"
                                class="hidden text-xs text-gray-700 border-2 border-gray-200 bg-gray-50 p-3">
                                <div class="font-semibold">FIFO Mode Active</div>
                                <div class="mt-1 text-gray-600">Payment will be allocated to oldest due shipment first.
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
                                <label class="text-sm font-medium">Discount</label>
                                <input id="discount" type="number" step="0.01" min="0" placeholder="0.00"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="discount"></p>
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Paid Amount</label>
                                <input id="amount" type="number" step="0.01" min="0" placeholder="0.00"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="amount"></p>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" id="btnFillDue"
                                class="h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium text-sm">Fill
                                Due</button>
                            <button type="button" id="btnClearAmount"
                                class="h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium text-sm">Clear
                                Paid</button>
                            <button type="button" id="btnClearDiscount"
                                class="h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium text-sm">Clear
                                Disc</button>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Payment Method</label>
                            <select id="payment_method"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="cash">Cash</option>
                                <option value="bank">Bank</option>
                                <option value="bkash">bKash</option>
                                <option value="nagad">Nagad</option>
                                <option value="card">Card</option>
                                <option value="other">Other</option>
                            </select>
                            <p class="text-sm text-red-600 hidden" data-err="payment_method"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Reference</label>
                            <input id="reference"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                placeholder="TRX / Bank ref / note">
                            <p class="text-sm text-red-600 hidden" data-err="reference"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Notes</label>
                            <input id="notes"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                placeholder="Optional">
                            <p class="text-sm text-red-600 hidden" data-err="notes"></p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-2">
                            <button id="btnSave" class="h-10 bg-gray-900 text-white font-medium hover:bg-gray-800">+
                                Save Payment</button>
                            <button type="button" id="btnReset"
                                class="h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium">Reset</button>
                        </div>
                    </form>
                </div>

                <div class="lg:col-span-2 border-2 border-gray-200 bg-white">
                    <div
                        class="p-6 border-b border-gray-200 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-lg font-bold">Payment History</h3>
                            <p class="text-sm text-gray-500">Filter sender: <span id="filterSenderText"
                                    class="font-mono">All</span></p>
                        </div>
                        <div class="relative w-full sm:w-64">
                            <span class="absolute left-2 top-2.5">🔍</span>
                            <input id="searchInput"
                                class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900"
                                placeholder="Search payment...">
                        </div>
                    </div>

                    <div class="p-6">
                        <div class="border-2 border-gray-200 overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-gray-100 text-gray-900">
                                    <tr>
                                        <th class="px-4 py-3 font-bold">Date</th>
                                        <th class="px-4 py-3 font-bold">Sender</th>
                                        <th class="px-4 py-3 font-bold">Shipment</th>
                                        <th class="px-4 py-3 font-bold">Method</th>
                                        <th class="px-4 py-3 font-bold text-right">Paid</th>
                                        <th class="px-4 py-3 font-bold text-right">Discount</th>
                                        <th class="px-4 py-3 font-bold text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody" class="divide-y divide-gray-200"></tbody>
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
@endsection

@push('script')
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            let page = 1,
                q = "",
                sender_id = $("#sender_id").val() || "",
                req = null,
                shipmentCache = [];

            function toast(msg, type = "success") {
                const cls = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(
                    `<div class="px-4 py-3 border-2 ${cls} bg-white shadow text-sm flex gap-3 justify-between"><span>${msg}</span><button>✕</button></div>`
                    );
                $t.find("button").on("click", () => $t.remove());
                $("#toastContainer").append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function confirmToast(message, onYes) {
                const $t = $(`<div class="px-4 py-3 border-2 border-gray-200 bg-white shadow text-sm">
            <div class="font-bold mb-1">Confirm</div><div class="mb-3">${message}</div>
            <div class="flex justify-end gap-2"><button class="px-3 h-9 border-2 border-gray-200">Cancel</button><button class="px-3 h-9 bg-gray-900 text-white">Yes</button></div>
        </div>`);
                $t.find("button").eq(0).on("click", () => $t.remove());
                $t.find("button").eq(1).on("click", () => {
                    $t.remove();
                    onYes && onYes();
                });
                $("#toastContainer").append($t);
            }

            function money(n) {
                return (parseFloat(n || 0)).toFixed(2);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]));
            }

            function isShipmentMode() {
                return $("#apply_mode").val() === "shipment";
            }

            function setSummary(s) {
                $("#sumShipments").text(s?.shipments || 0);
                $("#sumBill").text(money(s?.bill));
                $("#sumDiscount").text(money(s?.discount));
                $("#sumPaid").text(money(s?.paid));
                $("#sumDue").text(money(s?.due));
            }

            function updateSenderInfo() {
                const id = $("#sender_id").val(),
                    $opt = $("#sender_id option:selected");
                if (!id) return $("#senderInfo").addClass("hidden");
                $("#senderInfo").removeClass("hidden");
                $('[data-si="phone"]').text($opt.data("phone") || "-");
                $('[data-si="email"]').text($opt.data("email") || "-");
                $('[data-si="address"]').text($opt.data("address") || "-");
            }

            function applyModeUi() {
                if (isShipmentMode()) {
                    $("#courier_shipment_id").prop("disabled", false).removeClass("bg-gray-100");
                    $("#fifoInfo").addClass("hidden");
                } else {
                    $("#courier_shipment_id").val("").prop("disabled", true).addClass("bg-gray-100");
                    $("#shipmentInfo").addClass("hidden");
                    $("#fifoInfo").removeClass("hidden");
                }
            }

            function buildShipmentOptions(items) {
                let html = `<option value="" disabled selected>Select shipment</option>`;
                items.forEach(s => html +=
                    `<option value="${s.id}">${s.tracking_no} • ${s.booking_date} • Due ${money(s.due)}</option>`);
                $("#courier_shipment_id").html(html);
            }

            function getSelectedShipment() {
                const id = $("#courier_shipment_id").val();
                return shipmentCache.find(x => String(x.id) === String(id)) || null;
            }

            function renderShipmentInfo() {
                if (!isShipmentMode()) return $("#shipmentInfo").addClass("hidden");
                const s = getSelectedShipment();
                if (!s) return $("#shipmentInfo").addClass("hidden");
                const extraDiscount = parseFloat($("#discount").val() || 0);
                const amount = parseFloat($("#amount").val() || 0);
                const dueAfter = Math.max(0, parseFloat(s.due || 0) - extraDiscount - amount);
                $("#shipTotal").text(money(s.total));
                $("#shipPaid").text(money(s.paid));
                $("#shipDue").text(money(dueAfter));
                $("#shipmentInfo").removeClass("hidden");
            }

            function fillDue() {
                if (!isShipmentMode()) return;
                const s = getSelectedShipment();
                if (!s) return;
                const disc = parseFloat($("#discount").val() || 0);
                $("#amount").val(money(Math.max(0, parseFloat(s.due || 0) - disc)));
                renderShipmentInfo();
            }

            function loadShipments(selectedId = null) {
                const sid = $("#sender_id").val();
                if (!sid) {
                    shipmentCache = [];
                    buildShipmentOptions([]);
                    return;
                }

                $.get("{{ route('store-panel.courier.payments.shipments') }}", {
                    sender_id: sid
                }).done(res => {
                    shipmentCache = res.items || [];
                    buildShipmentOptions(shipmentCache);
                    if (selectedId) $("#courier_shipment_id").val(String(selectedId)).trigger("change");
                });
            }

            function resetForm(keepSender = true) {
                const sid = keepSender ? $("#sender_id").val() : "";
                $("#pay_id").val("");
                $("#apply_mode").val("shipment");
                $("#payment_date").val("{{ date('Y-m-d') }}");
                $("#discount,#amount,#reference,#notes").val("");
                $("#payment_method").val("cash");
                $("#btnSave").text("+ Save Payment");
                clearErrors();
                if (!keepSender) {
                    $("#sender_id").val("");
                    sender_id = "";
                    $("#senderInfo").addClass("hidden");
                    shipmentCache = [];
                    buildShipmentOptions([]);
                } else if (sid) {
                    $("#sender_id").val(sid);
                }
                applyModeUi();
                renderShipmentInfo();
            }

            function payload() {
                return {
                    sender_id: $("#sender_id").val(),
                    apply_mode: $("#apply_mode").val(),
                    courier_shipment_id: isShipmentMode() ? $("#courier_shipment_id").val() : null,
                    payment_date: $("#payment_date").val(),
                    amount: $("#amount").val(),
                    discount: $("#discount").val(),
                    payment_method: $("#payment_method").val(),
                    reference: $("#reference").val(),
                    notes: $("#notes").val(),
                };
            }

            function loadList(p = 1) {
                page = p;
                if (req) req.abort();
                $("#tbody").html(
                `<tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`);
                req = $.get("{{ route('store-panel.courier.payments.fetch') }}", {
                    page,
                    q,
                    sender_id
                }).done(res => {
                    $("#tbody").html(res.rows_html);
                    $("#paginationWrap").html(res.pagination_html);
                    $("#totalText").text(`${res.total} total`);
                    setSummary(res.summary);
                    $("#filterSenderText").text(sender_id ? $("#sender_id option:selected").text() : "All");
                }).fail(() => toast("Failed to load payments", "error"));
            }

            $("#sender_id").on("change", function() {
                sender_id = $(this).val() || "";
                updateSenderInfo();
                loadShipments();
                loadList(1);
            });

            $("#apply_mode").on("change", function() {
                applyModeUi();
                renderShipmentInfo();
            });
            $("#courier_shipment_id").on("change", function() {
                renderShipmentInfo();
                fillDue();
            });
            $("#amount,#discount").on("input", renderShipmentInfo);
            $("#btnFillDue").on("click", fillDue);
            $("#btnClearAmount").on("click", function() {
                $("#amount").val("");
                renderShipmentInfo();
            });
            $("#btnClearDiscount").on("click", function() {
                $("#discount").val("");
                renderShipmentInfo();
            });
            $("#btnReset").on("click", () => resetForm(false));

            $("#payForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();
                const id = $("#pay_id").val();
                const url = id ? `{{ url('/store-erp/courier/payments') }}/${id}` :
                    "{{ route('store-panel.courier.payments.store') }}";
                const data = id ? {
                    ...payload(),
                    _method: "PUT"
                } : payload();

                $("#btnSave").prop("disabled", true).addClass("opacity-60");
                $.post(url, data).done(res => {
                    toast(res.message || "Saved");
                    if (res.print_url) window.open(res.print_url, "_blank");
                    resetForm(true);
                    loadShipments();
                    loadList(page);
                }).fail(xhr => {
                    showErrors(xhr.responseJSON?.errors || {});
                    toast(xhr.responseJSON?.message || "Request failed", "error");
                }).always(() => $("#btnSave").prop("disabled", false).removeClass("opacity-60"));
            });

            $(document).on("click", "[data-edit]", function() {
                $("#pay_id").val($(this).data("id"));
                $("#sender_id").val($(this).data("sender_id")).trigger("change");
                const shipmentId = $(this).data("courier_shipment_id");
                $("#apply_mode").val($(this).data("apply_mode") || "shipment");
                setTimeout(() => {
                    applyModeUi();
                    if (shipmentId) $("#courier_shipment_id").val(String(shipmentId)).trigger("change");
                }, 250);
                $("#payment_date").val($(this).data("date"));
                $("#amount").val($(this).data("amount"));
                $("#discount").val($(this).data("discount"));
                $("#payment_method").val($(this).data("payment_method"));
                $("#reference").val($(this).data("reference"));
                $("#notes").val($(this).data("notes"));
                $("#btnSave").text("Update Payment");
                toast("Edit mode enabled");
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                confirmToast(`Delete payment "${$(this).data("no")}"?`, function() {
                    $.post(`{{ url('/store-erp/courier/payments') }}/${id}`, {
                            _method: "DELETE"
                        })
                        .done(res => {
                            toast(res.message || "Deleted");
                            loadShipments();
                            loadList(page);
                        })
                        .fail(xhr => toast(xhr.responseJSON?.message || "Delete failed", "error"));
                });
            });

            $(document).on("click", "[data-print]", function() {
                const url = $(this).data("print");
                if (url) window.open(url, "_blank");
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                loadList(parseInt($(this).data("page"), 10));
            });

            let t = null;
            $("#searchInput").on("input", function() {
                clearTimeout(t);
                t = setTimeout(() => {
                    q = $(this).val().trim();
                    loadList(1);
                }, 300);
            });

            updateSenderInfo();
            loadShipments();
            applyModeUi();
            loadList(1);
        })();
    </script>
@endpush
