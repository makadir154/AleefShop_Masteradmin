<div class="overflow-x-auto report-table-wrap"><table class="w-full border-collapse text-xs"><thead><tr>@foreach($headings as $heading)<th class="border bg-gray-100 px-2 py-1 text-left font-black">{{ $heading }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $row)
<tr data-report-row>
    @foreach($headings as $heading)
        @php
            $value = $row[$heading] ?? '';
            $isMoney = in_array($heading, $money ?? [], true);
        @endphp
        <td class="border {{ $isMoney ? 'text-right tabular-nums' : '' }}">{{ is_numeric($value) && $isMoney ? number_format((float) $value, 2) : $value }}</td>
    @endforeach
</tr>
@empty
<tr><td colspan="{{ count($headings) }}" class="border p-8 text-center text-gray-400">No data found for selected filters.</td></tr>
@endforelse
</tbody></table></div>
