@if($items->lastPage() > 1)
<div class="flex gap-1">@for($p=max(1,$items->currentPage()-2);$p<=min($items->lastPage(),$items->currentPage()+2);$p++)<button type="button" class="sp-btn {{ $p===$items->currentPage()?'active':'' }}" data-page="{{ $p }}">{{ $p }}</button>@endfor</div>
@endif
