@if($items->lastPage()>1)<div class="flex gap-1">@for($p=1;$p<=$items->lastPage();$p++)<button class="btn-primary" data-page="{{ $p }}">{{ $p }}</button>@endfor</div>@endif
