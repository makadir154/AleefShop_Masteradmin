<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\ExpenseType;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseTypeController extends Controller
{
    public function index()
    {
        return view('store-panel::expense_types.index');
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = ExpenseType::query()
            ->when($q, fn($qr) => $qr->where('name','like',"%{$q}%"))
            ->orderBy('name')
            ->paginate(10)
            ->appends(['q'=>$q]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::expense_types.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::expense_types.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120','unique:expense_types,name'],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        ExpenseType::create($data);

        return response()->json(['ok'=>true,'message'=>'Expense type created.']);
    }

    public function update(Request $request, ExpenseType $expenseType)
    {
        $data = $request->validate([
            'name' => ['required','string','max:120', Rule::unique('expense_types','name')->ignore($expenseType->id)],
            'status' => ['required', Rule::in(['active','inactive'])],
        ]);

        $expenseType->update($data);

        return response()->json(['ok'=>true,'message'=>'Expense type updated.']);
    }

    public function destroy(ExpenseType $expenseType)
    {
        // If you want to block delete when used by expenses, change FK to restrict and catch exception.
        $expenseType->delete();

        return response()->json(['ok'=>true,'message'=>'Expense type deleted.']);
    }
}
