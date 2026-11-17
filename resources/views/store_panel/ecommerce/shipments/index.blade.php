@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">E-commerce Shipments</h1>
                    <p class="text-gray-500">Create shipment, assign courier, update tracking, and print delivery label.</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-1 space-y-6">
                    <div class="border-1 border-gray-200 bg-white h-full">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold flex items-center gap-2">🚚 Shipment Entry</h3>
                            <p class="text-xs text-gray-500 mt-2">Search order, add courier/tracking, then print shipment label.</p>
                        </div>

                        <form id="shipForm" class="p-6 space-y-4">
                            <input type="hidden" id="ship_id" value="">
                            <input type="hidden" id="ecommerce_order_id" value="">

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Find Order</label>
                                <div class="relative">
                                    <input id="orderSearch" type="text" autocomplete="off" placeholder="Order no / customer / phone..."
                                        class="w-full h-10 border-1 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <div id="orderResults" class="absolute left-0 right-0 top-[44px] bg-white border-1 border-gray-200 max-h-72 overflow-auto hidden z-50 shadow"></div>
                                </div>
                                <p class="text-sm text-red-600 hidden" data-err="ecommerce_order_id"></p>

                                <div id="orderInfo" class="hidden border-1 border-gray-200 bg-gray-50 p-3 text-xs text-gray-700 space-y-1">
                                    <div><b>Order:</b> <span data-oi="order_no"></span></div>
                                    <div><b>Customer:</b> <span data-oi="customer"></span></div>
                                    <div><b>Phone:</b> <span data-oi="phone"></span></div>
                                    <div><b>Address:</b> <span data-oi="address"></span></div>
                                    <div class="grid grid-cols-3 gap-2 pt-1 font-mono">
                                        <div>Total: <b data-oi="total">0.00</b></div>
                                        <div>Paid: <b data-oi="paid">0.00</b></div>
                                        <div>Due: <b data-oi="due">0.00</b></div>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Shipment No</label>
                                <input id="shipment_no" type="text" placeholder="Auto generated if blank"
                                    class="w-full h-10 border-1 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="shipment_no"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Courier Name</label>
                                <input id="courier_name" type="text" placeholder="Pathao / RedX / Steadfast / Sundarban..."
                                    class="w-full h-10 border-1 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="courier_name"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Tracking No</label>
                                <input id="tracking_no" type="text" placeholder="Courier tracking / consignment no"
                                    class="w-full h-10 border-1 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="tracking_no"></p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Shipping Charge</label>
                                    <input id="shipping_charge" type="number" min="0" step="0.01" placeholder="0.00"
                                        class="w-full h-10 border-1 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <p class="text-sm text-red-600 hidden" data-err="shipping_charge"></p>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-sm font-medium">Status</label>
                                    <select id="status" class="w-full h-10 border-1 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                        <option value="pending">Pending</option>
                                        <option value="ready">Ready</option>
                                        <option value="out_for_delivery">Out for Delivery</option>
                                        <option value="delivered">Delivered</option>
                                        <option value="failed">Failed</option>
                                        <option value="returned">Returned</option>
                                    </select>
                                    <p class="text-sm text-red-600 hidden" data-err="status"></p>
                                </div>
                            </div>

                            <div class="border border-gray-200 bg-gray-50 p-3 text-xs text-gray-600">Shipment and delivered dates are set automatically from the workflow status.</div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="space-y-2"><label class="text-sm font-medium">COD Collection Account</label><select id="cod_account_id" class="w-full h-10 border border-gray-200 px-3"><option value="">Required only if Delivered has due</option>@foreach($paymentAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
                                <div class="space-y-2"><label class="text-sm font-medium">Refund From Account</label><select id="refund_account_id" class="w-full h-10 border border-gray-200 px-3"><option value="">Original payment account / select if needed</option>@foreach($paymentAccounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select></div>
                            </div>
                            <div class="space-y-2"><label class="text-sm font-medium">Status Reason</label><input id="status_reason" class="w-full h-10 border border-gray-200 px-3" placeholder="Required for Failed / Returned"></div>
                            <div class="space-y-2"><label class="text-sm font-medium">Refund Reference</label><input id="refund_reference" class="w-full h-10 border border-gray-200 px-3" placeholder="Optional bank/mobile/reference no"></div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Note</label>
                                <textarea id="note" rows="3" placeholder="Delivery instruction / courier note..."
                                    class="w-full border-1 border-gray-200 px-3 py-2 focus:outline-none focus:border-gray-900"></textarea>
                                <p class="text-sm text-red-600 hidden" data-err="note"></p>
                            </div>

                            <div class="grid grid-cols-2 gap-3 pt-2">
                                <button id="btnSave" class="w-full h-10 bg-gray-900 text-white font-medium hover:bg-gray-800 transition-colors flex items-center justify-center">
                                    + Save Shipment
                                </button>
                                <button type="button" id="btnReset" class="w-full h-10 border-1 border-gray-200 hover:bg-gray-50 font-medium">
                                    Reset
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-2 space-y-6">
                    <div class="border-1 border-gray-200 bg-white h-full">
                        <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-bold">Shipment List</h3>
                                <div class="text-sm text-gray-600 mt-1">Track courier status and print shipment labels.</div>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-2">
                                <select id="statusFilter" class="h-10 border-1 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="">All Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="ready">Ready</option>
                                    <option value="out_for_delivery">Out for Delivery</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="failed">Failed</option>
                                    <option value="returned">Returned</option>
                                </select>
                                <div class="relative w-full sm:w-64">
                                    <input id="searchInput" type="text" placeholder="Search shipment..."
                                        class="w-full h-10 px-3 border-1 border-gray-200 focus:outline-none focus:border-gray-900">
                                </div>
                            </div>
                        </div>

                        <div class="p-6">
                            <div class="border-1 border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-gray-100 text-gray-900">
                                        <tr>
                                            <th class="px-4 py-3 font-bold">SL</th>
                                            <th class="px-4 py-3 font-bold">Shipment</th>
                                            <th class="px-4 py-3 font-bold">Order</th>
                                            <th class="px-4 py-3 font-bold">Courier</th>
                                            <th class="px-4 py-3 font-bold">Status</th>
                                            <th class="px-4 py-3 font-bold text-right">Charge</th>
                                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="shipTbody" class="divide-y divide-gray-200"></tbody>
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
            $.ajaxSetup({ headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") } });

            const routes = {
                fetch: "{{ route('store-panel.ecommerce.shipments.fetch') }}",
                orderSearch: "{{ route('store-panel.ecommerce.shipments.orders_search') }}",
                store: "{{ route('store-panel.ecommerce.shipments.store') }}",
                base: "{{ url('/store-erp/ecommerce/shipments') }}",
            };

            let currentPage = 1;
            let currentQ = "";
            let currentStatus = "";
            let req = null;
            let orderTimer = null;
            let searchTimer = null;

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-1 text-sm bg-white shadow";
                const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3"><div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function confirmToast(message, onYes) {
                const $c = $("#toastContainer");
                const $t = $(`
                    <div class="px-4 py-3 border-1 border-gray-200 text-sm bg-white shadow">
                        <div class="font-semibold text-gray-900 mb-1">Confirm</div>
                        <div class="text-gray-700 mb-3">${message}</div>
                        <div class="flex gap-2 justify-end">
                            <button class="px-3 h-9 border-1 border-gray-200 hover:bg-gray-50">Cancel</button>
                            <button class="px-3 h-9 bg-gray-900 text-white hover:bg-gray-800">Yes, Delete</button>
                        </div>
                    </div>
                `);
                $t.find("button").eq(0).on("click", () => $t.remove());
                $t.find("button").eq(1).on("click", () => { $t.remove(); onYes && onYes(); });
                $c.append($t);
            }

            function clearErrors() { $("[data-err]").addClass("hidden").text(""); }
            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]));
            }
            function fmtMoney(n) { return (parseFloat(n || 0)).toFixed(2); }

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();
                $("#shipTbody").html(`<tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`);
                req = $.get(routes.fetch, { page: currentPage, q: currentQ, status: currentStatus })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load shipments", "error");
                        $("#shipTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                    })
                    .fail(() => toast("Failed to load shipments", "error"));
            }

            function resetForm() {
                clearErrors();
                $("#ship_id").val("");
                $("#ecommerce_order_id").val("");
                $("#orderSearch").val("").prop("disabled", false).removeClass("bg-gray-100");
                $("#orderResults").addClass("hidden").html("");
                $("#orderInfo").addClass("hidden");
                $("#shipment_no").val("");
                $("#courier_name").val("");
                $("#tracking_no").val("");
                $("#shipping_charge").val("");
                $("#status").val("pending");
                $("#note").val("");
                $("#cod_account_id,#refund_account_id").val("");
                $("#status_reason,#refund_reference").val("");
                $("#btnSave").text("+ Save Shipment");
            }

            function setOrderInfo(o) {
                $("#ecommerce_order_id").val(o.id);
                $("#orderSearch").val(`${o.order_no} - ${o.customer_name || ''}`).prop("disabled", true).addClass("bg-gray-100");
                $("#orderResults").addClass("hidden").html("");
                $('[data-oi="order_no"]').text(o.order_no || '-');
                $('[data-oi="customer"]').text(o.customer_name || '-');
                $('[data-oi="phone"]').text(o.customer_phone || '-');
                const address = [o.shipping_address, o.shipping_area, o.shipping_city].filter(Boolean).join(', ');
                $('[data-oi="address"]').text(address || '-');
                $('[data-oi="total"]').text(fmtMoney(o.total));
                $('[data-oi="paid"]').text(fmtMoney(o.paid_amount));
                $('[data-oi="due"]').text(fmtMoney(o.due_amount));
                $("#shipping_charge").val(fmtMoney(o.shipping_charge || 0));
                $("#orderInfo").removeClass("hidden");
            }

            function searchOrders(q) {
                if (!q || q.length < 1) { $("#orderResults").addClass("hidden").html(""); return; }
                $.get(routes.orderSearch, { q, only_unshipped: 1 }).done(res => {
                    if (!res.ok) return;
                    let html = '';
                    (res.items || []).forEach(o => {
                        const address = [o.shipping_area, o.shipping_city].filter(Boolean).join(' • ');
                        html += `<button type="button" class="w-full text-left px-3 py-3 hover:bg-gray-50 border-b border-gray-100" data-order='${JSON.stringify(o).replace(/'/g, "&#39;")}'><div class="font-semibold">${o.order_no} • ${o.customer_name || '-'}</div><div class="text-xs text-gray-500">${o.customer_phone || ''} ${address ? ' • ' + address : ''} • Total ${fmtMoney(o.total)} • ${o.payment_status}</div></button>`;
                    });
                    if (!html) html = `<div class="px-3 py-4 text-center text-gray-500">No unshipped orders found</div>`;
                    $("#orderResults").html(html).removeClass("hidden");
                });
            }

            $("#orderSearch").on("input", function() {
                clearTimeout(orderTimer);
                const q = $(this).val().trim();
                orderTimer = setTimeout(() => searchOrders(q), 250);
            });

            $(document).on("click", "[data-order]", function() {
                setOrderInfo($(this).data("order"));
            });

            $("#btnReset").on("click", resetForm);

            $("#searchInput").on("input", function() {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => { currentQ = $(this).val().trim(); loadList(1); }, 300);
            });

            $("#statusFilter").on("change", function() {
                currentStatus = $(this).val() || "";
                loadList(1);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) loadList(p);
            });

            function getPayload() {
                return {
                    ecommerce_order_id: $("#ecommerce_order_id").val(),
                    shipment_no: $("#shipment_no").val(),
                    courier_name: $("#courier_name").val(),
                    tracking_no: $("#tracking_no").val(),
                    shipping_charge: $("#shipping_charge").val(),
                    status: $("#status").val(),
                    cod_account_id: $("#cod_account_id").val(),
                    refund_account_id: $("#refund_account_id").val(),
                    refund_reference: $("#refund_reference").val(),
                    reason: $("#status_reason").val(),
                    idempotency_key: 'shipment-' + ($("#ship_id").val() || $("#ecommerce_order_id").val()) + '-' + $("#status").val(),
                    note: $("#note").val(),
                };
            }

            $("#shipForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();
                if (!$("#ecommerce_order_id").val()) {
                    showErrors({ ecommerce_order_id: ["Please select order."] });
                    return toast("Please select order", "error");
                }

                const id = $("#ship_id").val();
                const isEdit = !!id;
                const url = isEdit ? `${routes.base}/${id}` : routes.store;
                const data = isEdit ? { ...getPayload(), _method: "PUT" } : getPayload();

                $("#btnSave").prop("disabled", true).addClass("opacity-60");
                $.ajax({ url, method: "POST", data })
                    .done(res => {
                        if (!res.ok) return toast(res.message || "Something went wrong", "error");
                        toast(res.message || "Saved");
                        if (res.print_url) window.open(res.print_url, "_blank");
                        resetForm();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors || {});
                            toast(xhr.responseJSON.message || "Please fix errors", "error");
                        } else {
                            toast("Request failed", "error");
                        }
                    })
                    .always(() => $("#btnSave").prop("disabled", false).removeClass("opacity-60"));
            });

            $(document).on("click", "[data-edit]", function() {
                clearErrors();
                const $b = $(this);
                $("#ship_id").val($b.data("id"));
                $("#ecommerce_order_id").val($b.data("order_id"));
                $("#orderSearch").val(`${$b.data("order_no")} - ${$b.data("customer_name") || ''}`).prop("disabled", true).addClass("bg-gray-100");
                $('[data-oi="order_no"]').text($b.data("order_no") || '-');
                $('[data-oi="customer"]').text($b.data("customer_name") || '-');
                $('[data-oi="phone"]').text($b.data("customer_phone") || '-');
                $('[data-oi="address"]').text('-');
                $('[data-oi="total"]').text(fmtMoney($b.data("order_total")));
                $('[data-oi="paid"]').text('-');
                $('[data-oi="due"]').text('-');
                $("#orderInfo").removeClass("hidden");
                $("#shipment_no").val($b.data("shipment_no"));
                $("#courier_name").val($b.data("courier_name"));
                $("#tracking_no").val($b.data("tracking_no"));
                $("#shipping_charge").val($b.data("shipping_charge"));
                $("#status").val($b.data("status"));
                $("#note").val($b.data("note"));
                $("#btnSave").text("Update Shipment");
                toast("Edit mode enabled");
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const no = $(this).data("no");
                confirmToast(`Delete shipment "${no}"?`, function() {
                    $.ajax({ url: `${routes.base}/${id}`, method: "POST", data: { _method: "DELETE" } })
                        .done(res => { if (!res.ok) return toast(res.message || "Delete failed", "error"); toast(res.message || "Deleted"); loadList(currentPage); })
                        .fail(() => toast("Delete failed", "error"));
                });
            });

            $(document).on("click", "[data-print]", function() {
                const url = $(this).data("print");
                if (url) window.open(url, "_blank");
            });

            loadList(1);
        })();
    </script>
@endpush
