@php
    $store = \App\StorePanel\Helpers\storeConfigHelper::store();
@endphp
<section class="rapid-report-paper border-2 border-gray-300 bg-white p-5 shadow-sm md:p-8">
  <header class="mb-5 border-b-2 border-gray-900 pb-4 text-center">
    <h2 class="text-2xl font-black">{{ $store?->name ?? config('app.name') }}</h2>
    @if($store?->address)<div class="text-xs text-gray-500">{{ $store->address }}</div>@endif
    <h3 class="mt-3 text-xl font-black">{{ $title }}</h3>
    <div class="text-sm text-gray-600">{{ $result['range']??'' }}</div>
  </header>
  @if(($result['layout']??'table')==='sections')
    @forelse($result['sections']??[] as $section)
      <div class="mb-7 break-inside-avoid"><div class="mb-2 flex items-end justify-between border-b pb-2"><h4 class="font-black">{{ $section['title']??'' }}</h4>@if(!empty($section['meta']))<div class="text-xs">@foreach($section['meta'] as $k=>$v)<span class="ml-3"><b>{{ $k }}:</b> {{ is_numeric($v)?number_format((float)$v,2):$v }}</span>@endforeach</div>@endif</div>
      @include('store-panel::reports.rapid.partials.table',['headings'=>$section['headings']??[],'rows'=>$section['rows']??[],'money'=>$section['money_headings']??[]])
      @if(!empty($section['summary']))<div class="mt-2 flex flex-wrap justify-end gap-4 text-sm">@foreach($section['summary'] as $k=>$v)<span><b>{{ $k }}:</b> {{ is_numeric($v)?number_format((float)$v,2):$v }}</span>@endforeach</div>@endif</div>
    @empty<div class="p-10 text-center text-gray-400">No data found.</div>@endforelse
  @else
    @include('store-panel::reports.rapid.partials.table',['headings'=>$result['headings']??[],'rows'=>$result['rows']??[],'money'=>$result['money_headings']??[]])
  @endif
  @if(!empty($result['summary']))<div class="mt-5 flex flex-wrap justify-end gap-3 border-t-2 pt-3">@foreach($result['summary'] as $k=>$v)<div class="min-w-36 border bg-gray-50 px-3 py-2 text-right"><div class="text-[10px] font-bold uppercase text-gray-500">{{ $k }}</div><div class="font-black">{{ is_numeric($v)?number_format((float)$v,2):$v }}</div></div>@endforeach</div>@endif
  <footer class="mt-8 flex justify-between border-t pt-3 text-[10px] text-gray-400"><span>Generated: {{ now()->format('d M Y h:i A') }}</span><span>{{ $title }}</span></footer>
</section>
<style>@media print{.rapid-report-paper{border:0!important;box-shadow:none!important;padding:0!important}.break-inside-avoid{break-inside:avoid}thead{display:table-header-group}tr{break-inside:avoid}}</style>
