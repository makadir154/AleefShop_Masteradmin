@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Expense Types</h1>
                    <p class="text-gray-500">Manage expense categories/types.</p>
                </div>
                <button id="btnOpenCreate"
                    class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                    <span class="mr-2">+</span> Add Type
                </button>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex items-center justify-between gap-4">
                    <div class="relative flex-1 max-w-sm">
                        <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                        <input id="searchInput" type="text" placeholder="Search types..."
                            class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                    </div>
                    <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                     <th class="px-4">Sl</th>
                                    <th class="px-4 py-3 font-bold">Type Name</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="typeTbody" class="divide-y divide-gray-200"></tbody>
                        </table>
                    </div>

                    <div id="paginationWrap" class="mt-4"></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal --}}
    <div id="typeModal" class="fixed inset-0 z-[9998] hidden">
        <div class="absolute inset-0 bg-black/40" data-close-modal></div>
        <div class="relative max-w-lg w-full mx-auto mt-24 bg-white border-2 border-gray-200">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <h3 id="modalTitle" class="text-lg font-bold">Add Expense Type</h3>
                <button class="h-10 w-10 border-2 border-gray-200 hover:bg-gray-50" data-close-modal>✕</button>
            </div>

            <form id="typeForm" class="p-6 space-y-4">
                <input type="hidden" id="type_id" value="">

                <div class="space-y-2">
                    <label class="text-sm font-medium">Type Name</label>
                    <input id="type_name" type="text" placeholder="e.g. Utilities"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                    <p class="text-sm text-red-600 hidden" data-err="name"></p>
                </div>

                <div class="space-y-2">
                    <label class="text-sm font-medium">Status</label>
                    <select id="type_status"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <p class="text-sm text-red-600 hidden" data-err="status"></p>
                </div>

                <button id="btnSave"
                    class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                    Save Type
                </button>
            </form>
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

            function openModal(mode = 'create', data = null) {
                clearErrors();
                if (mode === 'edit' && data) {
                    $("#modalTitle").text("Edit Expense Type");
                    $("#type_id").val(data.id);
                    $("#type_name").val(data.name);
                    $("#type_status").val(data.status);
                    $("#btnSave").text("Update Type");
                } else {
                    $("#modalTitle").text("Add Expense Type");
                    $("#type_id").val("");
                    $("#type_name").val("");
                    $("#type_status").val("active");
                    $("#btnSave").text("Save Type");
                }
                $("#typeModal").removeClass("hidden");
                setTimeout(() => $("#type_name").trigger("focus"), 50);
            }

            function closeModal() {
                $("#typeModal").addClass("hidden");
            }
            $(document).on("click", "[data-close-modal]", closeModal);

            // list
            let currentPage = 1,
                currentQ = "",
                req = null;

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#typeTbody").html(
                    `<tr><td colspan="3" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`);

                req = $.get("{{ route('store-panel.expense_types.fetch') }}", {
                        page: currentPage,
                        q: currentQ
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load types", "error");
                        $("#typeTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                    })
                    .fail(() => toast("Failed to load types", "error"));
            }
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

            $("#btnOpenCreate").on("click", () => openModal('create'));

            // save
            $("#typeForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const id = $("#type_id").val();
                const isEdit = !!id;

                const payload = {
                    name: $("#type_name").val().trim(),
                    status: $("#type_status").val()
                };
                const url = isEdit ? `{{ url('/store-erp/expense-types') }}/${id}` : `{{ route('store-panel.expense_types.store') }}`;
                const data = isEdit ? {
                    ...payload,
                    _method: "PUT"
                } : payload;

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url,
                        method: "POST",
                        data
                    })
                    .done(res => {
                        if (!res.ok) return toast("Something went wrong", "error");
                        toast(res.message || (isEdit ? "Updated" : "Created"));
                        closeModal();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Fix the errors", "error");
                        } else toast("Request failed", "error");
                    })
                    .always(() => $("#btnSave").prop("disabled", false).removeClass("opacity-60"));
            });

            // edit/delete
            $(document).on("click", "[data-edit]", function() {
                openModal('edit', {
                    id: $(this).data("id"),
                    name: $(this).data("name"),
                    status: $(this).data("status"),
                });
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const name = $(this).data("name");
                confirmToast(`Delete type "${name}"?`, function() {
                    $.ajax({
                            url: `{{ url('/store-erp/expense-types') }}/${id}`,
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
