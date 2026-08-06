@if(session('success')) <div class="p-4 rounded-xl bg-emerald-50 text-emerald-700 font-bold">{{ session('success') }}</div> @endif
@if(session('error')) <div class="p-4 rounded-xl bg-red-50 text-red-700 font-bold">{{ session('error') }}</div> @endif
@if($errors->any()) <div class="p-4 rounded-xl bg-red-50 text-red-700"><b>Validation error:</b> {{ $errors->first() }}</div> @endif
