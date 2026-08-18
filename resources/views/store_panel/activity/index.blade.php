@extends('store-panel::layouts.app')
@section('title','Activity Log')
@section('content')
<div class="p-4 md:p-6 space-y-4">
 <div class="flex flex-wrap items-center justify-between gap-3"><div><h1 class="text-2xl font-black text-slate-900">Store Activity</h1><p class="text-sm text-slate-500">POS, purchase, login and Store Panel change history.</p></div></div>
 <form class="grid gap-2 rounded-xl border bg-white p-3 md:grid-cols-4"><input name="q" value="{{ $q }}" class="rounded-lg border px-3 py-2" placeholder="Search activity"><select name="module" class="rounded-lg border px-3 py-2"><option value="">All modules</option>@foreach($modules as $m)<option value="{{ $m }}" @selected($module===$m)>{{ ucfirst($m) }}</option>@endforeach</select><input name="action" value="{{ $action }}" class="rounded-lg border px-3 py-2" placeholder="Action"><button class="rounded-lg bg-slate-900 px-4 py-2 font-bold text-white">Filter</button></form>
 <div class="overflow-x-auto rounded-xl border bg-white"><table class="min-w-full text-sm"><thead class="bg-slate-50 text-left"><tr><th class="p-3">Time</th><th class="p-3">Actor</th><th class="p-3">Module</th><th class="p-3">Action</th><th class="p-3">Description / Route</th><th class="p-3">IP</th></tr></thead><tbody>@forelse($logs as $l)<tr class="border-t"><td class="p-3 whitespace-nowrap">{{ optional($l->occurred_at)->format('Y-m-d H:i:s') }}</td><td class="p-3">{{ $l->actor_type }} #{{ $l->actor_id }}</td><td class="p-3 font-bold">{{ $l->module }}</td><td class="p-3">{{ $l->action }}</td><td class="p-3"><div class="font-semibold">{{ $l->description }}</div><div class="text-xs text-slate-500">{{ $l->route_name }} @if($l->reference_no) • {{ $l->reference_no }} @endif</div></td><td class="p-3">{{ $l->ip_address }}</td></tr>@empty<tr><td colspan="6" class="p-8 text-center text-slate-500">No activity found.</td></tr>@endforelse</tbody></table></div>
 {{ $logs->links() }}
</div>
@endsection
