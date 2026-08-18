<?php

namespace App\Http\Controllers\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;

use App\Models\StorePanel\CourierPayment;
use App\Models\StorePanel\CourierPaymentAllocation;
use App\Models\StorePanel\CourierShipment;
use App\Models\StorePanel\Account;
use App\Models\StorePanel\AccountTransaction;
use App\Models\StorePanel\PaymentMethod;
use App\Models\StorePanel\User;
use App\StorePanel\Services\StoreDocumentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CourierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $senders = User::forCurrentStore()
            ->where('status', 1)
            ->whereIn('type', ['sender', 'both'])
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'address', 'city',]);

        $selectedSenderId = $request->get('sender_id');

        return view('store-panel::courier.payments.index', compact('senders', 'selectedSenderId'));
    }

    public function shipments(Request $request)
    {
        $senderId = (int) $request->get('sender_id');

        if (!$senderId) {
            return response()->json(['ok' => true, 'items' => []]);
        }

        $items = CourierShipment::query()
            ->where('sender_user_id', $senderId)
            ->where('status', '!=', 'cancelled')
            ->where('due_amount', '>', 0)
            ->orderBy('booking_date')
            ->orderBy('id')
            ->get(['id', 'tracking_no', 'booking_date', 'total_charge', 'paid_amount', 'due_amount', 'status'])
            ->map(function ($shipment) {
                return [
                    'id' => $shipment->id,
                    'tracking_no' => $shipment->tracking_no,
                    'booking_date' => $shipment->booking_date ? $shipment->booking_date->format('Y-m-d') : '',
                    'total' => round((float) $shipment->total_charge, 2),
                    'paid' => round((float) $shipment->paid_amount, 2),
                    'due' => round((float) $shipment->due_amount, 2),
                    'status' => $shipment->status,
                ];
            })
            ->values();

        return response()->json(['ok' => true, 'items' => $items]);
    }

    public function fetch(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $senderId = $request->get('sender_id');

        $base = CourierPayment::query()
            ->with([
                'sender:id,name,phone,email,address,city,area',
                'shipment:id,tracking_no,booking_date,total_charge,sender_user_id',
                'allocations:id,courier_payment_id,courier_shipment_id,amount,discount',
            ])
            ->when($senderId, fn($qr) => $qr->where('sender_id', $senderId))
            ->when($q, function ($qr) use ($q) {
                $qr->where(function ($w) use ($q) {
                    $w->where('payment_no', 'like', "%{$q}%")
                        ->orWhere('reference', 'like', "%{$q}%")
                        ->orWhereHas('sender', fn($s) => $s->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
                        ->orWhereHas('shipment', fn($sh) => $sh->where('tracking_no', 'like', "%{$q}%"));
                });
            });

        $items = (clone $base)
            ->orderByDesc('id')
            ->paginate(10)
            ->appends([
                'q' => $q,
                'sender_id' => $senderId,
            ]);

        $summary = [
            'bill' => 0,
            'discount' => 0,
            'paid' => 0,
            'due' => 0,
            'shipments' => 0,
        ];

        if ($senderId) {
            $shipments = CourierShipment::where('sender_user_id', $senderId)->where('status', '!=', 'cancelled');

            $summary['bill'] = round((float) (clone $shipments)->sum('total_charge'), 2);
            $summary['paid'] = round((float) (clone $shipments)->sum('paid_amount'), 2);
            $summary['due'] = round((float) (clone $shipments)->sum('due_amount'), 2);
            $summary['shipments'] = (clone $shipments)->count();
            $summary['discount'] = round((float) CourierPaymentAllocation::where('sender_id', $senderId)->whereHas('payment')->sum('discount'), 2);
        }

        return response()->json([
            'ok' => true,
            'rows_html' => view('store-panel::courier.payments.partials.rows', compact('items'))->render(),
            'pagination_html' => view('store-panel::courier.payments.partials.pagination', compact('items'))->render(),
            'total' => $items->total(),
            'summary' => $summary,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatePayment($request);

        return DB::transaction(function () use ($data) {
            $this->validateMode($data);
            $account = (float) $data['amount'] > 0 ? $this->resolveAccount($data['payment_method']) : null;

            $payment = CourierPayment::create([
                'payment_no' => $this->generatePaymentNo(),
                'sender_id' => $data['sender_id'],
                'courier_shipment_id' => $data['apply_mode'] === 'shipment' ? $data['courier_shipment_id'] : null,
                'apply_mode' => $data['apply_mode'],
                'payment_date' => $data['payment_date'],
                'amount' => round((float) $data['amount'], 2),
                'discount' => round((float) ($data['discount'] ?? 0), 2),
                'payment_method' => $data['payment_method'],
                'account_id' => $account?->id,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            [$allocatedAmount, $allocatedDiscount, $shipmentIds] = $this->allocatePayment($payment, $data);

            if ($allocatedAmount <= 0 && $allocatedDiscount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['No due shipment found for this payment.'],
                ]);
            }

            $payment->update([
                'amount' => $allocatedAmount,
                'discount' => $allocatedDiscount,
            ]);

            foreach ($shipmentIds as $shipmentId) {
                $this->recalculateShipmentPayment((int) $shipmentId);
            }
            $this->syncAccountTransaction($payment);

            return response()->json([
                'ok' => true,
                'message' => 'Courier payment saved successfully.',
                'print_url' => route('store-panel.courier.payments.print', $payment),
            ]);
        });
    }

    public function update(Request $request, CourierPayment $payment)
    {
        $data = $this->validatePayment($request);

        return DB::transaction(function () use ($data, $payment) {
            $this->validateMode($data);
            $account = (float) $data['amount'] > 0 ? $this->resolveAccount($data['payment_method']) : null;
            AccountTransaction::where('reference_table', 'courier_payments')
                ->where('reference_id', $payment->id)
                ->delete();

            $oldShipmentIds = $payment->allocations()->pluck('courier_shipment_id')->all();

            CourierPaymentAllocation::where('courier_payment_id', $payment->id)->delete();

            foreach ($oldShipmentIds as $shipmentId) {
                $this->recalculateShipmentPayment((int) $shipmentId);
            }

            $payment->update([
                'sender_id' => $data['sender_id'],
                'courier_shipment_id' => $data['apply_mode'] === 'shipment' ? $data['courier_shipment_id'] : null,
                'apply_mode' => $data['apply_mode'],
                'payment_date' => $data['payment_date'],
                'amount' => round((float) $data['amount'], 2),
                'discount' => round((float) ($data['discount'] ?? 0), 2),
                'payment_method' => $data['payment_method'],
                'account_id' => $account?->id,
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            [$allocatedAmount, $allocatedDiscount, $newShipmentIds] = $this->allocatePayment($payment, $data);

            if ($allocatedAmount <= 0 && $allocatedDiscount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['No due shipment found for this payment.'],
                ]);
            }

            $payment->update([
                'amount' => $allocatedAmount,
                'discount' => $allocatedDiscount,
            ]);

            foreach (array_unique(array_merge($oldShipmentIds, $newShipmentIds)) as $shipmentId) {
                $this->recalculateShipmentPayment((int) $shipmentId);
            }
            $this->syncAccountTransaction($payment);

            return response()->json([
                'ok' => true,
                'message' => 'Courier payment updated successfully.',
                'print_url' => route('store-panel.courier.payments.print', $payment),
            ]);
        });
    }

    public function destroy(CourierPayment $payment)
    {
        return DB::transaction(function () use ($payment) {
            $shipmentIds = $payment->allocations()->pluck('courier_shipment_id')->all();

            CourierPaymentAllocation::where('courier_payment_id', $payment->id)->delete();
            AccountTransaction::where('reference_table', 'courier_payments')
                ->where('reference_id', $payment->id)
                ->delete();
            $payment->delete();

            foreach ($shipmentIds as $shipmentId) {
                $this->recalculateShipmentPayment((int) $shipmentId);
            }

            return response()->json([
                'ok' => true,
                'message' => 'Courier payment deleted successfully.',
            ]);
        });
    }

    public function print(CourierPayment $payment)
    {
        $payment->load(['sender', 'shipment', 'allocations.shipment']);

        $bill = (float) CourierShipment::where('sender_user_id', $payment->sender_id)
            ->where('status', '!=', 'cancelled')
            ->sum('total_charge');

        $paid = (float) CourierShipment::where('sender_user_id', $payment->sender_id)
            ->where('status', '!=', 'cancelled')
            ->sum('paid_amount');

        $due = (float) CourierShipment::where('sender_user_id', $payment->sender_id)
            ->where('status', '!=', 'cancelled')
            ->sum('due_amount');

        $discount = (float) CourierPaymentAllocation::where('sender_id', $payment->sender_id)->whereHas('payment')->sum('discount');

        return view('store-panel::courier.payments.print', compact('payment', 'bill', 'paid', 'due', 'discount'));
    }

    private function validatePayment(Request $request): array
    {
        $data = $request->validate([
            'sender_id' => ['required', User::existsRuleForCurrentStore()],
            'apply_mode' => ['required', Rule::in(['shipment', 'fifo'])],
            'courier_shipment_id' => ['nullable', Rule::exists('courier_shipments', 'id')->where(fn ($q) => $q->where('store_id', storeConfigHelper::storeId()))],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['required', Rule::in(['cash', 'bank', 'bkash', 'nagad', 'card', 'other'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $amount = round((float) $data['amount'], 2);
        $discount = round((float) ($data['discount'] ?? 0), 2);

        if ($amount <= 0 && $discount <= 0) {
            throw ValidationException::withMessages([
                'amount' => ['Amount or discount must be greater than zero.'],
            ]);
        }

        return $data;
    }

    private function validateMode(array $data): void
    {
        if ($data['apply_mode'] === 'shipment') {
            if (empty($data['courier_shipment_id'])) {
                throw ValidationException::withMessages([
                    'courier_shipment_id' => ['Please select a shipment.'],
                ]);
            }

            $exists = CourierShipment::query()
                ->where('id', $data['courier_shipment_id'])
                ->where('sender_user_id', $data['sender_id'])
                ->where('status', '!=', 'cancelled')
                ->exists();

            if (!$exists) {
                throw ValidationException::withMessages([
                    'courier_shipment_id' => ['Invalid shipment for this sender.'],
                ]);
            }
        }
    }

    private function allocatePayment(CourierPayment $payment, array $data): array
    {
        $remainingAmount = round((float) $data['amount'], 2);
        $remainingDiscount = round((float) ($data['discount'] ?? 0), 2);

        $allocatedAmount = 0;
        $allocatedDiscount = 0;
        $shipmentIds = [];

        $shipments = CourierShipment::query()
            ->where('sender_user_id', $data['sender_id'])
            ->where('status', '!=', 'cancelled')
            ->where('due_amount', '>', 0)
            ->when(
                $data['apply_mode'] === 'shipment',
                fn($q) => $q->where('id', $data['courier_shipment_id'])
            )
            ->orderBy('booking_date')
            ->orderBy('id')
            ->get();

        foreach ($shipments as $shipment) {
            if ($remainingAmount <= 0 && $remainingDiscount <= 0) {
                break;
            }

            $due = round((float) $shipment->due_amount, 2);

            if ($due <= 0) {
                continue;
            }

            $discountPart = min($remainingDiscount, $due);
            $dueAfterDiscount = max(0, round($due - $discountPart, 2));
            $amountPart = min($remainingAmount, $dueAfterDiscount);

            if ($amountPart <= 0 && $discountPart <= 0) {
                continue;
            }

            CourierPaymentAllocation::create([
                'courier_payment_id' => $payment->id,
                'sender_id' => $data['sender_id'],
                'courier_shipment_id' => $shipment->id,
                'amount' => round($amountPart, 2),
                'discount' => round($discountPart, 2),
                'alloc_date' => $data['payment_date'],
                'note' => $data['apply_mode'] === 'shipment'
                    ? 'Manual shipment allocation'
                    : 'FIFO allocation to oldest due shipment',
            ]);

            $allocatedAmount += $amountPart;
            $allocatedDiscount += $discountPart;
            $remainingAmount -= $amountPart;
            $remainingDiscount -= $discountPart;
            $shipmentIds[] = $shipment->id;
        }

        return [
            round($allocatedAmount, 2),
            round($allocatedDiscount, 2),
            array_unique($shipmentIds),
        ];
    }

    private function recalculateShipmentPayment(int $shipmentId): void
    {
        $shipment = CourierShipment::find($shipmentId);

        if (!$shipment) {
            return;
        }

        $paid = (float) CourierPaymentAllocation::where('courier_shipment_id', $shipmentId)->sum('amount');
        $discount = (float) CourierPaymentAllocation::where('courier_shipment_id', $shipmentId)->sum('discount');

        $pointDiscount = (float) ($shipment->point_discount_amount ?? 0);
        $due = max(0, round((float) $shipment->total_charge - $pointDiscount - $paid - $discount, 2));

        $shipment->update([
            'paid_amount' => round($paid, 2),
            'due_amount' => $due,
            'payment_status' => $due <= 0 ? 'paid' : ($paid > 0 || $discount > 0 || $pointDiscount > 0 ? 'partial' : 'unpaid'),
        ]);
    }

    private function resolveAccount(string $method): Account
    {
        $normalized = strtolower(trim($method));
        $type = match ($normalized) {
            'cash' => 'cash',
            'bank' => 'bank',
            'card' => 'card',
            'bkash', 'nagad' => 'mobile',
            default => 'other',
        };

        $methodIds = PaymentMethod::query()
            ->where('is_active', 1)
            ->where(function ($q) use ($normalized, $type) {
                $q->whereRaw('LOWER(code) = ?', [$normalized])
                    ->orWhere('type', $type);
            })
            ->pluck('id');

        $query = Account::query()
            ->where('is_active', 1)
            ->whereIn('payment_method_id', $methodIds)
            ->orderByDesc('is_primary');

        if (in_array($normalized, ['bkash', 'nagad'], true)) {
            $query->orderByRaw('CASE WHEN LOWER(COALESCE(provider, name)) LIKE ? THEN 0 ELSE 1 END', ['%' . $normalized . '%']);
        }

        $account = $query->orderBy('id')->lockForUpdate()->first();
        if (! $account) {
            throw ValidationException::withMessages([
                'payment_method' => ["No active account is configured for {$method}."],
            ]);
        }

        return $account;
    }

    private function syncAccountTransaction(CourierPayment $payment): void
    {
        AccountTransaction::where('reference_table', 'courier_payments')
            ->where('reference_id', $payment->id)
            ->delete();

        if ((float) $payment->amount <= 0) {
            return;
        }

        if (! $payment->account_id) {
            throw ValidationException::withMessages([
                'payment_method' => ['Courier cash collection requires an account.'],
            ]);
        }

        AccountTransaction::create([
            'account_id' => $payment->account_id,
            'dc' => 'credit',
            'amount' => round((float) $payment->amount, 2),
            'type' => 'courier_payment',
            'reference_no' => $payment->payment_no,
            'reference_id' => $payment->id,
            'reference_table' => 'courier_payments',
            'tx_date' => $payment->payment_date->toDateString(),
            'remark' => 'Courier payment ' . $payment->payment_no,
            'created_by' => storeConfigHelper::actorId(),
        ]);
    }

    private function generatePaymentNo(): string
    {
        return StoreDocumentNumberService::next(
            channel: 'CRPAY', targetTable: 'courier_payments', targetColumn: 'payment_no', storeId: storeConfigHelper::storeId()
        );
    }
}
