<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerSupportCaseController extends Controller
{
    /**
     * Chat & Support: the customer's conversations (with vendor, delivery man or support)
     * as support cases, each with the linked order, latest status and a response timeline.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.support');

        if (! Schema::hasTable('conversations') || ! Schema::hasTable('messages') || ! Schema::hasTable('user_infos')) {
            return response()->json(['available' => false, 'cases' => [], 'summary' => ['total' => 0, 'open' => 0, 'answered' => 0, 'unread' => 0]]);
        }

        $userId = (int) $request->user()->id;
        $infoId = (int) (DB::table('user_infos')->where('user_id', $userId)->value('id') ?? 0);
        if ($infoId === 0) {
            return response()->json(['available' => true, 'cases' => [], 'summary' => ['total' => 0, 'open' => 0, 'answered' => 0, 'unread' => 0]]);
        }

        $status = strtolower((string) $request->input('status', 'all'));
        $conversations = DB::table('conversations')
            ->where(static function ($q) use ($infoId): void {
                $q->where('sender_id', $infoId)->orWhere('receiver_id', $infoId);
            })
            ->orderByDesc('last_message_time')->orderByDesc('id')->limit(100)->get();

        $conversationIds = $conversations->pluck('id')->all();
        $messages = $conversationIds === [] ? collect() : DB::table('messages')
            ->whereIn('conversation_id', $conversationIds)
            ->orderBy('created_at')->orderBy('id')->get(['id', 'conversation_id', 'sender_id', 'message', 'file', 'is_seen', 'order_id', 'created_at'])
            ->groupBy('conversation_id');

        $counterpartIds = $conversations->map(static fn ($c): int => (int) ($c->sender_id === $infoId ? $c->receiver_id : $c->sender_id))->unique()->values()->all();
        $counterparts = $counterpartIds === [] ? collect() : DB::table('user_infos')->whereIn('id', $counterpartIds)->get(['id', 'vendor_id', 'deliveryman_id'])->keyBy('id');
        $vendorIds = $counterparts->pluck('vendor_id')->filter()->unique()->values()->all();
        $vendorStoreNames = (Schema::hasTable('stores') && $vendorIds !== [])
            ? DB::table('stores')->whereIn('vendor_id', $vendorIds)->pluck('name', 'vendor_id')
            : collect();
        $deliverymanIds = $counterparts->pluck('deliveryman_id')->filter()->unique()->values()->all();
        $deliverymanNames = (Schema::hasTable('delivery_men') && $deliverymanIds !== [])
            ? DB::table('delivery_men')->whereIn('id', $deliverymanIds)->get(['id', 'f_name', 'l_name'])->mapWithKeys(static fn ($d): array => [$d->id => trim($d->f_name . ' ' . $d->l_name)])->all()
            : [];

        $summary = ['total' => 0, 'open' => 0, 'answered' => 0, 'unread' => 0];
        $cases = $conversations->map(static function ($c) use ($infoId, $messages, $counterparts, $vendorStoreNames, $deliverymanNames, &$summary): array {
            $thread = $messages->get($c->id, collect());
            $isCustomerSender = (int) $c->sender_id === $infoId;
            $type = $isCustomerSender ? ($c->receiver_type ?? 'admin') : ($c->sender_type ?? 'admin');
            $counterpartId = $isCustomerSender ? (int) $c->receiver_id : (int) $c->sender_id;
            $counterpart = $counterparts->get($counterpartId);
            $name = 'Support Team';
            if ($type === 'vendor' && $counterpart && $counterpart->vendor_id) {
                $name = (string) ($vendorStoreNames[$counterpart->vendor_id] ?? ('Vendor #' . $counterpart->vendor_id));
            } elseif ($type === 'delivery_man' && $counterpart && $counterpart->deliveryman_id) {
                $name = (string) ($deliverymanNames[$counterpart->deliveryman_id] ?? ('Delivery man #' . $counterpart->deliveryman_id));
            }

            $last = $thread->last();
            $lastFromCustomer = $last !== null && (int) $last->sender_id === $infoId;
            $caseStatus = $last === null ? 'open' : ($lastFromCustomer ? 'open' : 'answered');
            $orderId = null;
            foreach ($thread as $m) {
                if (! empty($m->order_id)) {
                    $orderId = (int) $m->order_id;
                }
            }
            $first = $thread->first();
            $unread = $isCustomerSender ? 0 : (int) ($c->unread_message_count ?? 0);

            $summary['total']++;
            $summary[$caseStatus]++;
            $summary['unread'] += $unread;

            return [
                'id' => (int) $c->id,
                'subject' => $first ? mb_strimwidth((string) $first->message, 0, 90, '…') : 'Conversation',
                'counterpart' => ['type' => $type, 'id' => $counterpartId, 'name' => $name],
                'order_id' => $orderId,
                'status' => $caseStatus,
                'unread' => $unread,
                'messages_count' => $thread->count(),
                'opened_at' => $first->created_at ?? null,
                'last_message_at' => $last->created_at ?? $c->last_message_time,
                'last_message' => $last ? mb_strimwidth((string) $last->message, 0, 120, '…') : null,
                'timeline' => $thread->take(-30)->values()->map(static fn ($m): array => [
                    'id' => (int) $m->id,
                    'from' => (int) $m->sender_id === $infoId ? 'customer' : 'support',
                    'message' => $m->message,
                    'file' => $m->file,
                    'order_id' => $m->order_id ? (int) $m->order_id : null,
                    'seen' => (bool) $m->is_seen,
                    'at' => $m->created_at,
                ])->all(),
            ];
        });

        if (in_array($status, ['open', 'answered'], true)) {
            $cases = $cases->where('status', $status);
        }

        return response()->json([
            'available' => true,
            'cases' => $cases->values()->all(),
            'summary' => $summary,
        ], 200);
    }
}
