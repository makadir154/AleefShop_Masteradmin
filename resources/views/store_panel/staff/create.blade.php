@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto bg-gray-50 p-4 lg:p-6">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto max-w-4xl space-y-4">

            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <a href="{{ route('store-panel.staff.index') }}"
                        class="inline-flex h-9 w-9 items-center justify-center border border-gray-300 bg-white text-sm font-bold hover:bg-gray-100">
                        ←
                    </a>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-gray-900">Add Staff</h1>
                        <p class="text-xs font-medium text-gray-500">Create new employee record.</p>
                    </div>
                </div>

                <a href="{{ route('store-panel.staff.index') }}"
                    class="inline-flex h-9 items-center justify-center border border-gray-300 bg-white px-4 text-xs font-bold text-gray-700 hover:bg-gray-100">
                    Staff List
                </a>
            </div>

            <div class="border border-gray-300 bg-white">
                <div class="border-b border-gray-200 px-5 py-3">
                    <h3 class="text-sm font-bold text-gray-900">Employee Information</h3>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Staff data will be saved into vendor_employees table.
                    </p>
                </div>

                <form id="staffForm" class="p-5" enctype="multipart/form-data">
                    @csrf

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">First Name <span
                                    class="text-red-600">*</span></label>
                            <input name="f_name" type="text" value="{{ old('f_name') }}" placeholder="First name"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="f_name"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Last Name</label>
                            <input name="l_name" type="text" value="{{ old('l_name') }}" placeholder="Last name"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="l_name"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Designation <span
                                    class="text-red-600">*</span></label>
                            <select name="designation_id"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                                <option value="">Select designation</option>
                                @foreach ($roles as $r)
                                    <option value="{{ $r->id }}" @selected(old('designation_id') == $r->id)>
                                        {{ $r->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 hidden text-xs text-red-600" data-err="designation_id"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Monthly Salary <span
                                    class="text-red-600">*</span></label>
                            <input name="monthly_salary" type="number" step="0.01" min="0"
                                value="{{ old('monthly_salary', 0) }}"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="monthly_salary"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Phone</label>
                            <input name="phone" type="text" value="{{ old('phone') }}" placeholder="Phone number"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="phone"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Email</label>
                            <input name="email" type="email" value="{{ old('email') }}" placeholder="Email address"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="email"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Joining Date</label>
                            <input name="joining_date" type="date" value="{{ old('joining_date') }}"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="joining_date"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Status <span
                                    class="text-red-600">*</span></label>
                            <select name="status"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                                <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                                <option value="on_leave" @selected(old('status') === 'on_leave')>On Leave</option>
                                <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                            </select>
                            <p class="mt-1 hidden text-xs text-red-600" data-err="status"></p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-bold text-gray-700">Address</label>
                            <textarea name="address" rows="3" placeholder="Address"
                                class="w-full border border-gray-300 p-3 text-sm font-medium outline-none focus:border-gray-700">{{ old('address') }}</textarea>
                            <p class="mt-1 hidden text-xs text-red-600" data-err="address"></p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-bold text-gray-700">Photo</label>
                            <input name="photo" type="file" accept="image/*"
                                class="h-9 w-full border border-gray-300 px-3 pt-1 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 text-xs text-gray-500">Allowed: jpg, jpeg, png, webp. Max 4MB.</p>
                            <p class="mt-1 hidden text-xs text-red-600" data-err="photo"></p>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-end gap-2 border-t border-gray-200 pt-4">
                        <a href="{{ route('store-panel.staff.index') }}"
                            class="inline-flex h-9 items-center justify-center border border-gray-300 bg-white px-5 text-xs font-bold text-gray-700 hover:bg-gray-100">
                            Cancel
                        </a>

                        <button type="submit" id="btnSave"
                            class="inline-flex h-9 items-center justify-center bg-gray-900 px-6 text-xs font-bold text-white hover:bg-gray-700">
                            Save Staff
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
@endsection

@push('script')
    <script>
        (function() {
            $.ajaxSetup({
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const color = type === "error" ?
                    "border-red-300 text-red-700" :
                    "border-green-300 text-green-700";

                const $t = $(`
                    <div class="flex items-center justify-between gap-3 border bg-white px-4 py-3 text-sm font-semibold shadow ${color}">
                        <div>${msg}</div>
                        <button type="button" class="text-gray-500 hover:text-gray-900">✕</button>
                    </div>
                `);

                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();

                Object.keys(errors || {}).forEach(function(key) {
                    $(`[data-err="${key}"]`).removeClass("hidden").text(errors[key][0]);
                });
            }

            $("#staffForm").on("submit", function(e) {
                e.preventDefault();

                clearErrors();

                const fd = new FormData(this);

                $("#btnSave")
                    .prop("disabled", true)
                    .addClass("opacity-60")
                    .text("Saving...");

                $.ajax({
                        url: "{{ route('store-panel.staff.store') }}",
                        method: "POST",
                        data: fd,
                        processData: false,
                        contentType: false,
                    })
                    .done(function(res) {
                        if (!res.ok) {
                            toast("Something went wrong", "error");
                            return;
                        }

                        toast(res.message || "Staff saved successfully.");
                        setTimeout(() => {
                            window.location.href = "{{ route('store-panel.staff.index') }}";
                        }, 500);
                    })
                    .fail(function(xhr) {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Please fix the errors.", "error");
                        } else {
                            toast(xhr.responseJSON?.message || "Request failed.", "error");
                        }
                    })
                    .always(function() {
                        $("#btnSave")
                            .prop("disabled", false)
                            .removeClass("opacity-60")
                            .text("Save Staff");
                    });
            });
        })();
    </script>
@endpush
