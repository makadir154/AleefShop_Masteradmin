<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        $this->addOrderColumns();
        $this->addShipmentOrderColumn();
        $this->backfillCoreOrders();
        $this->migrateLegacyEcommerceOrders();
    }

    private function addOrderColumns(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('orders', 'legacy_ecommerce_order_id')) {
                $table->unsignedBigInteger('legacy_ecommerce_order_id')->nullable()->index();
            }
            if (! Schema::hasColumn('orders', 'order_no')) {
                $table->string('order_no', 80)->nullable()->index();
            }
            if (! Schema::hasColumn('orders', 'order_date')) {
                $table->date('order_date')->nullable()->index();
            }
            if (! Schema::hasColumn('orders', 'order_time')) {
                $table->time('order_time')->nullable();
            }
            if (! Schema::hasColumn('orders', 'order_source')) {
                $table->string('order_source', 50)->nullable()->index();
            }
            if (! Schema::hasColumn('orders', 'customer_name')) {
                $table->string('customer_name', 180)->nullable();
            }
            if (! Schema::hasColumn('orders', 'customer_phone')) {
                $table->string('customer_phone', 60)->nullable();
            }
            if (! Schema::hasColumn('orders', 'customer_email')) {
                $table->string('customer_email', 180)->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipping_address')) {
                $table->string('shipping_address', 255)->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipping_city')) {
                $table->string('shipping_city', 120)->nullable();
            }
            if (! Schema::hasColumn('orders', 'shipping_area')) {
                $table->string('shipping_area', 120)->nullable();
            }
            if (! Schema::hasColumn('orders', 'subtotal')) {
                $table->decimal('subtotal', 24, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'delivery_status')) {
                $table->string('delivery_status', 40)->default('pending')->index();
            }
            if (! Schema::hasColumn('orders', 'point_redeemed')) {
                $table->decimal('point_redeemed', 14, 3)->default(0);
            }
            if (! Schema::hasColumn('orders', 'point_discount_amount')) {
                $table->decimal('point_discount_amount', 14, 2)->default(0);
            }
            if (! Schema::hasColumn('orders', 'point_exchange_rate')) {
                $table->decimal('point_exchange_rate', 14, 6)->default(100);
            }
            if (! Schema::hasColumn('orders', 'admin_note')) {
                $table->text('admin_note')->nullable();
            }
            if (! Schema::hasColumn('orders', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable();
            }
            if (! Schema::hasColumn('orders', 'assigned_delivery_man_id')) {
                $table->unsignedBigInteger('assigned_delivery_man_id')->nullable()->index();
            }
            if (! Schema::hasColumn('orders', 'tracking_no')) {
                $table->string('tracking_no', 120)->nullable()->index();
            }
            if (! Schema::hasColumn('orders', 'delivery_note')) {
                $table->string('delivery_note', 500)->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_assigned_at')) {
                $table->timestamp('delivery_assigned_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_assigned_by')) {
                $table->unsignedBigInteger('delivery_assigned_by')->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable();
            }
        });
    }

    private function addShipmentOrderColumn(): void
    {
        if (Schema::hasTable('ecommerce_shipments') && ! Schema::hasColumn('ecommerce_shipments', 'order_id')) {
            Schema::table('ecommerce_shipments', function (Blueprint $table): void {
                $table->unsignedBigInteger('order_id')->nullable()->index();
            });
        }
    }

    private function backfillCoreOrders(): void
    {
        DB::table('orders')->orderBy('id')->chunkById(250, function ($orders): void {
            foreach ($orders as $order) {
                $address = $this->decodeAddress($order->delivery_address ?? null);
                $user = ! empty($order->user_id) && Schema::hasTable('users')
                    ? DB::table('users')->where('id', $order->user_id)->first()
                    : null;

                $name = $order->customer_name
                    ?: ($address['contact_person_name'] ?? null)
                    ?: ($user->name ?? trim(($user->f_name ?? '') . ' ' . ($user->l_name ?? '')))
                    ?: 'Walk-in Customer';

                $subtotal = (float) ($order->subtotal ?? 0);
                if ($subtotal <= 0) {
                    $subtotal = max(0, (float) $order->order_amount
                        + (float) $order->store_discount_amount
                        + (float) $order->coupon_discount_amount
                        - (float) $order->total_tax_amount
                        - (float) $order->delivery_charge);
                }

                DB::table('orders')->where('id', $order->id)->update([
                    'order_no' => $order->order_no ?: ('ORD-' . $order->id),
                    'order_date' => $order->order_date ?: optional($order->created_at ? \Carbon\Carbon::parse($order->created_at) : now())->toDateString(),
                    'order_time' => $order->order_time ?: ($order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('H:i:s') : null),
                    'order_source' => $order->order_source ?: 'website',
                    'customer_name' => $name,
                    'customer_phone' => $order->customer_phone ?: ($address['contact_person_number'] ?? ($user->phone ?? null)),
                    'customer_email' => $order->customer_email ?: ($address['contact_person_email'] ?? ($user->email ?? null)),
                    'shipping_address' => $order->shipping_address ?: ($address['address'] ?? null),
                    'shipping_city' => $order->shipping_city ?: ($address['city'] ?? null),
                    'shipping_area' => $order->shipping_area ?: ($address['area'] ?? null),
                    'subtotal' => $subtotal,
                    'delivery_status' => empty($order->delivery_status)
                        || ($order->delivery_status === 'pending' && in_array($order->order_status, ['packed', 'shipped', 'delivered', 'returned', 'failed'], true))
                            ? $this->deliveryStatus((string) $order->order_status)
                            : $order->delivery_status,
                    'admin_note' => $order->admin_note ?: $order->order_note,
                    'assigned_delivery_man_id' => $order->assigned_delivery_man_id ?: $order->delivery_man_id,
                    'delivered_at' => $order->delivered_at ?: ($order->delivered ?? null),
                ]);
            }
        });
    }

    private function migrateLegacyEcommerceOrders(): void
    {
        if (! Schema::hasTable('ecommerce_orders')) {
            return;
        }

        DB::table('ecommerce_orders')->orderBy('id')->chunkById(100, function ($legacyOrders): void {
            foreach ($legacyOrders as $legacy) {
                if (DB::table('orders')->where('legacy_ecommerce_order_id', $legacy->id)->exists()) {
                    continue;
                }

                DB::transaction(function () use ($legacy): void {
                    $store = Schema::hasTable('stores')
                        ? DB::table('stores')->where('id', $legacy->store_id)->first()
                        : null;
                    $status = $legacy->order_status === 'cancelled' ? 'canceled' : $legacy->order_status;

                    $orderId = DB::table('orders')->insertGetId([
                        'legacy_ecommerce_order_id' => $legacy->id,
                        'user_id' => $legacy->customer_id,
                        'order_amount' => $legacy->total,
                        'currency_code' => substr((string) ($store->currency_code ?? 'BDT'), 0, 3),
                        'exchange_rate' => 1,
                        'coupon_discount_amount' => $legacy->coupon_discount,
                        'coupon_code' => $legacy->coupon_code,
                        'payment_status' => $legacy->payment_status,
                        'order_status' => $status,
                        'total_tax_amount' => $legacy->vat,
                        'payment_method' => $legacy->payment_method,
                        'transaction_reference' => substr((string) $legacy->transaction_no, 0, 30) ?: null,
                        'delivery_man_id' => $legacy->delivery_man_id,
                        'order_note' => $legacy->admin_note ?: $legacy->customer_note,
                        'order_type' => 'delivery',
                        'store_id' => $legacy->store_id,
                        'delivery_charge' => $legacy->shipping_charge,
                        'schedule_at' => $legacy->created_at,
                        'delivery_address' => json_encode([
                            'contact_person_name' => $legacy->customer_name,
                            'contact_person_number' => $legacy->customer_phone,
                            'contact_person_email' => $legacy->customer_email,
                            'address' => $legacy->shipping_address,
                            'city' => $legacy->shipping_city,
                            'area' => $legacy->shipping_area,
                        ]),
                        'store_discount_amount' => $legacy->discount,
                        'zone_id' => $store->zone_id ?? null,
                        'module_id' => $store->module_id ?? 1,
                        'partially_paid_amount' => $legacy->paid_amount,
                        'created_at' => $legacy->created_at,
                        'updated_at' => $legacy->updated_at,
                        'order_no' => $legacy->order_no,
                        'order_date' => $legacy->order_date,
                        'order_time' => $legacy->order_time,
                        'order_source' => $legacy->order_source,
                        'customer_name' => $legacy->customer_name,
                        'customer_phone' => $legacy->customer_phone,
                        'customer_email' => $legacy->customer_email,
                        'shipping_address' => $legacy->shipping_address,
                        'shipping_city' => $legacy->shipping_city,
                        'shipping_area' => $legacy->shipping_area,
                        'subtotal' => $legacy->subtotal,
                        'delivery_status' => $legacy->delivery_status,
                        'point_redeemed' => $legacy->point_redeemed,
                        'point_discount_amount' => $legacy->point_discount_amount,
                        'point_exchange_rate' => $legacy->point_exchange_rate,
                        'admin_note' => $legacy->admin_note,
                        'created_by' => $legacy->created_by,
                        'assigned_delivery_man_id' => $legacy->assigned_delivery_man_id,
                        'tracking_no' => $legacy->tracking_no,
                        'delivery_note' => $legacy->delivery_note,
                        'delivery_assigned_at' => $legacy->delivery_assigned_at,
                        'delivery_assigned_by' => $legacy->delivery_assigned_by,
                        'delivered_at' => $legacy->delivered_at,
                    ]);

                    $this->migrateLegacyItems((int) $legacy->id, $orderId);
                    $this->migrateLegacyPayments((int) $legacy->id, $orderId);

                    if (Schema::hasTable('ecommerce_shipments') && Schema::hasColumn('ecommerce_shipments', 'order_id')) {
                        DB::table('ecommerce_shipments')
                            ->where('ecommerce_order_id', $legacy->id)
                            ->update(['order_id' => $orderId]);
                    }
                });
            }
        });
    }

    private function migrateLegacyItems(int $legacyOrderId, int $orderId): void
    {
        if (! Schema::hasTable('ecommerce_order_items') || ! Schema::hasTable('order_details')) {
            return;
        }

        foreach (DB::table('ecommerce_order_items')->where('ecommerce_order_id', $legacyOrderId)->get() as $item) {
            DB::table('order_details')->insert([
                'item_id' => $item->product_id,
                'order_id' => $orderId,
                'price' => $item->unit_price,
                'item_details' => json_encode([
                    'id' => $item->product_id,
                    'name' => $item->product_name,
                    'sku' => $item->sku,
                    'variant_name' => $item->variant_name,
                ]),
                'variation' => json_encode([]),
                'add_ons' => json_encode([]),
                'discount_on_item' => $item->discount,
                'discount_type' => 'amount',
                'quantity' => max(1, (int) round((float) $item->qty)),
                'tax_amount' => 0,
                'total_add_on_price' => 0,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
            ]);
        }
    }

    private function migrateLegacyPayments(int $legacyOrderId, int $orderId): void
    {
        if (! Schema::hasTable('ecommerce_order_payments') || ! Schema::hasTable('order_payments')) {
            return;
        }

        foreach (DB::table('ecommerce_order_payments')->where('ecommerce_order_id', $legacyOrderId)->get() as $payment) {
            if ((float) $payment->amount <= 0) {
                continue;
            }

            DB::table('order_payments')->insert([
                'order_id' => $orderId,
                'transaction_ref' => $payment->reference,
                'amount' => $payment->amount,
                'currency_code' => 'BDT',
                'exchange_rate' => 1,
                'original_amount' => $payment->amount,
                'payment_status' => 'paid',
                'payment_method' => $payment->payment_method ?: 'cash',
                'created_at' => $payment->created_at,
                'updated_at' => $payment->updated_at,
            ]);
        }
    }

    private function decodeAddress($value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : ['address' => $value];
    }

    private function deliveryStatus(string $orderStatus): string
    {
        return match ($orderStatus) {
            'packed' => 'ready',
            'shipped', 'delivered', 'returned' => $orderStatus,
            'failed' => 'failed',
            default => 'pending',
        };
    }

    public function down(): void
    {
        // The shared order history is intentionally retained.
    }
};
