<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class SaleReturnController extends Controller
{
    public function index()
    {
        $storeId = $this->currentStoreId();

        /*
        |--------------------------------------------------------------------------
        | Customer source
        |--------------------------------------------------------------------------
        | Your old controller uses User as customer. If users table has store_id,
        | this will show only current store customers; otherwise it keeps old logic.
        */
        $userTable = (new User())->getTable();

        $customers = User::forCurrentStore()
            ->when(Schema::hasColumn($userTable, 'store_id'), function ($query) use ($userTable, $storeId) {
                $query->where($userTable . '.store_id', $storeId);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'phone']);

        return view('store-panel::sale_returns.index', compact('customers'));
    }

    public function fetch(Request $request)
    {
        $storeId = $this->currentStoreId();

        $q = trim((string) $request->get('q', ''));
        $customerId = $request->get('customer_id');
        $from = $request->get('from_date');
        $to = $request->get('to_date');
        $mode = $request->get('mode');
        $status = $request->get('status');

        $perPage = (int) $request->get('per_page', 10);
        $perPage = in_array($perPage, [10, 20, 30, 40, 50, 100], true) ? $perPage : 10;

        $query = $this->ownedSaleReturnQuery($storeId)
            ->with([
                'customer:id,name,phone',
                'sale:id,invoice_no',
                'user:id,name',
            ])
            ->when($from, function ($qr) use ($from) {
                $qr->whereDate('return_date', '>=', Carbon::parse($from)->toDateString());
            })
            ->when($to, function ($qr) use ($to) {
                $qr->whereDate('return_date', '<=', Carbon::parse($to)->toDateString());
            })
            ->when($customerId, fn ($qr) => $qr->where('customer_id', $customerId))
            ->when($mode, fn ($qr) => $qr->where('mode', $mode))
            ->when($status, fn ($qr) => $qr->where('status', $status))
            ->when($q !== '', function ($qr) use ($q, $storeId) {
                $qr->where(function ($w) use ($q, $storeId) {
                    $w->where('return_no', 'like', "%{$q}%")
                        ->orWhereHas('sale', function ($sale) use ($q, $storeId) {
                            $sale->where('invoice_no', 'like', "%{$q}%");

                            if ($this->salesTableHasStoreId()) {
                                $sale->where('store_id', $storeId);
                            }
                        });
                });
            })
            ->latest('id');

        $data = $query->paginate($perPage)->appends([
            'q' => $q,
            'customer_id' => $customerId,
            'from_date' => $from,
            'to_date' => $to,
            'mode' => $mode,
            'status' => $status,
            'per_page' => $perPage,
        ]);

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::sale_returns._rows', ['q' => $data])->render(),
            'pagination_html' => $this->paginationButtons($data),
            'total' => $data->total(),
            'per_page' => $data->perPage(),
            'current_page' => $data->currentPage(),
            'last_page' => $data->lastPage(),
        ]);
    }

    public function destroy(SaleReturn $saleReturn)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnSaleReturn($saleReturn, $storeId);

        /*
        |--------------------------------------------------------------------------
        | Safety
        |--------------------------------------------------------------------------
        | Confirmed returns may already affect stock/payment/refund records.
        | Block delete to avoid wrong accounting/stock.
        */
        if ($saleReturn->status === 'confirmed') {
            return response()->json([
                'ok' => false,
                'message' => 'Confirmed return cannot be deleted.',
            ], 403);
        }

        $saleReturn->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Sale return deleted',
        ]);
    }

    public function print(SaleReturn $saleReturn)
    {
        $storeId = $this->currentStoreId();
        $this->ensureOwnSaleReturn($saleReturn, $storeId);

        $saleReturn->load([
            'customer',
            'sale',
            'user',
            'exchangeSale',
            'items.product',
            'payments.method',
        ]);

        $return = $saleReturn;
        $items = $saleReturn->items;
        $payments = $saleReturn->payments;

        return view('store-panel::pos_returns.print_thermal', compact('return', 'items', 'payments'));
    }

    private function paginationButtons($paginator): string
    {
        if ($paginator->lastPage() <= 1) {
            return '';
        }

        $current = $paginator->currentPage();
        $last = $paginator->lastPage();

        $btn = function ($page, $label = null, $active = false, $disabled = false) {
            $label = $label ?? $page;

            $cls = 'inline-flex items-center justify-center h-9 px-3 border-2 border-gray-200 hover:bg-gray-50';

            if ($active) {
                $cls .= ' bg-gray-900 text-white border-gray-900 hover:bg-gray-800';
            }

            if ($disabled) {
                $cls .= ' opacity-40 pointer-events-none';
            }

            return '<a href="#" data-page="' . $page . '" class="' . $cls . '">' . $label . '</a>';
        };

        $html = '<div class="flex flex-wrap gap-2 justify-end">';

        $html .= $btn(max(1, $current - 1), 'Prev', false, $current <= 1);

        $start = max(1, $current - 2);
        $end = min($last, $current + 2);

        if ($start > 1) {
            $html .= $btn(1, '1', $current === 1);

            if ($start > 2) {
                $html .= '<span class="h-9 px-2 flex items-center text-gray-500">…</span>';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            $html .= $btn($i, (string) $i, $i === $current);
        }

        if ($end < $last) {
            if ($end < $last - 1) {
                $html .= '<span class="h-9 px-2 flex items-center text-gray-500">…</span>';
            }

            $html .= $btn($last, (string) $last, $current === $last);
        }

        $html .= $btn(min($last, $current + 1), 'Next', false, $current >= $last);

        $html .= '</div>';

        return $html;
    }

    private function ownedSaleReturnQuery(int $storeId)
    {
        $returnTable = (new SaleReturn())->getTable();

        return SaleReturn::query()
            ->when(
                Schema::hasColumn($returnTable, 'store_id'),
                function ($query) use ($returnTable, $storeId) {
                    $query->where($returnTable . '.store_id', $storeId);
                },
                function ($query) use ($storeId) {
                    if ($this->salesTableHasStoreId()) {
                        $query->whereHas('sale', function ($sale) use ($storeId) {
                            $sale->where('store_id', $storeId);
                        });
                    }
                }
            );
    }

    private function ensureOwnSaleReturn(SaleReturn $saleReturn, int $storeId): void
    {
        $exists = $this->ownedSaleReturnQuery($storeId)
            ->whereKey($saleReturn->getKey())
            ->exists();

        abort_if(! $exists, 403, 'This sale return does not belong to your store.');
    }

    private function salesTableHasStoreId(): bool
    {
        return Schema::hasTable('sales') && Schema::hasColumn('sales', 'store_id');
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();

        abort_if(! $storeId, 403, 'No store assigned to this vendor.');

        return (int) $storeId;
    }
}
