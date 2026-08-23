@extends('store-panel::layouts.app')

@section('content')
<div class="flex-1 overflow-auto p-4 lg:p-8">
    <div class="mx-auto space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Staff Advance</h1>
                <p class="text-gray-500 mt-1">
                    Manage staff salary advances (linked with accounts)
                </p>
            </div>

            <a href="{{ route('store-panel.staff_advances.create') }}"
               class="inline-flex items-center gap-2 h-10 px-6 font-medium text-white bg-green-900 hover:bg-gray-800 transition">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Add Advance
            </a>
        </div>

        {{-- Search --}}
        <div class="border-2 border-gray-200 bg-white p-4">
            <div class="flex flex-col md:flex-row gap-4 items-center">
                <input type="text" id="search"
                       placeholder="Search by staff, month, date, amount, account..."
                       class="w-full h-10 px-4 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">

                <div class="text-sm text-gray-500 whitespace-nowrap">
                    Total: <span id="totalRows" class="font-bold">0</span>
                </div>
            </div>
        </div>

        {{-- Table --}}
        <div class="border-2 border-gray-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-gray-100 text-gray-900">
                        <tr>
                            <th class="px-4 py-3 font-bold">SL</th>
                            <th class="px-4 py-3 font-bold">Date</th>
                            <th class="px-4 py-3 font-bold">Salary Month</th>
                            <th class="px-4 py-3 font-bold">Staff</th>
                            <th class="px-4 py-3 font-bold">Account</th>
                            <th class="px-4 py-3 font-bold text-right">Amount</th>
                            <th class="px-4 py-3 font-bold text-right">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="advanceTbody" class="divide-y divide-gray-200">
                        {{-- AJAX rows --}}
                    </tbody>
                </table>
            </div>

            <div id="advancePagination" class="p-4 border-t border-gray-200">
                {{-- AJAX pagination --}}
            </div>
        </div>

    </div>
</div>
@endsection

@push('script')
<script>
    let timer = null;

    function loadAdvances(url = "{{ route('store-panel.staff_advances.fetch') }}") {
        const q = $('#search').val();

        $.get(url, { q }, function (res) {
            if (!res.ok) return;

            $('#advanceTbody').html(res.rows_html);
            $('#advancePagination').html(res.pagination_html);
            $('#totalRows').text(res.total);
        });
    }

    // initial load
    loadAdvances();

    // search debounce
    $('#search').on('keyup', function () {
        clearTimeout(timer);
        timer = setTimeout(() => loadAdvances(), 350);
    });

    // pagination click
    $(document).on('click', '#advancePagination a', function (e) {
        e.preventDefault();
        loadAdvances($(this).attr('href'));
    });

    // delete
    $(document).on('click', '.btn-delete', function () {
        if (!confirm('Delete this advance?')) return;

        const url = $(this).data('url');

        $.ajax({
            url,
            method: 'DELETE',
            data: { _token: "{{ csrf_token() }}" },
            success(res) {
                if (res.ok) {
                    loadAdvances();
                } else {
                    alert(res.message || 'Failed');
                }
            }
        });
    });
</script>
@endpush
