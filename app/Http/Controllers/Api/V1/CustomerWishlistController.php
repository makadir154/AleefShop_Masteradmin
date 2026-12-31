<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Versioned customer wishlist API (additive, /api/v1/customer/wishlist).
 *
 * The legacy /api/v1/wish-list endpoints stay untouched for the Flutter apps.
 * This controller delegates writes to WishlistController so the coin reward on
 * first wish stays identical, and wraps the responses in one idempotent shape:
 *   POST   /customer/wishlist/items/{item}   -> { wishlisted: true, already?, item_id }
 *   DELETE /customer/wishlist/items/{item}   -> { wishlisted: false, already?, item_id }
 *   POST   /customer/wishlist/stores/{store} -> { wishlisted: true, already?, store_id }
 *   DELETE /customer/wishlist/stores/{store} -> { wishlisted: false, already?, store_id }
 *   GET    /customer/wishlist                -> { available, items, stores, item_ids, store_ids, total_size }
 */
class CustomerWishlistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.wishlist');

        $zoneId = $request->header('zoneId');
        if (! $zoneId) {
            $zoneId = $request->user()->zone_id ? json_encode([(int) $request->user()->zone_id]) : null;
        }
        if (! $zoneId) {
            return response()->json(['errors' => [['code' => 'zoneId', 'message' => 'Zone id is required!']]], 403);
        }

        $request->headers->set('zoneId', (string) $zoneId);
        $rows = Wishlist::where('user_id', $request->user()->id)->get();

        $legacy = app(WishlistController::class)->wish_list($request);
        $formatted = json_decode($legacy->getContent(), true);
        $items = is_array($formatted['item'] ?? null) ? $formatted['item'] : [];
        $stores = is_array($formatted['store'] ?? null) ? $formatted['store'] : [];

        return response()->json([
            'available' => true,
            'items' => $items,
            'stores' => $stores,
            // Ids cover every saved row, including ones outside the current zone,
            // so hearts stay filled and the user can still remove them.
            'item_ids' => $rows->pluck('item_id')->filter()->map(static fn ($id) => (int) $id)->unique()->values()->all(),
            'store_ids' => $rows->pluck('store_id')->filter()->map(static fn ($id) => (int) $id)->unique()->values()->all(),
            'total_size' => count($items) + count($stores),
        ]);
    }

    public function addItem(Request $request, $item): JsonResponse
    {
        return $this->write($request, 'item_id', (int) $item, 'add');
    }

    public function removeItem(Request $request, $item): JsonResponse
    {
        return $this->write($request, 'item_id', (int) $item, 'remove');
    }

    public function addStore(Request $request, $store): JsonResponse
    {
        return $this->write($request, 'store_id', (int) $store, 'add');
    }

    public function removeStore(Request $request, $store): JsonResponse
    {
        return $this->write($request, 'store_id', (int) $store, 'remove');
    }

    private function write(Request $request, string $key, int $id, string $action): JsonResponse
    {
        if ($id <= 0) {
            return response()->json(['errors' => [['code' => 'id', 'message' => 'Invalid id']]], 403);
        }

        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.wishlist');

        // Only the route id is accepted; the legacy validator rejects requests
        // that carry both item_id and store_id, so the other key is cleared.
        $other = $key === 'item_id' ? 'store_id' : 'item_id';
        $request->merge([$key => $id, $other => null]);

        $legacy = app(WishlistController::class);
        $response = $action === 'add'
            ? $legacy->add_to_wishlist($request)
            : $legacy->remove_from_wishlist($request);
        $status = $response->getStatusCode();
        $payload = json_decode($response->getContent(), true) ?: [];

        $wishlisted = $action === 'add';

        // Adding an already saved entry and removing a missing entry both end in
        // the requested state, so the versioned API answers 200 for them.
        if (($action === 'add' && $status === 409) || ($action === 'remove' && $status === 404)) {
            return response()->json([$key => $id, 'wishlisted' => $wishlisted, 'already' => true, 'message' => $payload['message'] ?? null], 200);
        }
        if ($status === 200) {
            return response()->json([$key => $id, 'wishlisted' => $wishlisted, 'already' => false, 'message' => $payload['message'] ?? null], 200);
        }

        return $response;
    }
}
