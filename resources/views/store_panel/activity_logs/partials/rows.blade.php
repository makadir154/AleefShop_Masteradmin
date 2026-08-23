@forelse($items as $log)
<tr>
    <td class="font-mono font-bold">{{ $items->firstItem() + $loop->index }}</td>
    <td class="whitespace-nowrap">{{ optional($log->created_at)->format('d-M-Y H:i:s') }}</td>
    <td><div class="font-semibold">{{ $log->actor_name ?: 'Unknown' }}</div><div class="sp-muted">{{ $log->actor_type }} #{{ $log->actor_id }}</div></td>
    <td>{{ ucfirst($log->event_type) }}</td>
    <td><span class="sp-badge">{{ $log->method }}</span></td>
    <td>{{ $log->description }}</td>
    <td><div class="max-w-[240px] truncate" title="{{ $log->route_name }}">{{ $log->route_name ?: '-' }}</div></td>
    <td>{{ $log->response_status }}</td>
    <td>{{ $log->ip_address }}</td>
    <td class="text-right">{{ number_format((int)$log->duration_ms) }} ms</td>
    <td><button type="button" class="sp-btn" data-log-detail="{{ base64_encode(json_encode($log->request_data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)) }}">View</button></td>
</tr>
@empty
<tr><td colspan="11" class="text-center text-gray-500">No activity found.</td></tr>
@endforelse
