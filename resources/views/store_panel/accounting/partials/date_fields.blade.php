<div class="md:col-span-2">
    <label class="block text-sm font-medium mb-2">Date Range</label>
    <select name="date_range" class="rapid-date-range w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
        @foreach($dateModes as $value => $label)
            <option value="{{ $value }}" @selected(($range['mode'] ?? 'this_month') === $value)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="rapid-custom-range {{ ($range['mode'] ?? null) === 'custom' ? '' : 'hidden' }}">
    <label class="block text-sm font-medium mb-2">From Date</label>
    <input type="date" name="from_date" value="{{ request('from_date', $range['from_date'] ?? $fromDate->toDateString()) }}"
        class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
</div>
<div class="rapid-custom-range {{ ($range['mode'] ?? null) === 'custom' ? '' : 'hidden' }}">
    <label class="block text-sm font-medium mb-2">To Date</label>
    <input type="date" name="to_date" value="{{ request('to_date', $range['to_date'] ?? $toDate->toDateString()) }}"
        class="w-full h-10 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
</div>

@once
    @push('script')
        <script>
            document.addEventListener('change', function (event) {
                if (!event.target.classList.contains('rapid-date-range')) return;
                const form = event.target.closest('form') || document;
                form.querySelectorAll('.rapid-custom-range').forEach(function (el) {
                    el.classList.toggle('hidden', event.target.value !== 'custom');
                });
            });
        </script>
    @endpush
@endonce
