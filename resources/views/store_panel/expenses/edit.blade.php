@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="max-w-7xl mx-auto space-y-6">

            <div class="flex items-center gap-4">
                <a href="{{ route('store-panel.expenses.index') }}"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50 transition-colors">←</a>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Edit Expense</h1>
                    <p class="text-gray-500">Update expense information.</p>
                </div>
            </div>

            <div class="max-w-2xl mx-auto">
                <div class="border-2 border-gray-200 bg-white">
                    <div class="p-6 border-b border-gray-200">
                        <h3 class="text-lg font-bold">Expense Details</h3>
                    </div>

                    <form id="expenseForm" class="p-6 space-y-6" enctype="multipart/form-data">

                        {{-- ✅ Date + Account --}}
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Date</label>
                                <input name="expense_date" type="date"
                                    value="{{ $expense->expense_date->format('Y-m-d') }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="expense_date"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Account</label>
                                <select name="account_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" disabled>Select account</option>
                                    @foreach ($accounts as $a)
                                        <option value="{{ $a->id }}" @selected($expense->account_id == $a->id)>
                                            {{ $a->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="account_id"></p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Expense Type</label>
                            <select name="expense_type_id"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="" disabled>Select type</option>
                                @foreach ($types as $t)
                                    <option value="{{ $t->id }}" @selected($expense->expense_type_id == $t->id)>
                                        {{ $t->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-sm text-red-600 hidden" data-err="expense_type_id"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Description</label>
                            <input name="description" type="text" value="{{ $expense->description }}"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                            <p class="text-sm text-red-600 hidden" data-err="description"></p>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Amount</label>
                                <input name="amount" type="number" step="0.01" value="{{ $expense->amount }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="amount"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Paid To</label>
                                <input name="paid_to" type="text" value="{{ $expense->paid_to }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="paid_to"></p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Payment Method</label>
                            <select name="payment_method"
                                class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <option value="cash" @selected($expense->payment_method === 'cash')>Cash</option>
                                <option value="bank_transfer" @selected($expense->payment_method === 'bank_transfer')>Bank Transfer</option>
                                <option value="check" @selected($expense->payment_method === 'check')>Check</option>
                                <option value="credit_card" @selected($expense->payment_method === 'credit_card')>Credit Card</option>
                            </select>
                            <p class="text-sm text-red-600 hidden" data-err="payment_method"></p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-medium">Receipt / Invoice</label>
                            @if ($expense->receipt_path)
                                <div class="text-sm">
                                    Current: <a class="underline" href="{{ asset($expense->receipt_path) }}"
                                        target="_blank">View Receipt</a>
                                </div>
                            @endif
                            <input name="receipt" type="file" accept="image/*"
                                class="w-full h-10 border-2 border-gray-200 px-3 pt-1 focus:outline-none focus:border-gray-900">
                            <p class="text-xs text-gray-500">Upload new to replace old.</p>
                            <p class="text-sm text-red-600 hidden" data-err="receipt"></p>
                        </div>

                        <div class="pt-2">
                            <button id="btnSave"
                                class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                                Update Expense
                            </button>
                        </div>

                    </form>

                </div>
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
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
                    <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button>
                </div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
                });
            }

            $("#expenseForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const fd = new FormData(this);
                fd.append('_method', 'PUT');

                $("#btnSave").prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url: "{{ route('store-panel.expenses.update', $expense) }}",
                        method: "POST",
                        data: fd,
                        processData: false,
                        contentType: false,
                    })
                    .done(res => {
                        if (!res.ok) return toast("Something went wrong", "error");
                        toast(res.message || "Updated");
                        setTimeout(() => window.location.href = "{{ route('store-panel.expenses.index') }}", 500);
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Fix the errors", "error");
                        } else toast("Request failed", "error");
                    })
                    .always(() => $("#btnSave").prop("disabled", false).removeClass("opacity-60"));
            });

        })();
    </script>
@endpush
