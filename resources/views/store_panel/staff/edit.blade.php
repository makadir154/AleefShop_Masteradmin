@extends('store-panel::layouts.app')

@section('content')
    @php
        $fName = old('f_name', $staff->f_name ?? '');
        $lName = old('l_name', $staff->l_name ?? '');

        $staffStatus = old('status', $staff->staff_status ?? 'active');

        if (is_numeric($staffStatus)) {
            $staffStatus = (int) $staffStatus === 1 ? 'active' : 'inactive';
        }

        $photo = $staff->photo_path ?? $staff->image ?? null;
    @endphp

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
                        <h1 class="text-xl font-bold tracking-tight text-gray-900">Edit Staff</h1>
                        <p class="text-xs font-medium text-gray-500">
                            {{ $staff->employee_code ?? 'Employee record' }}
                        </p>
                    </div>
                </div>

                <a href="{{ route('store-panel.staff.index') }}"
                    class="inline-flex h-9 items-center justify-center border border-gray-300 bg-white px-4 text-xs font-bold text-gray-700 hover:bg-gray-100">
                    Staff List
                </a>
            </div>

            <div class="border border-gray-300 bg-white">
                <div class="flex items-center justify-between gap-4 border-b border-gray-200 px-5 py-3">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Employee Information</h3>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Update staff data saved in vendor_employees table.
                        </p>
                    </div>

                    <div class="h-12 w-12 overflow-hidden border border-gray-300 bg-gray-50 flex items-center justify-center">
                        @if ($photo)
                            <img src="{{ asset($photo) }}" class="h-full w-full object-cover" alt="photo">
                        @else
                            <span class="text-xs font-bold text-gray-500">IMG</span>
                        @endif
                    </div>
                </div>

                <form id="staffEditForm" class="p-5" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">
                                First Name <span class="text-red-600">*</span>
                            </label>
                            <input name="first_name" type="text" value="{{ $firstName }}"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="first_name"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Last Name</label>
                            <input name="last_name" type="text" value="{{ $lastName }}"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="last_name"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">
                                Designation <span class="text-red-600">*</span>
                            </label>
                            <select name="designation_id"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                                <option value="">Select designation</option>
                                @foreach ($roles as $r)
                                    <option value="{{ $r->id }}" @selected(old('designation_id', $staff->designation_id) == $r->id)>
                                        {{ $r->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 hidden text-xs text-red-600" data-err="designation_id"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">
                                Monthly Salary <span class="text-red-600">*</span>
                            </label>
                            <input name="monthly_salary" type="number" step="0.01" min="0"
                                value="{{ old('monthly_salary', $staff->monthly_salary ?? 0) }}"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="monthly_salary"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Phone</label>
                            <input name="phone" type="text" value="{{ old('phone', $staff->phone) }}"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="phone"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Email</label>
                            <input name="email" type="email" value="{{ old('email', $staff->email) }}"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="email"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Joining Date</label>
                            <input name="joining_date" type="date"
                                value="{{ old('joining_date', optional($staff->joining_date)->format('Y-m-d')) }}"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                            <p class="mt-1 hidden text-xs text-red-600" data-err="joining_date"></p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">
                                Status <span class="text-red-600">*</span>
                            </label>
                            <select name="status"
                                class="h-9 w-full border border-gray-300 px-3 text-sm font-medium outline-none focus:border-gray-700">
                                <option value="active" @selected($staffStatus === 'active')>Active</option>
                                <option value="on_leave" @selected($staffStatus === 'on_leave')>On Leave</option>
                                <option value="inactive" @selected($staffStatus === 'inactive')>Inactive</option>
                            </select>
                            <p class="mt-1 hidden text-xs text-red-600" data-err="status"></p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-bold text-gray-700">Address</label>
                            <textarea name="address" rows="3"
                                class="w-full border border-gray-300 p-3 text-sm font-medium outline-none focus:border-gray-700">{{ old('address', $staff->address) }}</textarea>
                            <p class="mt-1 hidden text-xs text-red-600" data-err="address"></p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="mb-1 block text-xs font-bold text-gray-700">Replace Photo</label>

                            <div class="flex items-center gap-3">
                                <div class="h-14 w-14 overflow-hidden border border-gray-300 bg-gray-50 flex items-center justify-center">
                                    @if ($photo)
                                        <img src="{{ asset($photo) }}" class="h-full w-full object-cover" alt="photo">
                                    @else
                                        <span class="text-xs font-bold text-gray-500">IMG</span>
                                    @endif
                                </div>

                                <div class="flex-1">
                                    <input name="photo" type="file" accept="image/*"
                                        class="h-9 w-full border border-gray-300 px-3 pt-1 text-sm font-medium outline-none focus:border-gray-700">
                                    <p class="mt-1 text-xs text-gray-500">Allowed: jpg, jpeg, png, webp. Max 4MB.</p>
                                    <p class="mt-1 hidden text-xs text-red-600" data-err="photo"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex items-center justify-end gap-2 border-t border-gray-200 pt-4">
                        <a href="{{ route('store-panel.staff.index') }}"
                            class="inline-flex h-9 items-center justify-center border border-gray-300 bg-white px-5 text-xs font-bold text-gray-700 hover:bg-gray-100">
                            Cancel
                        </a>

                        <button type="submit" id="btnUpdate"
                            class="inline-flex h-9 items-center justify-center bg-gray-900 px-6 text-xs font-bold text-white hover:bg-gray-700">
                            Update Staff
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
                const color = type === "error"
                    ? "border-red-300 text-red-700"
                    : "border-green-300 text-green-700";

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

            $("#staffEditForm").on("submit", function(e) {
                e.preventDefault();

                clearErrors();

                const fd = new FormData(this);

                $("#btnUpdate")
                    .prop("disabled", true)
                    .addClass("opacity-60")
                    .text("Updating...");

                $.ajax({
                    url: "{{ route('store-panel.staff.update', $staff) }}",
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

                    toast(res.message || "Staff updated successfully.");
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
                    $("#btnUpdate")
                        .prop("disabled", false)
                        .removeClass("opacity-60")
                        .text("Update Staff");
                });
            });
        })();
    </script>
@endpush