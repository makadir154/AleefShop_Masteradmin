@extends('store-panel::layouts.app')

@section('content')
    <div class="flex-1 overflow-auto p-4 lg:p-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <div id="toastContainer" class="fixed top-4 right-4 z-[9999] space-y-2"></div>

        <div class="mx-auto space-y-6">

            <div class="flex items-center gap-4">
                <a href="{{ route('store-panel.salary-sheets.index') }}"
                    class="inline-flex items-center justify-center h-10 w-10 border-2 border-gray-200 hover:bg-gray-50">←</a>
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">Edit Salary Sheet</h1>
                    <p class="text-gray-500">Month: {{ $sheet->salary_month }}</p>
                </div>
            </div>

            <form id="editForm" class="grid gap-6 lg:grid-cols-3">

                {{-- LEFT --}}
                <div class="lg:col-span-2 space-y-6">
                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200 flex items-center justify-between">
                            <h3 class="text-lg font-bold">Staff Salaries</h3>
                            <div class="text-sm text-gray-500">Rows: {{ $sheet->items->count() }}</div>
                        </div>

                        <div class="p-6">
                            <div class="border-2 border-gray-200 overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="bg-gray-100 text-gray-900">
                                        <tr>
                                            <th class="px-4 py-3 font-bold">Staff</th>
                                            <th class="px-4 py-3 font-bold text-right">Basic</th>
                                            <th class="px-4 py-3 font-bold text-right">Bonus</th>
                                            <th class="px-4 py-3 font-bold text-right">Deduction</th>
                                            <th class="px-4 py-3 font-bold text-right">Adj (Prev)</th>
                                            <th class="px-4 py-3 font-bold text-right">Gross</th>
                                            <th class="px-4 py-3 font-bold text-right">Advance</th>
                                            <th class="px-4 py-3 font-bold text-right">Payment</th>
                                            <th class="px-4 py-3 font-bold text-right">Due</th>
                                            {{-- <th class="px-4 py-3 font-bold">Signature</th> --}}
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-200" id="itemsBody">
                                        @foreach ($sheet->items as $i => $it)
                                            @php
                                                $basic = (float) $it->basic_salary;
                                                $bonus = (float) ($it->bonus ?? 0);
                                                $ded = (float) ($it->deduction ?? 0);
                                                $adj = (float) ($it->adjustment ?? 0);
                                                $adv = (float) ($it->advance ?? 0);
                                                $pay = (float) ($it->payment ?? 0);
                                            @endphp

                                            <tr class="salaryRow hover:bg-gray-50">
                                                <td class="px-4 py-3">
                                                    <div class="font-medium">
                                                        {{ $it->staff->first_name }} {{ $it->staff->last_name }}
                                                    </div>
                                                    <div class="text-xs text-gray-500 font-mono">
                                                        {{ $it->staff->employee_code }}
                                                    </div>

                                                    <input type="hidden" name="items[{{ $i }}][id]"
                                                        value="{{ $it->id }}">
                                                    <input type="hidden" class="basicInput" value="{{ $basic }}">
                                                    <input type="hidden" class="adjInput" value="{{ $adj }}">
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    {{ number_format($basic, 2) }}
                                                    <input type="hidden" name="items[{{ $i }}][basic_salary]"
                                                        value="{{ $basic }}">
                                                </td>

                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" min="0"
                                                        class="bonusInput w-28 h-10 border-2 border-gray-200 px-2 text-right focus:outline-none focus:border-gray-900 font-mono"
                                                        name="items[{{ $i }}][bonus]"
                                                        value="{{ $bonus }}">
                                                </td>

                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" min="0"
                                                        class="deductionInput w-28 h-10 border-2 border-gray-200 px-2 text-right focus:outline-none focus:border-gray-900 font-mono"
                                                        name="items[{{ $i }}][deduction]"
                                                        value="{{ $ded }}">
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    <input type="hidden" name="items[{{ $i }}][adjustment]"
                                                        value="{{ $adj }}">
                                                    <span class="adjText">{{ number_format($adj, 2) }}</span>
                                                    @if ($adj != 0)
                                                        <div class="text-[11px] text-gray-500">
                                                            {{ $adj > 0 ? 'Prev Due +' : 'Overpay -' }}
                                                        </div>
                                                    @endif
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="grossText">0.00</span>
                                                </td>

                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" min="0"
                                                        class="advanceInput w-28 h-10 border-2 border-gray-200 px-2 text-right focus:outline-none focus:border-gray-900 font-mono"
                                                        name="items[{{ $i }}][advance]"
                                                        value="{{ $adv }}">
                                                </td>

                                                <td class="px-4 py-3 text-right">
                                                    <input type="number" step="0.01" min="0"
                                                        class="paymentInput w-28 h-10 border-2 border-gray-200 px-2 text-right focus:outline-none focus:border-gray-900 font-mono"
                                                        name="items[{{ $i }}][payment]"
                                                        value="{{ $pay }}">
                                                </td>

                                                <td class="px-4 py-3 text-right font-mono">
                                                    <span class="dueText">0.00</span>
                                                </td>

                                              {{--   <td class="px-4 py-3">
                                                    <div class="h-10 border-b border-gray-300 w-32"></div>
                                                </td> --}}
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <p class="text-sm text-red-600 hidden mt-3" id="err_items"></p>
                        </div>
                    </div>
                </div>

                {{-- RIGHT --}}
                <div class="space-y-6">
                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold">Sheet Info</h3>
                        </div>

                        <div class="p-6 space-y-4">
                            <div class="space-y-2">
                                <label class="text-sm font-medium">Sheet Date</label>
                                <input type="date" name="sheet_date"
                                    value="{{ $sheet->sheet_date->format('Y-m-d') }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="sheet_date"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Salary Month</label>
                                <input type="month" name="salary_month" value="{{ $sheet->salary_month }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="salary_month"></p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-medium">Remark</label>
                                <input type="text" name="remark" value="{{ $sheet->remark }}"
                                    class="w-full h-10 border-2 border-gray-200 px-3 focus:outline-none focus:border-gray-900">
                                <p class="text-sm text-red-600 hidden" data-err="remark"></p>
                            </div>

                            <button id="btnUpdate"
                                class="w-full h-12 bg-green-900 text-white font-bold hover:bg-gray-800 transition-colors">
                                Update & Re-Print
                            </button>
                        </div>
                    </div>

                    <div class="border-2 border-gray-200 bg-white">
                        <div class="p-6 border-b border-gray-200">
                            <h3 class="text-lg font-bold">Totals</h3>
                            <p class="text-xs text-gray-500">Live calculation (server will recalc on update).</p>
                        </div>

                        <div class="p-6 space-y-3">
                            <div class="border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="text-xs text-gray-500">Total Gross</div>
                                <div id="tGross" class="text-xl font-bold font-mono">0.00</div>
                            </div>

                            <div class="border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="text-xs text-gray-500">Total Paid (Advance + Payment)</div>
                                <div id="tPaid" class="text-xl font-bold font-mono">0.00</div>
                            </div>

                            <div class="border-2 border-gray-200 bg-gray-50 px-4 py-3">
                                <div class="text-xs text-gray-500">Total Due</div>
                                <div id="tDue" class="text-xl font-bold font-mono">0.00</div>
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
                headers: {
                    "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content")
                }
            });

            function toast(msg, type = "success") {
                const $c = $("#toastContainer");
                const base = "px-4 py-3 border-2 text-sm bg-white shadow";
                const color = (type === "error") ? "border-red-200 text-red-700" : "border-green-200 text-green-700";
                const $t = $(`<div class="${base} ${color} flex items-center justify-between gap-3">
            <div>${msg}</div><button class="text-gray-500 hover:text-gray-900">✕</button></div>`);
                $t.find("button").on("click", () => $t.remove());
                $c.append($t);
                setTimeout(() => $t.fadeOut(200, () => $t.remove()), 2600);
            }

            function clearErrors() {
                $("[data-err]").addClass("hidden").text("");
                $("#err_items").addClass("hidden").text("");
            }

            function showErrors(errors) {
                clearErrors();
                Object.keys(errors || {}).forEach(k => {
                    if (k.startsWith('items')) {
                        $("#err_items").removeClass("hidden").text("Please check salary rows.");
                    } else {
                        $(`[data-err="${k}"]`).removeClass("hidden").text(errors[k][0]);
                    }
                });
            }

            function num(v) {
                v = parseFloat(v || "0");
                return isNaN(v) ? 0 : v;
            }

            function calcRow($tr) {
                const basic = num($tr.find(".basicInput").val());
                const bonus = num($tr.find(".bonusInput").val());
                const ded = num($tr.find(".deductionInput").val());
                const adj = num($tr.find(".adjInput").val());
                const adv = num($tr.find(".advanceInput").val());
                const pay = num($tr.find(".paymentInput").val());

                const gross = (basic + bonus + adj) - ded;
                const due = gross - (adv + pay);

                $tr.find(".grossText").text(gross.toFixed(2));
                $tr.find(".dueText").text(due.toFixed(2));

                return {
                    gross,
                    adv,
                    pay,
                    due
                };
            }

            function calcAll() {
                let tg = 0,
                    ta = 0,
                    tp = 0,
                    td = 0;
                $(".salaryRow").each(function() {
                    const r = calcRow($(this));
                    tg += r.gross;
                    ta += r.adv;
                    tp += r.pay;
                    td += r.due;
                });
                $("#tGross").text(tg.toFixed(2));
                $("#tPaid").text((ta + tp).toFixed(2));
                $("#tDue").text(td.toFixed(2));
            }

            $(document).on("input", ".bonusInput,.deductionInput,.advanceInput,.paymentInput", calcAll);
            calcAll();

            $("#editForm").on("submit", function(e) {
                e.preventDefault();
                clearErrors();

                const form = $(this);
                const btn = $("#btnUpdate");
                btn.prop("disabled", true).addClass("opacity-60");

                $.ajax({
                        url: "{{ route('store-panel.salary-sheets.update', $sheet) }}",
                        method: "POST",
                        data: form.serialize() + "&_method=PUT",
                    })
                    .done(res => {
                        if (!res.ok) return toast("Something went wrong", "error");
                        toast(res.message || "Updated");
                        if (res.print_url) window.open(res.print_url, "_blank");
                    })
                    .fail(xhr => {
                        if (xhr.status === 422) {
                            showErrors(xhr.responseJSON.errors);
                            toast("Fix the errors", "error");
                        } else {
                            toast("Update failed", "error");
                        }
                    })
                    .always(() => {
                        btn.prop("disabled", false).removeClass("opacity-60");
                    });
            });

        })();
    </script>
@endpush
