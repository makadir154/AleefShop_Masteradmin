@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Product Bundles</h1>
                    <p class="text-gray-500">Create grocery bundles with real price, bundle sale price, cost, stock and profit.</p>
                </div>

                <a href="{{ route('store-panel.product-bundles.create') }}"
                    class="inline-flex items-center justify-center h-10 px-4 font-medium text-white bg-green-900 hover:bg-gray-800 transition-colors">
                    + Add Bundle
                </a>
            </div>

            <div class="border-1 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                        <div class="relative md:col-span-2">
                            <span class="absolute left-2 top-2.5 h-4 w-4 text-gray-500">🔍</span>
                            <input id="searchInput" type="text" placeholder="Search name / code / barcode"
                                class="w-full h-10 pl-8 border-1 border-gray-200 focus:outline-none focus:border-gray-900">
                        </div>

                        <select id="categorySelect" class="w-full h-10 px-3 border-1 border-gray-200 bg-white focus:outline-none focus:border-gray-900">
                            <option value="">All Categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>

                        <select id="statusSelect" class="w-full h-10 px-3 border-1 border-gray-200 bg-white focus:outline-none focus:border-gray-900">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="draft">Draft</option>
                        </select>

                        <select id="perPageSelect" class="w-full h-10 px-3 border-1 border-gray-200 bg-white focus:outline-none focus:border-gray-900">
                            @foreach ([10, 20, 30, 40, 50, 100] as $n)
                                <option value="{{ $n }}" @selected($n === 20)>{{ $n }} / page</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="p-6">
                    <div class="border-1 border-gray-200 overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-100 text-gray-900">
                                <tr>
                                    <th class="px-4 py-3 font-bold min-w-[230px]">Bundle</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px]">Items</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Real Price</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Bundle Price</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Cost</th>
                                    <th class="px-4 py-3 font-bold min-w-[120px] text-right">Profit</th>
                                    <th class="px-4 py-3 font-bold min-w-[110px] text-right">Available</th>
                                    <th class="px-4 py-3 font-bold min-w-[110px] text-right">Points</th>
                                    <th class="px-4 py-3 font-bold min-w-[110px]">Status</th>
                                    <th class="px-4 py-3 font-bold min-w-[150px] text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="bundleTbody" class="divide-y divide-gray-200">
                                {{-- AJAX rows --}}
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div class="text-sm text-gray-500" id="totalText">Loading...</div>
                        <div id="paginationWrap"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script')
<script>
(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });

    function toast(msg, type = 'success') {
        const color = type === 'error' ? 'border-red-200 text-red-700' : 'border-green-200 text-green-700';
        const $t = $(`<div class="px-4 py-3 border-1 ${color} text-sm bg-white shadow flex items-center justify-between gap-3"><div>${msg}</div><button>✕</button></div>`);
        $t.find('button').on('click', () => $t.remove());
        $('#toastContainer').append($t);
        setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
    }

    function confirmToast(message, onYes) {
        const $t = $(`<div class="px-4 py-3 border-1 border-gray-200 text-sm bg-white shadow max-w-sm">
            <div class="font-semibold text-gray-900 mb-1">Confirm Delete</div>
            <div class="text-gray-700 mb-3">${message}</div>
            <div class="flex gap-2 justify-end">
                <button type="button" class="px-3 h-9 border-1 border-gray-200 hover:bg-gray-50">Cancel</button>
                <button type="button" class="px-3 h-9 bg-red-700 text-white hover:bg-red-800">Yes, Delete</button>
            </div>
        </div>`);
        $t.find('button').eq(0).on('click', () => $t.remove());
        $t.find('button').eq(1).on('click', () => { $t.remove(); onYes && onYes(); });
        $('#toastContainer').append($t);
    }

    let currentPage = 1, req = null, timer = null;

    function loadList(page = 1) {
        currentPage = page;
        if (req) req.abort();
        $('#bundleTbody').html(`<tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">Loading bundles...</td></tr>`);
        req = $.get(`{{ route('store-panel.product-bundles.fetch') }}`, {
            page,
            q: $('#searchInput').val().trim(),
            category_id: $('#categorySelect').val(),
            status: $('#statusSelect').val(),
            per_page: $('#perPageSelect').val(),
        }).done(res => {
            if (!res?.ok) return toast('Failed to load bundles', 'error');
            $('#bundleTbody').html(res.rows_html || `<tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">No bundles found.</td></tr>`);
            $('#paginationWrap').html(res.pagination_html || '');
            $('#totalText').text(`${res.total || 0} total`);
        }).fail((xhr, status) => {
            if (status !== 'abort') toast('Failed to load bundles', 'error');
        });
    }

    loadList(1);

    $('#searchInput').on('input', function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadList(1), 300);
    });

    $('#categorySelect,#statusSelect,#perPageSelect').on('change', () => loadList(1));

    $(document).on('click', '[data-page]', function (e) {
        e.preventDefault();
        const p = parseInt($(this).attr('data-page'), 10);
        if (p > 0) loadList(p);
    });

    $(document).on('click', '[data-delete]', function () {
        const id = $(this).data('id');
        const name = $(this).data('name') || 'this bundle';
        confirmToast(`Delete bundle "${name}"?`, function () {
            $.ajax({ url: `{{ url('/store-erp/product-bundles') }}/${id}`, method: 'POST', data: { _method: 'DELETE' } })
                .done(res => {
                    if (!res?.ok) return toast(res?.message || 'Delete failed', 'error');
                    toast(res.message || 'Bundle deleted');
                    loadList(currentPage);
                })
                .fail(xhr => toast(xhr.responseJSON?.message || 'Delete failed', 'error'));
        });
    });
})();
</script>
@endpush
