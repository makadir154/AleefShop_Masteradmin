<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    private function storeId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(!$storeId, 403, 'No active store found.');

        return (int) $storeId;
    }

    private function checkSupplierStore(Supplier $supplier): void
    {
        abort_if((int) $supplier->store_id !== $this->storeId(), 403, 'Invalid supplier.');
    }

    public function index()
    {
        return view('store-panel::suppliers.index');
    }

    public function fetch(Request $request)
    {
        $storeId = $this->storeId();
        $q = trim((string) $request->get('q', ''));

        $items = Supplier::query()
            ->where('suppliers.store_id', $storeId)
            ->select('suppliers.*')

            ->selectSub(function ($sq) use ($storeId) {
                $sq->from('store_purchases')
                    ->selectRaw('COALESCE(SUM(total),0)')
                    ->whereColumn('store_purchases.supplier_id', 'suppliers.id')
                    ->where('store_purchases.store_id', $storeId)
                    ->where('store_purchases.status', '!=', 'cancelled');
            }, 'purchase_total')

            ->selectSub(function ($sq) use ($storeId) {
                $sq->from('purchase_returns')
                    ->selectRaw('COALESCE(SUM(total),0)')
                    ->whereColumn('purchase_returns.supplier_id', 'suppliers.id')
                    ->where('purchase_returns.store_id', $storeId)
                    ->where('purchase_returns.status', '!=', 'cancelled');
            }, 'return_total')

            ->selectSub(function ($sq) use ($storeId) {
                $sq->from('supplier_payments')
                    ->selectRaw('COALESCE(SUM(amount),0)')
                    ->whereColumn('supplier_payments.supplier_id', 'suppliers.id')
                    ->where('supplier_payments.store_id', $storeId);
            }, 'total_paid')

            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('name', 'like', "%{$q}%")
                        ->orWhere('code', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->appends(['q' => $q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::suppliers.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::suppliers.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function create()
    {
        return view('store-panel::suppliers.create');
    }

    public function store(Request $request)
    {
        $storeId = $this->storeId();

        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:200'],
            'phone'           => ['nullable', 'string', 'max:60'],
            'email'           => ['nullable', 'email', 'max:180'],
            'address'         => ['nullable', 'string', 'max:2000'],
            'opening_balance' => ['nullable', 'numeric'],
            'is_active'       => ['nullable', 'boolean'],
        ]);

        $supplier = DB::transaction(function () use ($validated, $request, $storeId) {
            return Supplier::create([
                'store_id'         => $storeId,
                'created_by'       => \App\StorePanel\Helpers\storeConfigHelper::actorId(),
                'name'             => $validated['name'],
                'code'             => $this->generateCode($storeId),
                'phone'            => $validated['phone'] ?? null,
                'email'            => $validated['email'] ?? null,
                'address'          => $validated['address'] ?? null,
                'opening_balance'  => $validated['opening_balance'] ?? 0,
                'is_active'        => $request->boolean('is_active', true),
            ]);
        });

        return response()->json([
            'ok' => true,
            'message' => 'Supplier created successfully.',
            'supplier' => $supplier,
            'redirect' => route('store-panel.suppliers.index'),
        ]);
    }

    public function edit(Supplier $supplier)
    {
        $this->checkSupplierStore($supplier);

        return view('store-panel::suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $this->checkSupplierStore($supplier);

        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:200'],
            'phone'           => ['nullable', 'string', 'max:60'],
            'email'           => ['nullable', 'email', 'max:180'],
            'address'         => ['nullable', 'string', 'max:2000'],
            'opening_balance' => ['nullable', 'numeric'],
            'is_active'       => ['nullable', 'boolean'],
        ]);

        $supplier->update([
            'name'            => $validated['name'],
            'phone'           => $validated['phone'] ?? null,
            'email'           => $validated['email'] ?? null,
            'address'         => $validated['address'] ?? null,
            'opening_balance' => $validated['opening_balance'] ?? 0,
            'is_active'       => $request->boolean('is_active'),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Supplier updated successfully.',
            'redirect' => route('store-panel.suppliers.index'),
        ]);
    }

    public function destroy(Supplier $supplier)
    {
        $this->checkSupplierStore($supplier);

        $storeId = $this->storeId();
        $isUsed = DB::table('store_purchases')
            ->where('store_id', $storeId)
            ->where('supplier_id', $supplier->id)
            ->exists()
            || DB::table('supplier_payments')
                ->where('store_id', $storeId)
                ->where('supplier_id', $supplier->id)
                ->exists()
            || DB::table('purchase_returns')
                ->where('store_id', $storeId)
                ->where('supplier_id', $supplier->id)
                ->exists();

        if ($isUsed) {
            return response()->json([
                'ok' => false,
                'message' => 'This supplier has purchase/payment history and cannot be deleted. Deactivate the supplier instead.',
            ], 422);
        }

        $supplier->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Supplier deleted successfully.',
        ]);
    }

    private function generateCode(int $storeId): string
    {
        $lastCode = Supplier::query()
            ->where('store_id', $storeId)
            ->where('code', 'like', "SUP-{$storeId}-%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('code');

        $next = 1;

        if ($lastCode && preg_match('/^SUP-' . preg_quote((string) $storeId, '/') . '-(\d+)$/', $lastCode, $m)) {
            $next = ((int) $m[1]) + 1;
        }

        do {
            $code = 'SUP-' . $storeId . '-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
            $exists = Supplier::where('store_id', $storeId)->where('code', $code)->exists();
            $next++;
        } while ($exists);

        return $code;
    }

    public function show(Supplier $supplier, Request $request)
    {
        $this->checkSupplierStore($supplier);

        $from = $request->get('from_date');
        $to   = $request->get('to_date');

        $fromDate = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $toDate   = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        return view('store-panel::suppliers.show', compact('supplier', 'fromDate', 'toDate'));
    }

    private function ledgerUnionQuery(int $supplierId, int $storeId)
    {
        $purchase = DB::table('store_purchases')
            ->where('store_purchases.store_id', $storeId)
            ->where('store_purchases.supplier_id', $supplierId)
            ->where('store_purchases.status', '!=', 'cancelled')
            ->selectRaw("
                store_purchases.purchase_date as tx_date,
                store_purchases.id as sort_id,
                'purchase' as tx_type,
                store_purchases.po_number as ref_no,
                0 as debit,
                COALESCE(store_purchases.total,0) as credit,
                COALESCE(store_purchases.notes,'') as note
            ");

        $purchaseReturn = DB::table('purchase_returns')
            ->where('purchase_returns.store_id', $storeId)
            ->where('purchase_returns.supplier_id', $supplierId)
            ->where('purchase_returns.status', '!=', 'cancelled')
            ->selectRaw("
                purchase_returns.return_date as tx_date,
                purchase_returns.id as sort_id,
                'purchase_return' as tx_type,
                purchase_returns.return_no as ref_no,
                COALESCE(purchase_returns.total,0) as debit,
                0 as credit,
                COALESCE(purchase_returns.notes,'') as note
            ");

        $payment = DB::table('supplier_payments')
            ->where('supplier_payments.store_id', $storeId)
            ->where('supplier_payments.supplier_id', $supplierId)
            ->selectRaw("
                supplier_payments.payment_date as tx_date,
                supplier_payments.id as sort_id,
                'payment' as tx_type,
                supplier_payments.payment_no as ref_no,
                COALESCE(supplier_payments.amount,0) as debit,
                0 as credit,
                COALESCE(supplier_payments.notes,'') as note
            ");

        return $purchase->unionAll($purchaseReturn)->unionAll($payment);
    }

    private function openingBeforeDate(Supplier $supplier, string $fromDateYmd): float
    {
        $storeId = $this->storeId();
        $base = (float) ($supplier->opening_balance ?? 0);

        $union = $this->ledgerUnionQuery((int) $supplier->id, $storeId);

        $before = DB::query()
            ->fromSub($union, 'u')
            ->whereDate('u.tx_date', '<', $fromDateYmd)
            ->selectRaw('COALESCE(SUM(u.credit - u.debit),0) as net')
            ->value('net');

        return $base + (float) $before;
    }

    public function ledgerFetch(Supplier $supplier, Request $request)
    {
        $this->checkSupplierStore($supplier);

        $storeId = $this->storeId();

        $validated = $request->validate([
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'in:10,20,30,50,100'],
        ]);

        $fromDate = !empty($validated['from_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['from_date'])->toDateString()
            : now()->startOfMonth()->toDateString();

        $toDate = !empty($validated['to_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['to_date'])->toDateString()
            : now()->endOfDay()->toDateString();

        $perPage = (int) ($validated['per_page'] ?? 20);
        $page = (int) ($validated['page'] ?? 1);

        $opening = $this->openingBeforeDate($supplier, $fromDate);
        $union = $this->ledgerUnionQuery((int) $supplier->id, $storeId);

        $rangeQ = DB::query()
            ->fromSub($union, 't')
            ->whereBetween('t.tx_date', [$fromDate, $toDate])
            ->orderBy('t.tx_date')
            ->orderBy('t.sort_id');

        $total = (clone $rangeQ)->reorder()->count();

        $rows = (clone $rangeQ)->forPage($page, $perPage)->get();

        $pageOpening = $opening;

        if ($rows->count() > 0 && $page > 1) {
            $first = $rows->first();

            $netBeforePage = (clone $rangeQ)
                ->reorder()
                ->where(function ($q) use ($first) {
                    $q->where('t.tx_date', '<', $first->tx_date)
                        ->orWhere(function ($w) use ($first) {
                            $w->where('t.tx_date', '=', $first->tx_date)
                                ->where('t.sort_id', '<', $first->sort_id);
                        });
                })
                ->selectRaw('COALESCE(SUM(t.credit - t.debit),0) as net')
                ->value('net');

            $pageOpening = $opening + (float) $netBeforePage;
        }

        $sum = (clone $rangeQ)
            ->reorder()
            ->selectRaw('COALESCE(SUM(t.debit),0) as total_debit, COALESCE(SUM(t.credit),0) as total_credit')
            ->first();

        $totalDebit = (float) ($sum->total_debit ?? 0);
        $totalCredit = (float) ($sum->total_credit ?? 0);
        $closing = $opening + ($totalCredit - $totalDebit);

        $items = new \Illuminate\Pagination\LengthAwarePaginator($rows, $total, $perPage, $page, [
            'path' => $request->url(),
            'query' => [
                'from_date' => $fromDate,
                'to_date'   => $toDate,
                'per_page'  => $perPage,
            ],
        ]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::suppliers.partials.ledger_rows', [
                'supplier'    => $supplier,
                'items'       => $items,
                'opening'     => $opening,
                'pageOpening' => $pageOpening,
            ])->render(),
            'pagination_html' => view('store-panel::suppliers.partials.ledger_pagination', compact('items'))->render(),
            'summary' => [
                'opening' => $opening,
                'debit'   => $totalDebit,
                'credit'  => $totalCredit,
                'closing' => $closing,
            ],
            'total' => $items->total(),
        ]);
    }

    public function ledgerPrint(Supplier $supplier, Request $request)
    {
        $this->checkSupplierStore($supplier);

        $storeId = $this->storeId();

        $fromDate = $request->get('from_date')
            ? Carbon::parse($request->get('from_date'))->startOfDay()
            : now()->startOfMonth();

        $toDate = $request->get('to_date')
            ? Carbon::parse($request->get('to_date'))->endOfDay()
            : now()->endOfDay();

        $fromYmd = $fromDate->toDateString();
        $toYmd   = $toDate->toDateString();

        $opening = $this->openingBeforeDate($supplier, $fromYmd);
        $union = $this->ledgerUnionQuery((int) $supplier->id, $storeId);

        $rows = DB::query()
            ->fromSub($union, 't')
            ->whereBetween('t.tx_date', [$fromYmd, $toYmd])
            ->orderBy('t.tx_date')
            ->orderBy('t.sort_id')
            ->get();

        $totalDebit  = (float) $rows->sum('debit');
        $totalCredit = (float) $rows->sum('credit');
        $closing     = $opening + ($totalCredit - $totalDebit);

        return view('store-panel::suppliers.print_ledger', compact(
            'supplier',
            'fromDate',
            'toDate',
            'opening',
            'rows',
            'totalDebit',
            'totalCredit',
            'closing'
        ));
    }
}