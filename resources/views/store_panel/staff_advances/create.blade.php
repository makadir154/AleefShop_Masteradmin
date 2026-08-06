@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="max-w-3xl mx-auto space-y-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('store-panel.staff_advances.index') }}"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50">←</a>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Staff Advance</h1>
                    <p class="text-gray-500">Give advance and hit account transaction.</p>
                </div>
            </div>

            <div class="border-2 border-gray-200 bg-white">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-bold">Advance Details</h3>
                </div>

                <form id="advanceForm" class="p-6 space-y-5">

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium">Salary Month</label>
                            <input name="salary_month" type="month" value="{{ now()->format('Y-m') }}"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            <p class="text-sm text-red-600 hidden" data-err="salary_month"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Advance Date</label>
                            <input name="advance_date" type="date" value="{{ now()->format('Y-m-d') }}"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            <p class="text-sm text-red-600 hidden" data-err="advance_date"></p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium">Staff</label>
                            <select name="staff_id"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="" selected disabled>Select staff</option>
                                @foreach ($staff as $s)
                                    <option value="{{ $s->id }}">
                                        {{ $s->employee_code }} — {{ $s->first_name }} {{ $s->last_name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-sm text-red-600 hidden" data-err="staff_id"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Account</label>
                            <select name="account_id"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="" selected disabled>Select account</option>
                                @foreach ($accounts as $a)
                                    <option value="{{ $a->id }}">{{ $a->name }}</option>
                                @endforeach
                            </select>
                            <p class="text-sm text-red-600 hidden" data-err="account_id"></p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2">
                            <label class="text-sm font-medium">Amount</label>
                            <input name="amount" type="number" step="0.01" min="0"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            <p class="text-sm text-red-600 hidden" data-err="amount"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Note</label>
                            <input name="note" type="text" placeholder="Optional..."
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            <p class="text-sm text-red-600 hidden" data-err="note"></p>
                        </div>
                    </div>

                    <button id="btnSave" class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800">
                        Save Advance
                    </button>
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
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(
                    `<div class="${base} ${color} flex items-center justify-between gap-3"><div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`
                    );
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]));
            }

            $("#advanceForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const btn = $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.post("{{ route('store-panel.staff_advances.store') }}", $(this).serialize())
                    .done(res => {
                        if (!res.ok) return toast("Something went wrong", "error");
                        toast(res.message || "Saved");
                        setTimeout(() => window.location.href = "{{ route('store-panel.staff_advances.index') }}",
                        500);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Fix the errors", "error");
                        } else toast("Request failed", "error");
                    })
                    .always(() => btn.prop("disabled", false).removeClass("opacity-60"));
            });
        })();
    </script>
@endpush
