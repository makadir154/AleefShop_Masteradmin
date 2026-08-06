@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex items-center gap-4">
                <a href="{{ route('store-panel.salary-payments.index') }}"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50">←</a>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Pay Salary</h1>
                    <p class="text-gray-500">Sheet: <span class="font-mono">{{ $sheet->salary_month }}</span></p>
                </div>
            </div>

            <form id="payForm" class="grid gap-6 lg:grid-cols-3">

                {{-- LEFT --}}
                <div class="lg:col-span-2 space-y-6">
                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h3 class="text-lg font-bold">Row-wise Payment</h3>
                                <div class="text-sm text-gray-500">Rows: {{ $sheet->items->count() }}</div>
                            </div>

                            {{-- ✅ Global Pay All --}}
                            <label class="inline-flex items-center gap-2 text-sm font-medium select-none">
                                <input id="payAll" type="checkbox" class="h-4 w-4 accent-gray-900">
                                Pay All Due
                            </label>
                        </div>

                        <div class="p-6">
                            <div class="border-2 border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-gray-100 text-gray-900">
                                        <tr>
                                            <th class="px-4 py-3 font-bold">Staff</th>
                                            <th class="px-4 py-3 font-bold text-right">Gross</th>
                                            <th class="px-4 py-3 font-bold text-right">Advance</th>
                                            <th class="px-4 py-3 font-bold text-right">Paid</th>
                                            <th class="px-4 py-3 font-bold text-right">Due</th>

                                            {{-- ✅ per-row checkbox column --}}
                                            <th class="px-4 py-3 font-bold text-center">All</th>

                                            <th class="px-4 py-3 font-bold text-right">Pay Now</th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-200">
                                        @foreach ($sheet->items as $i => $it)
                                            @php
                                                $gross = (float) ($it->gross_salary ?? 0);

                                                // ✅ Advance from staff_advances map
                                                $adv = (float) ($advMap[$it->staff_id] ?? 0);

                                                $paid = (float) ($it->payment ?? 0);

                                                $due = $gross - ($adv + $paid);
                                                if ($due < 0) $due = 0;
                                            @endphp

                                            <tr class="payRow hover:bg-gray-50" data-row="{{ $i }}">
                                                <td class="px-4 py-3">
                                                    <div class="font-medium">{{ $it->staff->first_name }} {{ $it->staff->last_name }}</div>
                                                    <div class="text-xs text-gray-500 font-mono">{{ $it->staff->employee_code }}</div>

                                                    <input type="hidden" name="rows[{{ $i }}][item_id]" value="{{ $it->id }}">
                                                    <input type="hidden" name="rows[{{ $i }}][staff_id]" value="{{ $it->staff_id }}">

                                                    <input type="hidden" class="grossVal" value="{{ $gross }}">
                                                    <input type="hidden" class="advVal" value="{{ $adv }}">
                                                    <input type="hidden" class="paidVal" value="{{ $paid }}">
                                                    <input type="hidden" class="dueVal" value="{{ $due }}">
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">{{ number_format($gross, 2) }}</td>
                                                <td class="px-4 py-3 text-right font-mono">{{ number_format($adv, 2) }}</td>
                                                <td class="px-4 py-3 text-right font-mono">{{ number_format($paid, 2) }}</td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="dueText {{ $due > 0 ? 'text-red-700 font-bold' : 'text-green-700 font-bold' }}">
                                                        {{ number_format($due, 2) }}
                                                    </span>
                                                </td>

                                                {{-- ✅ Per-row pay full checkbox --}}
                                                <td class="px-4 py-3 text-center">
                                                    <input type="checkbox" class="rowPayAll h-4 w-4 accent-gray-900"
                                                           {{ $due <= 0 ? 'disabled' : '' }}>
                                                </td>

                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" min="0"
                                                        class="payNowInput w-28 h-10 border-2 border-gray-200 px-2 text-right focus:outline-none focus:border-gray-900 font-mono"
                                                        name="rows[{{ $i }}][amount]"
                                                        value="0"
                                                        {{ $due <= 0 ? 'readonly' : '' }}
                                                        data-max="{{ $due }}">
                                                    <div class="text-[11px] text-gray-500 mt-1">
                                                        Max: <span class="font-mono">{{ number_format($due, 2) }}</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>

                                </table>
                            </div>

                            <p class="text-sm text-red-600 hidden mt-3" id="err_rows"></p>
                        </div>
                    </div>
                </div>

                {{-- RIGHT --}}
                <div class="space-y-6">
                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold">Payment Info</h3>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Payment Date</label>
                                <input type="date" name="payment_date" value="{{ now()->format('Y-m-d') }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="payment_date"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Pay From Account</label>
                                <select name="account_id"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                    <option value="" selected disabled>Select account</option>
                                    @foreach ($accounts as $a)
                                        <option value="{{ $a->id }}">{{ $a->name }}</option>
                                    @endforeach
                                </select>
                                <p class="text-sm text-red-600 hidden" data-err="account_id"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Remark</label>
                                <input type="text" name="remark" placeholder="Optional..."
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="remark"></p>
                            </div>

                            <button id="btnPay"
                                class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                                Save Payment
                            </button>

                            <p class="text-xs text-gray-500">This will create account transaction (debit).</p>
                        </div>
                    </div>

                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold">Totals</h3>
                            <p class="text-xs text-gray-500">Live calculation</p>
                        </div>
                        <div class="p-6 space-y-3">
                            <div class="border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="text-xs text-gray-500">Total Pay Now</div>
                                <div id="tPayNow" class="text-xl font-bold font-mono">0.00</div>
                            </div>
                            <div class="border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="text-xs text-gray-500">Sheet Due (Before)</div>
                                <div id="tDueBefore" class="text-xl font-bold font-mono">0.00</div>
                            </div>
                            <div class="border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="text-xs text-gray-500">Remaining Due (After)</div>
                                <div id="tDueAfter" class="text-xl font-bold font-mono">0.00</div>
                            </div>
                        </div>
                    </div>

                </div>

            </form>
        </div>
    </div>
@endsection

@push('script')
<script>
(function() {
    $.ajaxSetup({
        headers: { "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content") }
    });

    function toast(msg, type = "success") {
        const $c = $("#toastContainer");
        const base = "px-4 py-3 border-2 text-sm bg-white shadow";
        const color = type === "error" ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
        const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button>
        </div>`);
        $t.find("button").on("click", () => $t.remove());
        $c.append($t);
        setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
    }

    function clearErrors() {
        $("[data-err]").addClass("hidden").text("");
        $("#err_rows").addClass("hidden").text("");
    }

    function showErrors(errors) {
        clearErrors();
        Object.keys(errors || {}).forEach(k => {
            if (k.startsWith('rows')) {
                $("#err_rows").removeClass("hidden").text("Please check payment rows.");
            } else {
                $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
            }
        });
    }

    function num(v) {
        v = parseFloat(v || "0");
        return isNaN(v) ? 0 : v;
    }

    function clampRow($tr) {
        const $inp = $tr.find(".payNowInput");
        let v = num($inp.val());
        const mx = num($inp.data("max"));
        if (v > mx) v = mx;
        if (v < 0) v = 0;
        $inp.val(v.toFixed(2));
        return v;
    }

    function calcTotals() {
        let dueBefore = 0;
        let payNow = 0;

        $(".payRow").each(function() {
            const $tr = $(this);
            dueBefore += num($tr.find(".dueVal").val());
            payNow += clampRow($tr);
        });

        $("#tPayNow").text(payNow.toFixed(2));
        $("#tDueBefore").text(dueBefore.toFixed(2));
        $("#tDueAfter").text(Math.max(0, (dueBefore - payNow)).toFixed(2));
    }

    // ✅ Per-row checkbox => fill due
    $(document).on("change", ".rowPayAll", function() {
        const $tr = $(this).closest(".payRow");
        const mx = num($tr.find(".payNowInput").data("max"));
        if (this.checked) {
            $tr.find(".payNowInput").val(mx.toFixed(2));
        } else {
            $tr.find(".payNowInput").val("0.00");
        }
        calcTotals();
    });

    // ✅ Global Pay All => fill all dues
    $("#payAll").on("change", function() {
        const on = this.checked;
        $(".payRow").each(function() {
            const $tr = $(this);
            const mx = num($tr.find(".payNowInput").data("max"));
            const $chk = $tr.find(".rowPayAll");

            if (mx <= 0) return;

            if (on) {
                $tr.find(".payNowInput").val(mx.toFixed(2));
                $chk.prop("checked", true);
            } else {
                $tr.find(".payNowInput").val("0.00");
                $chk.prop("checked", false);
            }
        });
        calcTotals();
    });

    // If user manually edits amount => uncheck rowPayAll if not full
    $(document).on("input", ".payNowInput", function() {
        const $tr = $(this).closest(".payRow");
        const mx = num($(this).data("max"));
        const v = num($(this).val());
        const full = Math.abs(v - mx) < 0.0001 && mx > 0;
        $tr.find(".rowPayAll").prop("checked", full);
        calcTotals();
    });

    calcTotals();

    $("#payForm").on("submit", function(e) {
        e.preventDefault();
        clearErrors();

        const payNow = num($("#tPayNow").text());
        if (payNow <= 0) {
            toast("Total Pay Now must be greater than 0", "error");
            return;
        }

        const btn = $("#btnPay");
        btn.prop("disabled", true).addClass("opacity-60");

        $.ajax({
            url: "{{ route('store-panel.salary-payments.store', $sheet) }}",
            method: "POST",
            data: $(this).serialize(),
        })
        .done(res => {
            if (!res.ok) return toast(res.message || "Failed", "error");
            toast(res.message || "Saved");
            setTimeout(() => window.location.href = "{{ route('store-panel.salary-payments.index') }}", 600);
        })
        .fail(xhr => {
            if (xhr.status === 422) {
                showErrors(xhr.responseJSON.errors);
                toast("Fix the errors", "error");
            } else {
                toast("Request failed", "error");
            }
        })
        .always(() => btn.prop("disabled", false).removeClass("opacity-60"));
    });

})();
</script>
@endpush
