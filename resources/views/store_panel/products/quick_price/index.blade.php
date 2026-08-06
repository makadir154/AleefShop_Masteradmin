@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Quick Sell Price Update</h1>
                    <p class="text-gray-500">Search products and update sell price instantly (single or bulk).</p>
                </div>

                <div class="flex gap-2">
                    <button id="saveAllBtn"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                        Save All Changed
                    </button>

                    <a href="{{ route('store-panel.products.index') }}"
                        class="inline-flex items-center justify-center h-10 px-4 font-medium border-1 border-gray-200 hover:bg-gray-50 transition-colors">
                        Back to Products
                    </a>
                </div>
            </div>

            <div class="border-1 border-gray-200 bg-white">
                {{-- Filters --}}
                <div class="p-6 border-b border-gray-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="flex flex-col md:flex-row gap-3 w-full lg:w-auto">

                        <div class="relative w-full md:w-[320px]">
                            <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                            <input id="searchInput" type="text" placeholder="Search name / sku / code / barcode..."
                                class="w-full h-10 pl-8 border-1 border-gray-200 focus:outline-none focus:border-gray-900">
                        </div>

                        <div class="w-full md:w-[240px]">
                            <select id="categorySelect"
                                class="w-full h-10 px-3 border-1 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                <option value="">All Categories</option>
                                @foreach ($categories as $c)
                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="w-full md:w-[160px]">
                            <select id="perPageSelect"
                                class="w-full h-10 px-3 border-1 border-gray-200 focus:outline-none focus:border-gray-900 bg-white">
                                @foreach ([10, 20, 30, 40, 50, 100] as $n)
                                    <option value="{{ $n }}" @selected($n == 20)>{{ $n }} /
                                        page</option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                    <div class="flex items-center gap-3">
                        <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                        <div class="text-xs text-gray-400" id="changedCount">0 changed</div>
                    </div>
                </div>

                {{-- Table --}}
                <div class="p-6">
                    <div class="border-1 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Product</th>
                                    <th class="px-4 py-3 font-bold">Code</th>
                                    <th class="px-4 py-3 font-bold">Barcode</th>
                                    <th class="px-4 py-3 font-bold">Category</th>
                                    <th class="px-4 py-3 font-bold">Current Sell Price</th>
                                    <th class="px-4 py-3 font-bold">New Sell Price</th>
                                    <th class="px-4 py-3 font-bold text-right">Action</th>
                                </tr>
                            </thead>

                            <tbody id="tbody" class="divide-y divide-gray-200">
                                {{-- AJAX rows --}}
                            </tbody>
                        </table>
                    </div>

                    <div id="paginationWrap" class="mt-4"></div>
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
                const base = "px-4 py-3 border-1 text-sm bg-white shadow";
                const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
                    <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button>
                </div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            let currentPage = 1;
            let currentQ = "";
            let currentCategory = "";
            let currentPerPage = 20;
            let req = null;

            // store changed items: {id: price}
            const changed = new Map();

            function refreshChangedUI() {
                $("#changedCount").text(`${changed.size} changed`);
                $("#saveAllBtn").prop("disabled", changed.size === 0)
                    .toggleClass("opacity-50", changed.size === 0);
            }

            function loadList(page = 1) {
                currentPage = page;
                if (req) req.abort();

                $("#tbody").html(
                    `<tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Loading...</td></tr>`
                );

                req = $.get("{{ route('store-panel.products.quick_price.fetch') }}", {
                        page: currentPage,
                        q: currentQ,
                        category_id: currentCategory,
                        per_page: currentPerPage,
                    })
                    .done(res => {
                        if (!res.ok) return toast("Failed to load", "error");
                        $("#tbody").html(res.rows_html);
                        $("#paginationWrap").html(res.pagination_html);
                        $("#totalText").text(`${res.total} total`);

                        // re-apply changed values to inputs after reload
                        changed.forEach((price, id) => {
                            const $input = $(`input[data-price-input="${id}"]`);
                            if ($input.length) {
                                $input.val(price);
                                $input.closest("tr").addClass("bg-yellow-50");
                            }
                        });

                        refreshChangedUI();
                    })
                    .fail(() => toast("Failed to load", "error"));
            }

            // initial
            loadList(1);
            refreshChangedUI();

            // Search debounce
            let t = null;
            $("#searchInput").on("input", function() {
                clearTimeout(t);
                t = setTimeout(() => {
                    currentQ = $(this).val().trim();
                    loadList(1);
                }, 300);
            });

            // Category
            $("#categorySelect").on("change", function() {
                currentCategory = $(this).val();
                loadList(1);
            });

            // Per page
            $("#perPageSelect").on("change", function() {
                currentPerPage = parseInt($(this).val(), 10) || 20;
                loadList(1);
            });

            // Pagination
            $(document).on("click", "[data-page]", function(e) {
                e.preventDefault();
                const p = parseInt($(this).attr("data-page"), 10);
                if (!isNaN(p)) loadList(p);
            });

            // Track changes
            $(document).on("input", "[data-price-input]", function() {
                const id = parseInt($(this).attr("data-price-input"), 10);
                const v = $(this).val();

                // allow empty -> remove change
                if (v === "" || isNaN(parseFloat(v))) {
                    changed.delete(id);
                    $(this).closest("tr").removeClass("bg-yellow-50");
                    refreshChangedUI();
                    return;
                }

                changed.set(id, v);
                $(this).closest("tr").addClass("bg-yellow-50");
                refreshChangedUI();
            });

            // Single save
            $(document).on("click", "[data-save-one]", function() {
                const id = parseInt($(this).attr("data-save-one"), 10);
                const $input = $(`input[data-price-input="${id}"]`);
                const price = parseFloat($input.val());

                if (isNaN(price) || price < 0) return toast("Invalid price", "error");

                const $btn = $(this);
                $btn.prop("disabled", true).addClass("opacity-50");

                $.post(`{{ url('products/quick-price') }}/${id}/update`, {
                        sell_price: price
                    })
                    .done(res => {
                        if (!res.ok) return toast("Update failed", "error");
                        toast(res.message || "Updated");
                        // update current label
                        $(`span[data-current-price="${id}"]`).text(res.sell_price);
                        changed.delete(id);
                        $input.closest("tr").removeClass("bg-yellow-50");
                        refreshChangedUI();
                    })
                    .fail(() => toast("Update failed", "error"))
                    .always(() => $btn.prop("disabled", false).removeClass("opacity-50"));
            });

            // Bulk save
            $("#saveAllBtn").on("click", function() {
                if (changed.size === 0) return;

                const items = [];
                changed.forEach((sell_price, id) => {
                    const p = parseFloat(sell_price);
                    if (!isNaN(p) && p >= 0) items.push({
                        id,
                        sell_price: p
                    });
                });

                if (items.length === 0) return toast("No valid changes", "error");

                const $btn = $(this);
                $btn.prop("disabled", true).addClass("opacity-50");

                $.post(`{{ route('store-panel.products.quick_price.bulk') }}`, {
                        items
                    })
                    .done(res => {
                        if (!res.ok) return toast("Bulk update failed", "error");
                        toast(res.message || "Bulk updated");
                        // refresh list so all current prices update
                        changed.clear();
                        refreshChangedUI();
                        loadList(currentPage);
                    })
                    .fail(() => toast("Bulk update failed", "error"))
                    .always(() => $btn.prop("disabled", false).removeClass("opacity-50"));
            });

        })();
    </script>
@endpush
