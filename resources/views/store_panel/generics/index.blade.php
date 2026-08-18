@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex justify-between items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Generics</h1>
                    <p class="text-gray-500">Manage generic names for pharmacy products.</p>
                </div>

                <button id="btnOpenCreate" class="h-10 px-4 bg-gray-900 text-white font-medium hover:bg-gray-800">
                    + Add Generic
                </button>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 flex justify-between gap-3">
                    <input id="searchInput" type="text" placeholder="Search generic..."
                        class="w-full md:w-[320px] h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900">

                    <div id="totalText" class="text-sm text-gray-500">Loading...</div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">SL</th>
                                    <th class="px-4 py-3 font-bold">Name</th>
                                    <th class="px-4 py-3 font-bold">Slug</th>
                                    <th class="px-4 py-3 font-bold">Description</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="genericTbody" class="divide-y divide-gray-200"></tbody>
                        </table>
                    </div>

                    <div id="paginationWrap" class="mt-4"></div>
                </div>
            </div>
        </div>
    </div>

    <div id="genericModal" class="fixed inset-0 z-[9998] hidden">
        <div class="absolute inset-0 bg-black/50" data-close-modal></div>

        <div class="relative mx-auto mt-20 w-[94vw] max-w-xl bg-white border-2 border-gray-200 shadow">
            <div class="p-4 border-b border-gray-200 flex justify-between items-center">
                <h3 id="modalTitle" class="text-lg font-bold">Add Generic</h3>
                <button class="h-10 w-10 border-2 border-gray-200 font-bold" data-close-modal>✕</button>
            </div>

            <form id="genericForm" class="p-5 space-y-4">
                <input type="hidden" id="generic_id">

                <div>
                    <label class="text-sm font-bold">Name *</label>
                    <input id="name"
                        class="mt-1 w-full h-10 px-3 border-2 border-gray-200 focus:outline-none focus:border-gray-900"
                        placeholder="Paracetamol / Omeprazole">
                    <p id="err_name" class="hidden text-sm text-red-600 mt-1"></p>
                </div>

                <div>
                    <label class="text-sm font-bold">Description</label>
                    <textarea id="description" rows="3"
                        class="mt-1 w-full px-3 py-2 border-2 border-gray-200 focus:outline-none focus:border-gray-900"
                        placeholder="Optional description"></textarea>
                    <p id="err_description" class="hidden text-sm text-red-600 mt-1"></p>
                </div>

                <div>
                    <label class="text-sm font-bold">Status *</label>
                    <select id="status"
                        class="mt-1 w-full h-10 px-3 border-2 border-gray-200 bg-white focus:outline-none focus:border-gray-900">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                    <p id="err_status" class="hidden text-sm text-red-600 mt-1"></p>
                </div>

                <button id="btnSave" class="w-full h-11 bg-gray-900 text-white font-bold hover:bg-gray-800">
                    Save Generic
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

            const routes = {
                fetch: "{{ route('store-panel.generics.fetch') }}",
                store: "{{ route('store-panel.generics.store') }}",
                update: "{{ url('/store-erp/generics') }}/",
                destroy: "{{ url('/store-erp/generics') }}/",
            };

            let currentPage = 1,
                req = null,
                timer = null;

            function toast(msg, type = "success") {
                const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`
            <div class="px-4 py-3 border-2 ${color} text-sm bg-white shadow flex justify-between gap-3">
                <div>${msg}</div><button>✕</button>
            </div>
        `);
                $t.find("button").on("click", () => $t.remove());
                $("#toastContainer").append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2500);
            }

            function confirmToast(message, onYes) {
                const $t = $(`
            <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow">
                <div class="font-bold mb-1">Confirm</div>
                <div class="mb-3">${message}</div>
                <div class="flex gap-2 justify-end">
                    <button class="px-3 h-9 border-2 border-gray-200">Cancel</button>
                    <button class="px-3 h-9 bg-red-600 text-white">Yes, Delete</button>
                </div>
            </div>
        `);
                $t.find("button").eq(0).on("click", () => $t.remove());
                $t.find("button").eq(1).on("click", () => {
                    $t.remove();
                    onYes();
                });
                $("#toastContainer").append($t);
            }

            function clearErrors() {
                $("[id^='err_']").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    $(`#err_${k}`).removeClass("hidden").text(errors[k][0]);
                });
            }

            function openModal(data = null) {
                clearErrors();

                if (data) {
                    $("#modalTitle").text("Edit Generic");
                    $("#generic_id").val(data.id);
                    $("#name").val(data.name);
                    $("#description").val(data.description || "");
                    $("#status").val(data.status || "active");
                    $("#btnSave").text("Update Generic");
                } else {
                    $("#modalTitle").text("Add Generic");
                    $("#generic_id").val("");
                    $("#name").val("");
                    $("#description").val("");
                    $("#status").val("active");
                    $("#btnSave").text("Save Generic");
                }

                $("#genericModal").removeClass("hidden");
            }

            function closeModal() {
                $("#genericModal").addClass("hidden");
            }

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#genericTbody").html(
                    `<tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>`);

                req = $.get(routes.fetch, {
                        page,
                        q: $("#searchInput").val().trim()
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load generics", "error");

                        $("#genericTbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);
                    })
                    .fail(xhr => {
                        if (xhr.statusText !== "abort") toast("Failed to load generics", "error");
                    });
            }

            $("#btnOpenCreate").on("click", () => openModal());
            $(document).on("click", "[data-close-modal]", closeModal);

            $("#searchInput").on("input", function() {
                clearTimeout(timer);
                timer = setTimeout(() => loadList(1), 300);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) loadList(p);
            });

            $(document).on("click", "[data-edit]", function() {
                openModal($(this).data("item"));
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const name = $(this).data("name");

                confirmToast(`Delete generic "${name}"?`, function() {
                    $.ajax({
                            url: routes.destroy + id,
                            method: "POST",
                            data: {
                                _method: "DELETE"
                            }
                        })
                        .done(res => {
                            if (!res.ok) return toast(res.message || "Delete failed", "error");
                            toast(res.message || "Deleted");
                            loadList(currentPage);
                        })
                        .fail(xhr => toast(xhr.responseJSON?.message || "Delete failed", "error"));
                });
            });

            $("#genericForm").on("submit", function(e) {
                e.preventDefault();

                const id = $("#generic_id").val();
                const isEdit = !!id;

                $("#btnSave").prop("disabled", true).text(isEdit ? "Updating..." : "Saving...");

                $.ajax({
                        url: isEdit ? routes.update + id : routes.store,
                        method: "POST",
                        data: {
                            _method: isEdit ? "PUT" : "POST",
                            name: $("#name").val().trim(),
                            description: $("#description").val().trim(),
                            status: $("#status").val()
                        }
                    })
                    .done(res => {
                        toast(res.message || "Saved");
                        closeModal();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) showErrors(xhr.responseJSON.errors || {});
                        toast(xhr.responseJSON?.message || "Save failed", "error");
                    })
                    .always(() => {
                        $("#btnSave").prop("disabled", false).text(isEdit ? "Update Generic" :
                            "Save Generic");
                    });
            });

            loadList();
        })();
    </script>
@endpush
