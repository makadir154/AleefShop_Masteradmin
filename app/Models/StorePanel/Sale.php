<?php

namespace App\Models\StorePanel;

use App\Services\OrderRewardSettlementService;
use Illuminate\Database\Eloquent\Model;

class Sale extends StoreScopedModel
{
    protected static function booted(): void
    {
        parent::booted();

        // Every Store Front POS Sale, including Restaurant/Pharmacy POS flows,
        // enters the shared seven-day protection engine. Existing explicit POS
        // controller calls remain safe because the settlement is idempotent.
        static::created(function (Sale $sale) {
            app(OrderRewardSettlementService::class)->openPosSale(
                $sale,
                (int) ($sale->customer_id ?? 0) ?: null,
                (float) ($sale->point_earned ?? 0)
            );
        });

        static::updated(function (Sale $sale) {
            if ($sale->wasChanged('status') && strtolower((string) $sale->status) === 'cancelled') {
                app(OrderRewardSettlementService::class)->reverse(
                    'pos_sale',
                    (int) $sale->id,
                    'system',
                    0,
                    'Automatic POS reward reversal: sale was cancelled.'
                );
                return;
            }

            if ($sale->wasChanged(['due_amount', 'paid_amount', 'point_earned', 'customer_id', 'status'])) {
                app(OrderRewardSettlementService::class)->openPosSale(
                    $sale,
                    (int) ($sale->customer_id ?? 0) ?: null,
                    (float) ($sale->point_earned ?? 0)
                );
            }
        });
    }

    protected $fillable = [
        'invoice_no',
        'sale_date',
        'sale_time',
        'sold_at',
        'is_pos',
        'order_type',
        'customer_id',
        'delivery_man_id',
        'delivery_customer_name',
        'delivery_phone',
        'delivery_address',
        'delivery_area',
        'delivery_note',
        'delivery_status',
        'delivery_assigned_at',
        'delivered_at',
        'payment_type',
        'pos_register_id',
        'pos_register_session_id',
        'branch_id',
        'cash_counter_id',
        'warehouse_id',
        'user_id',

        'subtotal',
        'add_on_total',
        'discount',
        'discount_type',
        'discount_percent',
        'vat',
        'shipping_charge',
        'vat_type',
        'vat_percent',
        'country_tax_revision_id',
        'country_tax_policy_version',
        'rounding',
        'total',
        'paid_amount',
        'due_amount',
        'change_amount',
        'point_earned',
        'point_redeemed',
        'point_discount_amount',
        'point_exchange_rate',
        'point_minimum_redeem',
        'points_awarded_at',

        'is_hold',
        'hold_no',
        'is_printed',
        'print_count',
        'status',
        'remark',
        'note',
        'reference_no',
        'source',
        'device_name',
        'ecommerce_order_id',
        'online_order_id',
        'checkout_started_at',
        'checkout_duration_seconds',
    ];

    protected $casts = [
        'sale_date'    => 'date',
        'sale_time'    => 'datetime:H:i:s',
        'sold_at'      => 'datetime',
        'is_pos'       => 'boolean',
        'delivery_assigned_at' => 'datetime',
        'delivered_at' => 'datetime',
        'is_hold'      => 'boolean',
        'is_printed'   => 'boolean',
        'subtotal'     => 'decimal:2',
        'add_on_total' => 'decimal:2',
        'discount'     => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'vat'          => 'decimal:2',
        'shipping_charge' => 'decimal:2',
        'vat_percent'  => 'decimal:2',
        'country_tax_revision_id' => 'integer',
        'country_tax_policy_version' => 'integer',
        'rounding'     => 'decimal:2',
        'total'        => 'decimal:2',
        'paid_amount'  => 'decimal:2',
        'due_amount'   => 'decimal:2',
        'change_amount' => 'decimal:2',
        'point_earned' => 'decimal:3',
        'point_redeemed' => 'decimal:3',
        'point_discount_amount' => 'decimal:2',
        'point_exchange_rate' => 'decimal:6',
        'point_minimum_redeem' => 'decimal:3',
        'points_awarded_at' => 'datetime',
        'print_count'  => 'integer',
        'online_order_id' => 'integer',
        'ecommerce_order_id' => 'integer',
        'checkout_started_at' => 'datetime',
        'checkout_duration_seconds' => 'integer',
    ];

    // ---------------- Relationships ----------------

    public function items()
    {
        // sale_items.sale_id
        return $this->hasMany(SaleItem::class, 'sale_id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id'); // cashier
    }

    // POS payment rows stored in sale_payments.

    public function deliveryMan()
    {
        return $this->belongsTo(DeliveryMan::class, 'delivery_man_id');
    }

    public function payments()
    {
        return $this->hasMany(SalePayment::class, 'sale_id');
    }

    // Optional (only if these columns exist in sales table)
    public function posRegister()
    {
        return $this->belongsTo(PosRegister::class, 'pos_register_id');
    }

    public function posSession()
    {
        return $this->belongsTo(PosRegisterSession::class, 'pos_register_session_id');
    }

    public function salePayments()
    {
        return $this->hasMany(\App\Models\StorePanel\SalePayment::class,'sale_id');
    }

    public function customerPayments()
    {
        return $this->hasMany(\App\Models\StorePanel\CustomerPayment::class);
    }
    public function customerPaymentAllocations()
    {
        return $this->hasMany(CustomerPaymentAllocation::class, 'sale_id')->where('kind', 'sale');
    }

}
