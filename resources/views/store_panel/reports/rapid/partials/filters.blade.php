<div class="sp-rapid-filter-row">
@foreach($fields as $field)
    @php
        $type = $field['type'] ?? 'text';
        $name = $field['name'] ?? '';
        $value = request($name, $field['default'] ?? '');
    @endphp

    @if($type === 'period')
        @php
            $dateMode = request('date_mode', '');
        @endphp
        <div class="sp-field sp-period-mode">
            <label for="rapid-date-mode">{{ $field['label'] ?? 'Date Range' }}</label>
            <select id="rapid-date-mode" name="date_mode" data-no-search data-report-date-mode>
                <option value="">Select Date Range</option>
                <option value="monthly" @selected($dateMode === 'monthly')>Monthly</option>
                <option value="yearly" @selected($dateMode === 'yearly')>Yearly</option>
                <option value="custom" @selected($dateMode === 'custom')>Custom Date</option>
                <option value="today" @selected($dateMode === 'today')>Today</option>
            </select>
        </div>

        <div class="sp-field" data-period-panel="monthly">
            <label for="rapid-month">Month</label>
            <input id="rapid-month" type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}">
        </div>

        <div class="sp-field" data-period-panel="yearly">
            <label for="rapid-year">Year</label>
            <select id="rapid-year" name="year" data-no-search>
                @for($year = now()->year + 1; $year >= now()->year - 15; $year--)
                    <option value="{{ $year }}" @selected((int) request('year', now()->year) === $year)>{{ $year }}</option>
                @endfor
            </select>
        </div>

        <div class="sp-field" data-period-panel="custom">
            <label for="rapid-from">From Date</label>
            <input id="rapid-from" type="date" name="from" value="{{ request('from', now()->startOfMonth()->toDateString()) }}">
        </div>

        <div class="sp-field" data-period-panel="custom">
            <label for="rapid-to">To Date</label>
            <input id="rapid-to" type="date" name="to" value="{{ request('to', now()->toDateString()) }}">
        </div>
    @elseif($type === 'select')
        <div class="sp-field">
            <label for="rapid-{{ $name }}">{{ $field['label'] }}</label>
            <select id="rapid-{{ $name }}" name="{{ $name }}" class="searchable" data-searchable data-placeholder="{{ $field['placeholder'] ?? 'Select' }}">
                <option value="">{{ $field['placeholder'] ?? 'Select' }}</option>
                @foreach($options[$field['source']] ?? [] as $option)
                    <option value="{{ $option['id'] }}" @selected((string) $value === (string) $option['id'])>{{ $option['text'] }}</option>
                @endforeach
            </select>
        </div>
    @elseif($type === 'check')
        <label class="sp-report-check">
            <input type="hidden" name="{{ $name }}" value="0">
            <input type="checkbox" name="{{ $name }}" value="1" @checked(request()->has($name) ? request()->boolean($name) : ($field['default'] ?? false))>
            <span>{{ $field['label'] }}</span>
        </label>
    @elseif($type === 'radio')
        <fieldset class="sp-report-radio">
            <legend>{{ $field['label'] }}</legend>
            <div>
                @foreach($field['options'] as $optionValue => $optionLabel)
                    <label><input type="radio" name="{{ $name }}" value="{{ $optionValue }}" @checked((string) $value === (string) $optionValue)> {{ $optionLabel }}</label>
                @endforeach
            </div>
        </fieldset>
    @elseif($type === 'month')
        <div class="sp-field">
            <label for="rapid-{{ $name }}">{{ $field['label'] }}</label>
            <input id="rapid-{{ $name }}" type="month" name="{{ $name }}" value="{{ request($name, now()->format('Y-m')) }}">
        </div>
    @elseif($type === 'date')
        <div class="sp-field">
            <label for="rapid-{{ $name }}">{{ $field['label'] }}</label>
            <input id="rapid-{{ $name }}" type="date" name="{{ $name }}" value="{{ request($name, now()->toDateString()) }}">
        </div>
    @endif
@endforeach
</div>
