<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\Models\StorePanel\PosRegister;
use App\Models\StorePanel\PosRegisterSession;
use App\Models\StorePanel\Product;
use App\Models\StorePanel\ProductBatch;
use App\Models\StorePanel\ProductVariant;
use App\Models\StorePanel\Sale;
use App\Models\StorePanel\SaleItem;
use App\Models\StorePanel\SaleReturn;
use App\Models\StorePanel\User;
use App\Models\StorePanel\Warehouse;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\InventoryService;
use App\StorePanel\Services\SaleReturnService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PosReturnController extends Controller
{
    public function screen(Request $request)
    {
        $storeId = $this->currentStoreId();
        $registers = PosRegister::query()->where('store_id', $storeId)->where('status', 'active')->orderBy('name')->get();
        $accounts = Account::query()->paymentTransaction()->with('method:id,name,code,type')
            ->orderByDesc('is_primary')->orderBy('name')
            ->get(['id','name','account_no','provider','payment_method_id','type','is_primary']);
        $warehouses = Warehouse::query()->active()->orderByDesc('is_default')->orderBy('name')->get(['id','name','code','is_default']);
        $defaultWarehouseId = (int) ($request->query('warehouse_id') ?: InventoryService::defaultWarehouseId($storeId));
        $openSession = $this->currentOpenRegisterSession((int) $request->query('session_id', 0) ?: null);
        $accountsJs = $accounts->map(fn ($a) => [
            'id' => $a->id, 'name' => $a->name, 'account_no' => $a->account_no, 'type' => $a->type,
            'method_type' => $a->method?->type, 'method_name' => $a->method?->name,
            'payment_method_id' => $a->payment_method_id,
        ])->values();

        return view('store-panel::pos_returns.fullscreen', compact(
            'registers','accounts','accountsJs','warehouses','defaultWarehouseId','openSession'
        ));
    }

    public function searchInvoices(Request $request)
    {
        $storeId = $this->currentStoreId();
        $v = $request->validate([
            'q' => ['required','string','max:120'],
        ]);
        $q = trim($v['q']);
        if ($q === '') return response()->json(['ok'=>true,'items'=>[]]);

        $items = Sale::query()->where('store_id', $storeId)
            ->where('invoice_no', 'like', "%{$q}%")
            ->where(function ($x) {
                $x->whereNull('status')->orWhere('status', '!=', 'cancelled');
            })
            ->with('customer:id,name,f_name,l_name,phone,email')
            ->orderByRaw('CASE WHEN invoice_no = ? THEN 0 WHEN invoice_no LIKE ? THEN 1 ELSE 2 END', [$q, $q.'%'])
            ->orderByDesc('id')
            ->limit(15)
            ->get(['id','invoice_no','sale_date','customer_id','total','paid_amount','due_amount','status'])
            ->map(function (Sale $sale) {
                $customer = $sale->customer;
                $customerName = $customer?->name ?: trim(($customer?->f_name ?? '').' '.($customer?->l_name ?? ''));
                return [
                    'id'=>(int)$sale->id,
                    'invoice_no'=>$sale->invoice_no,
                    'sale_date'=>$sale->sale_date?->format('Y-m-d'),
                    'customer_name'=>$customerName ?: 'Walk-in',
                    'customer_phone'=>$customer?->phone,
                    'total'=>(float)$sale->total,
                    'paid_amount'=>(float)$sale->paid_amount,
                    'due_amount'=>(float)$sale->due_amount,
                    'status'=>$sale->status,
                ];
            })->values();

        return response()->json(['ok'=>true,'items'=>$items]);
    }

    public function findInvoice(Request $request)
    {
        $storeId = $this->currentStoreId();
        $v = $request->validate([
            'invoice_no' => ['required','string','max:120'],
            'warehouse_id' => ['nullable','integer', Warehouse::existsRuleForCurrentStore()],
        ]);
        $warehouseId = (int) ($v['warehouse_id'] ?? InventoryService::defaultWarehouseId($storeId));
        $sale = Sale::query()->where('store_id', $storeId)
            ->with(['customer:id,name,phone,email','items.product:id,name,sku,barcode,product_code,unit_id,store_id,price,buy_price,stock'])
            ->where('invoice_no', trim($v['invoice_no']))->first();
        if (! $sale) return response()->json(['ok'=>false,'message'=>'Invoice not found.'], 404);
        if ($sale->status === 'cancelled') return response()->json(['ok'=>false,'message'=>'Cancelled invoice cannot be returned.'], 422);

        $saleItemIds = $sale->items->pluck('id')->filter()->values();
        $returnedMap = collect();
        if ($saleItemIds->isNotEmpty()) {
            $returnedMap = DB::table('sale_return_items as sri')
                ->join('sale_returns as sr','sr.id','=','sri.sale_return_id')
                ->where('sr.store_id',$storeId)->where('sr.status','confirmed')
                ->whereIn('sri.sale_item_id',$saleItemIds)
                ->groupBy('sri.sale_item_id')
                ->selectRaw('sri.sale_item_id, SUM(sri.qty) returned_qty')
                ->pluck('returned_qty','sri.sale_item_id');
        }

        $saleGross = (float) ($sale->subtotal ?: $sale->items->sum(fn ($i) => (float)$i->unit_price * (float)$i->qty));
        $headerDiscount = max(0, (float)$sale->discount);
        $headerVat = max(0, (float)$sale->vat);

        $items = $sale->items->map(function (SaleItem $item) use ($returnedMap, $saleGross, $headerDiscount, $headerVat, $warehouseId) {
            $sold = (float)$item->qty;
            $returned = (float)($returnedMap[$item->id] ?? 0);
            $available = max(0, $sold - $returned);
            $lineGross = max(0, (float)$item->unit_price * $sold);
            $share = $saleGross > 0 ? $lineGross / $saleGross : 0;
            $discountUnit = $sold > 0 ? ($headerDiscount * $share) / $sold : 0;
            $vatUnit = $sold > 0 ? ($headerVat * $share) / $sold : 0;
            $netUnit = max(0, (float)$item->unit_price - $discountUnit + $vatUnit);
            $variantId = $item->variant_id ? (int) $item->variant_id : null;
            $variant = $variantId ? ProductVariant::find($variantId) : null;
            $product = $item->product;

            return [
                'sale_item_id'=>(int)$item->id,
                'product_id'=>(int)$item->product_id,
                'product_variant_id'=>$variantId,
                'name'=>$item->product_name ?: $product?->name ?: '-',
                'variant_name'=>$variant?->name,
                'sku'=>$variant?->sku ?: $item->sku ?: $product?->sku,
                'barcode'=>$variant?->barcode ?: $item->barcode ?: $product?->barcode,
                'product_code'=>$item->product_code ?: $product?->product_code,
                'sold_qty'=>$sold,'returned_qty'=>$returned,'available_qty'=>$available,
                'original_unit_price'=>round((float)$item->unit_price,2),
                'allocated_discount_unit'=>round($discountUnit,4),
                'allocated_vat_unit'=>round($vatUnit,4),
                'net_refund_unit'=>round($netUnit,4),
                'batches'=>$this->batchPayload($warehouseId,(int)$item->product_id,$variantId,false),
            ];
        })->values();

        return response()->json([
            'ok'=>true,
            'sale'=>[
                'id'=>(int)$sale->id,'invoice_no'=>$sale->invoice_no,'sale_date'=>$sale->sale_date,
                'customer_id'=>$sale->customer_id ? (int)$sale->customer_id : null,
                'customer'=>$sale->customer ? ['id'=>(int)$sale->customer->id,'name'=>$sale->customer->name,'phone'=>$sale->customer->phone,'email'=>$sale->customer->email] : null,
                'subtotal'=>(float)$sale->subtotal,'discount'=>(float)$sale->discount,'vat'=>(float)$sale->vat,
                'total'=>(float)$sale->total,'paid_amount'=>(float)$sale->paid_amount,'due_amount'=>(float)$sale->due_amount,
                'point_redeemed'=>(float)($sale->point_redeemed ?? 0),'point_discount_amount'=>(float)($sale->point_discount_amount ?? 0),
            ],
            'items'=>$items,
        ]);
    }

    public function searchProducts(Request $request)
    {
        $storeId = $this->currentStoreId();
        $v = $request->validate([
            'q'=>['required','string','max:120'],
            'warehouse_id'=>['nullable','integer', Warehouse::existsRuleForCurrentStore()],
            'purpose'=>['nullable', Rule::in(['return','exchange'])],
        ]);
        $q = trim($v['q']);
        $warehouseId = (int)($v['warehouse_id'] ?? InventoryService::defaultWarehouseId($storeId));
        $forExchange = ($v['purpose'] ?? 'return') === 'exchange';
        if ($q === '') return response()->json(['ok'=>true,'items'=>[]]);

        $productIdsFromVariants = ProductVariant::query()->where(function ($x) use ($q) {
            $x->where('name','like',"%{$q}%")->orWhere('sku','like',"%{$q}%")->orWhere('barcode','like',"%{$q}%");
        })->limit(50)->pluck('product_id');

        $products = Product::query()->where('items.store_id',$storeId)
            ->where(function ($x) use ($q, $productIdsFromVariants) {
                $x->where('items.name','like',"%{$q}%")->orWhere('items.sku','like',"%{$q}%")
                    ->orWhere('items.barcode','like',"%{$q}%")->orWhere('items.product_code','like',"%{$q}%");
                if ($productIdsFromVariants->isNotEmpty()) $x->orWhereIn('items.id',$productIdsFromVariants);
            })
            ->with(['variants' => fn ($x) => $x->orderBy('name')])
            ->orderByRaw("CASE WHEN items.barcode = ? OR items.sku = ? OR items.product_code = ? THEN 0 ELSE 1 END",[$q,$q,$q])
            ->orderBy('items.name')->limit(25)->get();

        $items = collect();
        foreach ($products as $product) {
            $variants = $product->variants ?? collect();
            if ($variants->isNotEmpty()) {
                foreach ($variants as $variant) {
                    $haystack = strtolower(implode(' ',[$product->name,$product->sku,$product->barcode,$product->product_code,$variant->name,$variant->sku,$variant->barcode]));
                    if (! str_contains($haystack, strtolower($q))) continue;
                    $stock = InventoryService::availableQty($warehouseId,(int)$product->id,(int)$variant->id);
                    if ($forExchange && $stock <= 0) continue;
                    $items->push($this->productPayload($product,$variant,$warehouseId,$stock,$forExchange));
                }
            } else {
                $stock = InventoryService::availableQty($warehouseId,(int)$product->id,null);
                if ($forExchange && $stock <= 0) continue;
                $items->push($this->productPayload($product,null,$warehouseId,$stock,$forExchange));
            }
        }

        return response()->json(['ok'=>true,'items'=>$items->take(30)->values()]);
    }

    public function searchCustomers(Request $request)
    {
        $v = $request->validate(['q'=>['required','string','max:120']]);
        $q = trim($v['q']);
        $items = User::forCurrentStore()->where(function ($x) use ($q) {
            $x->where('name','like',"%{$q}%")
                ->orWhere('f_name','like',"%{$q}%")
                ->orWhere('l_name','like',"%{$q}%")
                ->orWhere('phone','like',"%{$q}%")
                ->orWhere('code','like',"%{$q}%")
                ->orWhere('email','like',"%{$q}%");
        })->when(Schema::hasColumn('users','status'), fn($x) => $x->where(function($w){
            $w->where('status',1)->orWhere('status','active');
        }))->orderByRaw("COALESCE(NULLIF(name, ''), CONCAT(COALESCE(f_name, ''), ' ', COALESCE(l_name, ''))) ASC")
          ->limit(20)->get(['id','name','f_name','l_name','phone','email','wallet_balance'])
          ->map(fn ($u) => ['id'=>(int)$u->id,'name'=>$u->name ?: trim(($u->f_name ?? '').' '.($u->l_name ?? '')),'phone'=>$u->phone,'email'=>$u->email,'wallet_balance'=>(float)$u->wallet_balance]);
        return response()->json(['ok'=>true,'items'=>$items]);
    }

    public function store(Request $request, SaleReturnService $service)
    {
        $storeId = $this->currentStoreId();
        $data = $request->validate([
            'mode'=>['required',Rule::in(['refund','exchange','adjustment'])],
            'sale_id'=>['nullable','integer',Rule::exists('sales','id')->where(fn($q)=>$q->where('store_id',$storeId))],
            'customer_id'=>['nullable','integer',User::existsRuleForCurrentStore()],
            'warehouse_id'=>['required','integer',Warehouse::existsRuleForCurrentStore()],
            'pos_register_id'=>['nullable','integer',PosRegister::existsRuleForCurrentStore()],
            'pos_register_session_id'=>['nullable','integer'],
            'return_items'=>['required','array','min:1'],
            'return_items.*.sale_item_id'=>['nullable','integer'],
            'return_items.*.product_id'=>['required','integer',Rule::exists('items','id')->where(fn($q)=>$q->where('store_id',$storeId))],
            'return_items.*.product_variant_id'=>['nullable','integer'],
            'return_items.*.product_batch_id'=>['nullable','integer','exists:product_batches,id'],
            'return_items.*.disposition'=>['required',Rule::in(['restock','damaged','expired','scrap','quarantine'])],
            'return_items.*.qty'=>['required','numeric','min:0.001'],
            'exchange_items'=>['nullable','array'],
            'exchange_items.*.product_id'=>['required_with:exchange_items','integer',Rule::exists('items','id')->where(fn($q)=>$q->where('store_id',$storeId))],
            'exchange_items.*.product_variant_id'=>['nullable','integer','exists:product_variants,id'],
            'exchange_items.*.product_batch_id'=>['nullable','integer','exists:product_batches,id'],
            'exchange_items.*.qty'=>['required_with:exchange_items','numeric','min:0.001'],
            'exchange_items.*.unit_price'=>['required_with:exchange_items','numeric','min:0.01','max:999999999.99'],
            'refund_payments'=>['nullable','array'],
            'refund_payments.*.account_id'=>['required_with:refund_payments','integer',Account::existsRuleForCurrentStore()],
            'refund_payments.*.amount'=>['required_with:refund_payments','numeric','min:0.01'],
            'refund_payments.*.reference'=>['nullable','string','max:120'],
            'reason'=>['required','string','max:255'],
            'note'=>['nullable','string','max:1000'],
            'manager_password'=>['nullable','string','max:255'],
        ]);

        $sale = null;
        if (! empty($data['sale_id'])) {
            $sale = Sale::query()->where('store_id',$storeId)->whereKey((int)$data['sale_id'])->firstOrFail();
            if ($sale->customer_id) $data['customer_id'] = (int)$sale->customer_id;
            elseif (! empty($data['customer_id'])) {
                throw ValidationException::withMessages(['customer_id'=>'This invoice was a walk-in sale; do not attach a different customer to it.']);
            }
        } else {
            if (empty($data['customer_id'])) throw ValidationException::withMessages(['customer_id'=>'Customer is required for a direct return.']);
            if (empty($data['manager_password'])) throw ValidationException::withMessages(['manager_password'=>'Manager password is required for a direct return.']);
            [$managerId, $managerType] = $this->verifyManagerPassword($data['manager_password']);
            $data['authorized_by'] = $managerId;
            $data['authorized_by_type'] = $managerType;
        }

        if (($data['mode'] ?? '') === 'adjustment' && empty($data['customer_id'])) {
            throw ValidationException::withMessages(['customer_id'=>'Customer is required for store credit adjustment.']);
        }

        $session = $this->currentOpenRegisterSession(!empty($data['pos_register_session_id']) ? (int)$data['pos_register_session_id'] : null);
        if ($session) {
            $data['pos_register_session_id'] = (int)$session->id;
            $data['pos_register_id'] = (int)$session->pos_register_id;
        } else {
            $data['pos_register_session_id'] = null;
            $data['pos_register_id'] = null;
        }

        foreach (($data['refund_payments'] ?? []) as $i => &$payment) {
            $account = Account::query()->paymentTransaction()->whereKey((int)$payment['account_id'])->first();
            if (! $account || ! $account->payment_method_id) {
                throw ValidationException::withMessages(["refund_payments.$i.account_id"=>'Select an active cash/bank/mobile account linked to a payment method.']);
            }
            $payment['payment_method_id'] = (int)$account->payment_method_id;
        }
        unset($payment);

        $result = $service->process($data, storeConfigHelper::actorId());
        return response()->json($result);
    }

    public function print(SaleReturn $sale_return)
    {
        abort_if((int)$sale_return->store_id !== $this->currentStoreId(),403);
        $sale_return->load([
            'customer','sale','user','warehouse','items.product','items.variant','items.batch','items.warehouse',
            'payments.method','payments.account','exchangeSale.items.product','exchangeSale.items.variant','exchangeSale.items.batch',
        ]);
        return view('store-panel::pos_returns.print_thermal', [
            'return'=>$sale_return,'items'=>$sale_return->items,'payments'=>$sale_return->payments,
        ]);
    }

    private function productPayload($product, ?ProductVariant $variant, int $warehouseId, float $stock, bool $forExchange): array
    {
        return [
            'product_id'=>(int)$product->id,'product_variant_id'=>$variant?->id,
            'name'=>$product->name,'variant_name'=>$variant?->name,
            'sku'=>$variant?->sku ?: $product->sku,'barcode'=>$variant?->barcode ?: $product->barcode,'product_code'=>$product->product_code,
            'price'=>(float)($variant?->sell_price ?? $product->price ?? 0),'buy_price'=>(float)($variant?->buy_price ?? $product->buy_price ?? 0),
            'stock'=>round($stock,3),'batches'=>$this->batchPayload($warehouseId,(int)$product->id,$variant?->id,$forExchange),
        ];
    }

    private function batchPayload(int $warehouseId, int $productId, ?int $variantId, bool $forSale): array
    {
        $q = ProductBatch::query()->where('warehouse_id',$warehouseId)->where('product_id',$productId)
            ->when($variantId,fn($x)=>$x->where('product_variant_id',$variantId),fn($x)=>$x->whereNull('product_variant_id'));
        if ($forSale) {
            $q->where('qty','>',0)->where('status','active')
                ->where(fn($x)=>$x->whereNull('expiry_date')->orWhereDate('expiry_date','>=',now()->toDateString()));
        }
        return $q->orderByRaw('expiry_date IS NULL, expiry_date ASC')->orderBy('id')->limit(30)->get()
            ->map(fn($b)=>[
                'id'=>(int)$b->id,'batch_no'=>$b->batch_no,'lot_no'=>$b->lot_no,
                'mfg_date'=>$b->mfg_date?->format('Y-m-d'),'expiry_date'=>$b->expiry_date?->format('Y-m-d'),
                'qty'=>(float)$b->qty,'status'=>$b->status,
            ])->values()->all();
    }

    private function currentOpenRegisterSession(?int $sessionId = null): ?PosRegisterSession
    {
        $query = PosRegisterSession::query()->where('store_id',$this->currentStoreId())
            ->where('opened_by',(int)storeConfigHelper::actorId())->where('status','open');
        if ($sessionId) $query->whereKey($sessionId);
        if (Schema::hasColumn('pos_register_sessions','opened_by_type')) $query->where('opened_by_type',(string)storeConfigHelper::authType());
        return $query->latest('id')->first();
    }

    private function verifyManagerPassword(string $password): array
    {
        $manager = null;
        if (storeConfigHelper::isAdmin()) {
            $manager = storeConfigHelper::admin();
            $managerType = 'admin';
        } elseif (storeConfigHelper::vendor()) {
            $manager = storeConfigHelper::vendor();
            $managerType = 'vendor';
        } else {
            $vendorId = storeConfigHelper::vendorId();
            $manager = $vendorId ? \App\Models\Vendor::query()->find($vendorId) : null;
            $managerType = 'vendor';
        }
        if (! $manager || ! Hash::check($password,(string)$manager->password)) {
            throw ValidationException::withMessages(['manager_password'=>'Manager password is incorrect.']);
        }
        return [(int) $manager->id, $managerType];
    }

    private function currentStoreId(): int
    {
        $storeId = storeConfigHelper::storeId();
        abort_if(! $storeId,403,'No store assigned.');
        return (int)$storeId;
    }
}
