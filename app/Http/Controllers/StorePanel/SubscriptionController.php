<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\SubscriptionChangeRequest;
use App\Models\StoreSubscription;
use App\Models\SubscriptionPackage;
use App\Models\SubscriptionTransaction;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\StoreActivityService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    public function index()
    {
        $store = storeConfigHelper::store();
        $current = StoreSubscription::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->where('status', 1)
            ->with('package')
            ->latest('id')
            ->first();

        $packages = SubscriptionPackage::withoutGlobalScopes()
            ->where('status', 1)
            ->orderBy('price')
            ->get();

        $transactions = SubscriptionTransaction::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->latest('id')
            ->limit(20)
            ->get();

        $requests = SubscriptionChangeRequest::query()
            ->where('store_id', $store->id)
            ->with(['currentPackage', 'requestedPackage'])
            ->latest('id')
            ->limit(10)
            ->get();

        $canRequest = (bool) storeConfigHelper::vendor() && !storeConfigHelper::isAdmin();

        return view('store-panel::subscription.index', compact(
            'store', 'current', 'packages', 'transactions', 'requests', 'canRequest'
        ));
    }

    public function requestChange(Request $request)
    {
        $store = storeConfigHelper::store();
        abort_if(storeConfigHelper::isAdmin(), 422, 'Use Admin subscription management to change an admin-selected store plan.');
        abort_unless(storeConfigHelper::vendor(), 403, 'Only the store owner can request a plan change.');

        $data = $request->validate([
            'package_id' => ['required', Rule::exists('subscription_packages', 'id')->where('status', 1)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $current = StoreSubscription::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->where('status', 1)
            ->latest('id')
            ->first();

        abort_if($current && (int) $current->package_id === (int) $data['package_id'], 422, 'This package is already active.');

        SubscriptionChangeRequest::query()
            ->where('store_id', $store->id)
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $old = SubscriptionPackage::withoutGlobalScopes()->find($current?->package_id);
        $new = SubscriptionPackage::withoutGlobalScopes()->findOrFail($data['package_id']);
        $direction = !$old ? 'change' : ($new->price > $old->price ? 'upgrade' : ($new->price < $old->price ? 'downgrade' : 'change'));

        $change = SubscriptionChangeRequest::create([
            'store_id' => $store->id,
            'vendor_id' => $store->vendor_id,
            'current_package_id' => $current?->package_id,
            'requested_package_id' => $new->id,
            'direction' => $direction,
            'status' => 'pending',
            'note' => $data['note'] ?? null,
            'requested_by' => storeConfigHelper::actorId(),
        ]);

        StoreActivityService::log(
            'subscription_change_requested',
            'subscription',
            ucfirst($direction) . ' requested: ' . $new->package_name,
            ['package_id' => $new->id, 'direction' => $direction],
            $change->id
        );

        return back()->with('success', 'Subscription change request sent to admin.');
    }
}
