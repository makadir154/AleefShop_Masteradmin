@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Courier Branches</h1>
                    <p class="text-gray-500">Create pickup and destination branches for courier operations.</p>
                </div>
            </div>
            <div class="grid gap-6 lg:grid-cols-3">
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-bold">🏢 Branch Form</h3>
                        <p class="text-sm text-gray-500 mt-1">Add or update courier branch.</p>
                    </div>

                    <form id="branchForm" class="p-6 space-y-4">
                        <input type="hidden" id="branch_id">

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Branch Name</label>
                            <input id="name"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                placeholder="Dhaka Hub">
                            <p class="text-sm text-red-600 hidden" data-err="name"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Code</label>
                            <input id="code"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                placeholder="DHK">
                            <p class="text-sm text-red-600 hidden" data-err="code"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Phone</label>
                            <input id="phone"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900"
                                placeholder="01XXXXXXXXX">
                            <p class="text-sm text-red-600 hidden" data-err="phone"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Address</label>
                            <textarea id="address" rows="3"
                                class="w-full border-2 border-gray-200 p-3 focus:outline-none focus:border-gray-900" placeholder="Branch address"></textarea>
                            <p class="text-sm text-red-600 hidden" data-err="address"></p>
                        </div>

                        <label class="inline-flex items-center gap-2 text-sm">
                            <input id="is_active" type="checkbox" checked class="h-4 w-4">
                            Active
                        </label>

                        <div class="grid grid-cols-2 gap-3 pt-2">
                            <button id="btnSave" class="h-10 bg-gray-900 text-white font-medium hover:bg-gray-800">+
                                Save</button>
                            <button type="button" id="btnReset"
                                class="h-10 border-2 border-gray-200 hover:bg-gray-50 font-medium">Reset</button>
                        </div>
                    </form>
                </div>

                <div class="lg:col-span-2 border-2 border-gray-200 bg-white">
                    <div
                        class="p-6 border-b border-gray-200 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
                        <div>
                            <h3 class="text-lg font-bold">Branch List</h3>
                            <p class="text-sm text-gray-500">Manage all branches.</p>
                        </div>
                        <div class="relative w-full sm:w-64">
                            <span class="absolute left-2 top-2.5">🔍</span>
                            <input id="searchInput"
                                class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900"
                                placeholder="Search branch...">
                        </div>
                    </div>

                    <div class="p-6">
                        <div class="border-2 border-gray-200 overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-gray-100 text-gray-900">
                                    <tr>
                                        <th class="px-4 py-3 font-bold">Branch</th>
                                        <th class="px-4 py-3 font-bold">Contact</th>
                                        <th class="px-4 py-3 font-bold">Address</th>
                                        <th class="px-4 py-3 font-bold">Status</th>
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
                req = null;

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

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]));
            }

            function resetForm() {
                $("#branch_id,#name,#code,#phone,#address").val("");
                $("#is_active").prop("checked", true);
                $("#btnSave").text("+ Save");
                clearErrors();
            }

            function payload() {
                return {
                    name: $("#name").val(),
                    code: $("#code").val(),
                    phone: $("#phone").val(),
                    address: $("#address").val(),
                    is_active: $("#is_active").is(":checked") ? 1 : 0,
                };
            }

            function loadList(p = 1) {
                page = p;
                if (req) req.abort();
                $("#tbody").html(
                `<tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`);
                req = $.get("{{ route('store-panel.courier.branches.fetch') }}", {
                    page,
                    q
                }).done(res => {
                    $("#tbody").html(res.rows_html);
                    $("#paginationWrap").html(res.pagination_html);
                    $("#totalText").text(`${res.total} total`);
                }).fail(() => toast("Failed to load branches", "error"));
            }

            $("#branchForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();
                const id = $("#branch_id").val();
                const url = id ? `{{ url('/store-erp/courier/branches') }}/${id}` :
                    "{{ route('store-panel.courier.branches.store') }}";
                const data = id ? {
                    ...payload(),
                    _method: "PUT"
                } : payload();

                $("#btnSave").prop("disabled", true).addClass("opacity-60");
                $.post(url, data).done(res => {
                    toast(res.message || "Saved");
                    resetForm();
                    loadList(page);
                }).fail(xhr => {
                    showErrors(xhr.responseJSON?.errors || {});
                    toast(xhr.responseJSON?.message || "Request failed", "error");
                }).always(() => $("#btnSave").prop("disabled", false).removeClass("opacity-60"));
            });

            $("#btnReset").on("click", resetForm);

            $(document).on("click", "[data-edit]", function() {
                $("#branch_id").val($(this).data("id"));
                $("#name").val($(this).data("name"));
                $("#code").val($(this).data("code"));
                $("#phone").val($(this).data("phone"));
                $("#address").val($(this).data("address"));
                $("#is_active").prop("checked", Number($(this).data("active")) === 1);
                $("#btnSave").text("Update");
                toast("Edit mode enabled");
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                confirmToast(`Delete branch "${$(this).data("name")}"?`, function() {
                    $.post(`{{ url('/store-erp/courier/branches') }}/${id}`, {
                            _method: "DELETE"
                        })
                        .done(res => {
                            toast(res.message || "Deleted");
                            loadList(page);
                        })
                        .fail(xhr => toast(xhr.responseJSON?.message || "Delete failed", "error"));
                });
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

            loadList(1);
        })();
    </script>
@endpush
