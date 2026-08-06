@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <div class="max-w-3xl mx-auto space-y-6">

            <div>
                <h1 class="text-3xl font-bold tracking-tight text-gray-900">Restaurant Information</h1>
                <p class="text-gray-500 mt-1">Update your restaurant profile details.</p>
            </div>

            @if (session('success'))
                <div class="border-2 border-green-200 bg-green-50 p-4 text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="border-2 border-red-200 bg-red-50 p-4 text-red-800">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('store-panel.restaurant-settings.update') }}" enctype="multipart/form-data"
                class="border-2 border-gray-200 bg-white">
                @csrf
                @method('PUT')

                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Details</h3>
                </div>

                <div class="p-6 space-y-5">

                    <div>
                        <label class="block text-sm font-medium mb-2">Restaurant Name <span
                                class="text-red-600">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $setting?->name) }}"
                            class="w-full h-11 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Address</label>
                        <input type="text" name="address" value="{{ old('address', $setting?->address) }}"
                            class="w-full h-11 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium mb-2">Mobile</label>
                            <input type="text" name="mobile" value="{{ old('mobile', $setting?->mobile) }}"
                                class="w-full h-11 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium mb-2">Email</label>
                            <input type="email" name="email" value="{{ old('email', $setting?->email) }}"
                                class="w-full h-11 px-3 border-2 border-gray-200 focus:border-gray-900 focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-2">Logo</label>

                        <div class="flex items-center gap-4">
                            <div
                                class="w-20 h-20 border-2 border-gray-200 flex items-center justify-center overflow-hidden bg-gray-50">
                                @if ($setting?->logo_path)
                                    <img src="{{ asset($setting->logo_path) }}" class="w-full h-full object-cover"
                                        alt="Logo">
                                @else
                                    <span class="text-xs text-gray-500">No Logo</span>
                                @endif
                            </div>

                            <div class="flex-1">
                                <input type="file" name="logo" accept="image/*"
                                    class="w-full border-2 border-gray-200 p-2">
                                <div class="text-xs text-gray-500 mt-1">JPG/PNG/WEBP up to 2MB</div>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="p-6 border-t border-gray-200 flex justify-end">
                    <button class="h-11 px-6 font-medium text-white bg-green-900 hover:bg-gray-800">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
