<form method="GET" class="rs-report-toolbar no-print border-2 border-gray-200 bg-white p-4">
    @foreach(request()->except(['date_range','from_date','to_date','page']) as $key=>$value)
        @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
    @endforeach
    <div class="grid gap-3 md:grid-cols-6 items-end">
        <div class="md:col-span-2">
            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500">Date Range</label>
            <select name="date_range" id="dateRangeMode" class="h-10 w-full border-2 border-gray-200 px-3">
                @foreach($dateModes as $value=>$label)<option value="{{ $value }}" @selected($range['mode']===$value)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="custom-range {{ $range['mode']==='custom'?'':'hidden' }}">
            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500">From</label>
            <input type="date" name="from_date" value="{{ request('from_date',$range['from_date']) }}" class="h-10 w-full border-2 border-gray-200 px-3">
        </div>
        <div class="custom-range {{ $range['mode']==='custom'?'':'hidden' }}">
            <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-gray-500">To</label>
            <input type="date" name="to_date" value="{{ request('to_date',$range['to_date']) }}" class="h-10 w-full border-2 border-gray-200 px-3">
        </div>
        <button class="h-10 bg-green-900 px-5 font-semibold text-white">Generate</button>
        <a href="{{ url()->current() }}" class="h-10 border-2 border-gray-900 px-5 flex items-center justify-center font-semibold">Reset</a>
    </div>
</form>
@push('script')
<script>document.addEventListener('change',e=>{if(e.target.id==='dateRangeMode'){document.querySelectorAll('.custom-range').forEach(x=>x.classList.toggle('hidden',e.target.value!=='custom'));}});</script>
@endpush
