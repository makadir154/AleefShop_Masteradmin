@if($menus->lastPage()>1)<div class="flex gap-1">@for($p=1;$p<=$menus->lastPage();$p++)<button class="btn-primary" data-page="{{ $p }}">{{ $p }}</button>@endfor</div>@endif
