@extends('store-panel::layouts.app')
@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>
        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Attributes</h1>
                    <p class="text-gray-500">Manage product attributes such as size, color, weight, etc.</p>
                </div>
                <button id="btnOpenCreate"
                    class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                    + Add Attribute
                </button>
            </div>

            <div class=" bg-white">
                <div class="p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="relative w-full sm:max-w-sm">
                        <input id="searchInput" type="text" placeholder="Search attributes..."
                            class="w-full h-10 pl-8 border-2 border-gray-200 focus:outline-none focus:border-gray-900">
                    </div>

                    <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                </div>

                <div class="p-6">
                    <div class="border-2 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                     <th class="px-4 py-3">Sl</th>
                                    <th class="px-4 py-3 font-bold">Attribute</th>
                                    <th class="px-4 py-3 font-bold">Created At</th>
                                    <th class="px-4 py-3 font-bold text-right">Actions</th>
                                </tr>
                            </thead>

                            <tbody id="attributeTbody" class="divide-y divide-gray-200">
                                {{-- AJAX rows --}}
                            </tbody>
                        </table>
                    </div>

                    <div id="paginationWrap" class="mt-4">
                        {{-- AJAX pagination --}}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal --}}
    <div id="attributeModal" class="fixed inset-0 z-[9998] hidden">
        <div class="absolute inset-0 bg-black/40" data-close-modal></div>

        <div class="relative max-w-lg w-full mx-auto mt-24 bg-white border-2 border-gray-200">
            <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                <h3 id="modalTitle" class="text-lg font-bold">Add Attribute</h3>
                <button type="button" class="h-10 w-10 border-2 border-gray-200 hover:bg-gray-50" data-close-modal>
                    ✕
                </button>
            </div>

            <form id="attributeForm" class="p-6 space-y-4">
                <input type="hidden" id="attribute_id" value="">

                <div class="space-y-2">
                    <label class="text-sm font-medium">Attribute Name</label>
                    <input id="attribute_name" name="name" type="text" placeholder="e.g. SIZE / COLOR"
                        class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                    <p class="text-sm text-red-600 hidden" data-err="name"></p>
                </div>

                <button id="btnSave" type="submit"
                    class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                    Save Attribute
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

            function esc(s) {
                return (s || "").toString()
                    .replaceAll("&", "&amp;")
                    .replaceAll("<", "&lt;")
                    .replaceAll(">", "&gt;")
                    .replaceAll('"', "&quot;")
                    .replaceAll("'", "&#039;");
            }

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = type === "error" ?
                    "border-red-200 text-red-700" :
                    "border-green-200 text-green-700";

                const $t = $(`
                    <div class="${base} ${color} flex items-center justify-between gap-3">
                        <div>${esc(msg)}</div>
                        <button type="button" class="text-gray-500 hover:text-gray-900">✕</button>
                    </div>
                `);

                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function confirmToast(message, onYes) {
                const $c = $("#toastContainer");

                const $t = $(`
                    <div class="px-4 py-3 border-2 border-gray-200 text-sm bg-white shadow">
                        <div class="font-semibold text-gray-900 mb-1">Confirm Delete</div>
                        <div class="text-gray-700 mb-3">${esc(message)}</div>
                        <div class="flex gap-2 justify-end">
                            <button type="button" class="px-3 h-9 border-2 border-gray-200 hover:bg-gray-50">Cancel</button>
                            <button type="button" class="px-3 h-9 bg-red-700 text-white hover:bg-red-800">Yes, Delete</button>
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

            function resetForm() {
                $("#attribute_id").val("");
                $("#attribute_name").val("");
                clearErrors();
            }

            function openModal(mode = "create", data = null) {
                resetForm();

                if (mode === "edit" && data) {
                    $("#modalTitle").text("Edit Attribute");
                    $("#btnSave").text("Update Attribute");
                    $("#attribute_id").val(data.id);
                    $("#attribute_name").val(data.name);
                } else {
                    $("#modalTitle").text("Add Attribute");
                    $("#btnSave").text("Save Attribute");
                }

                $("#attributeModal").removeClass("hidden");
                setTimeout(() => $("#attribute_name").trigger("focus"), 50);
            }

            function closeModal() {
                $("#attributeModal").addClass("hidden");
            }

            $(document).on("click", "[data-close-modal]", closeModal);

            let currentPage = 1;
            let currentQ = "";
            let req = null;
            let searchTimer = null;

            function loadingRow() {
                $("#attributeTbody").html(`
                    <tr>
                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">Loading...</td>
                    </tr>
                `);
            }

            function emptyRow() {
                $("#attributeTbody").html(`
                    <tr>
                        <td colspan="3" class="px-4 py-6 text-center text-gray-500">No attributes found.</td>
                    </tr>
                `);
            }

            function loadList(page = 1) {
                currentPage = page;

                if (req) {
                    req.abort();
                }

                loadingRow();

                req = $.get("{{ route('store-panel.attributes.fetch') }}", {
                        page: currentPage,
                        q: currentQ
                    })
                    .done(res => {
                        if (!res?.ok) {
                            toast("Failed to load attributes", "error");
                            emptyRow();
                            return;
                        }

                        if (!res.rows_html || parseInt(res.total || 0, 10) === 0) {
                            emptyRow();
                        } else {
                            $("#attributeTbody").html(res.rows_html);
                        }

                        $("#paginationWrap").html(res.pagination_html || "");
                        $("#totalText").text(`${res.total || 0} total`);
                    })
                    .fail((xhr, status) => {
                        if (status === "abort") return;

                        toast("Failed to load attributes", "error");
                        emptyRow();
                        $("#paginationWrap").html("");
                        $("#totalText").text("0 total");
                    });
            }

            loadList(1);

            $("#searchInput").on("input", function() {
                clearTimeout(searchTimer);

                searchTimer = setTimeout(() => {
                    currentQ = $(this).val().trim();
                    loadList(1);
                }, 300);
            });

            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();

                const p = parseInt($(this).attr("data-page"), 10);

                if (!isNaN(p) && p > 0) {
                    loadList(p);
                }
            });

            $("#btnOpenCreate").on("click", function() {
                openModal("create");
            });

            $("#attributeForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const id = $("#attribute_id").val();
                const isEdit = !!id;

                const payload = {
                    name: $("#attribute_name").val().trim()
                };

                if (isEdit) {
                    payload._method = "PUT";
                }

                const url = isEdit ?
                    `{{ url('/store-erp/attributes') }}/${id}` :
                    `{{ route('store-panel.attributes.store') }}`;

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url: url,
                        method: "POST",
                        data: payload,
                    })
                    .done(res => {
                        if (!res?.ok) {
                            toast(res?.message || "Something went wrong", "error");
                            return;
                        }

                        toast(res.message || (isEdit ? "Updated" : "Created"));
                        closeModal();
                        loadList(currentPage);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Please fix the errors", "error");
                        } else {
                            toast(xhr.responseJSON?.message || "Request failed", "error");
                        }
                    })
                    .always(() => {
                        $("#btnSave").prop("disabled", false).removeClass("opacity-60");
                    });
            });

            $(document).on("click", "[data-edit]", function() {
                openModal("edit", {
                    id: $(this).data("id"),
                    name: $(this).data("name")
                });
            });

            $(document).on("click", "[data-delete]", function() {
                const id = $(this).data("id");
                const name = $(this).data("name");

                confirmToast(`Delete attribute "${name}"?`, function() {
                    $.ajax({
                            url: `{{ url('/store-erp/attributes') }}/${id}`,
                            method: "POST",
                            data: {
                                _method: "DELETE"
                            }
                        })
                        .done(res => {
                            if (!res?.ok) {
                                toast(res?.message || "Delete failed", "error");
                                return;
                            }

                            toast(res.message || "Deleted");
                            loadList(currentPage);
                        })
                        .fail(xhr => {
                            toast(xhr.responseJSON?.message || "Delete failed");
                        });
                });
            });
        })();
    </script>
@endpush
