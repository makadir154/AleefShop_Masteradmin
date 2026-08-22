<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\Store;
use App\Models\SubscriptionPackage;
use App\Models\StorePanel\StoreSubscriptionRequest;
use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(): View
    {
        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId <= 0, 403, 'No store selected.');

        $store = Store::withoutGlobalScopes()
            ->with(['store_sub.package', 'store_sub_update_application.package'])
            ->findOrFail($storeId);

        $packages = SubscriptionPackage::query()->where('status', 1)->orderBy('price')->get();
        $activeSubscription = $store->store_sub;
        $latestSubscription = $store->store_sub_update_application;
        $requests = StoreSubscriptionRequest::query()->with('package:id,package_name,price,validity')
            ->latest('id')->limit(30)->get();
        $pendingRequest = $requests->firstWhere('status', 'pending');

        return view('store-panel::subscription.index', compact(
            'store', 'packages', 'activeSubscription', 'latestSubscription', 'requests', 'pendingRequest'
        ));
    }

    /** Kept for old sidebar/bookmarks; management now stays inside Store Panel. */
    public function manage(): RedirectResponse
    {
        return redirect()->route('store-panel.subscription.index');
    }

    public function requestPlan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['nullable', Rule::exists('subscription_packages', 'id')->where(fn ($q) => $q->where('status', 1))],
            'request_type' => ['required', Rule::in(['subscribe','renew','change','cancel'])],
            'note' => ['nullable','string','max:1000'],
        ]);

        $storeId = (int) storeConfigHelper::storeId();
        if ($data['request_type'] !== 'cancel' && empty($data['package_id'])) {
            return back()->withErrors(['package_id' => 'Select a subscription package.']);
        }

        $alreadyPending = StoreSubscriptionRequest::query()->where('status', 'pending')->exists();
        if ($alreadyPending) {
            return back()->withErrors(['subscription' => 'A subscription request is already pending. Cancel it before creating another request.']);
        }

        StoreSubscriptionRequest::create([
            'package_id' => $data['package_id'] ?? null,
            'request_type' => $data['request_type'],
            'status' => 'pending',
            'requested_by' => storeConfigHelper::actorId(),
            'note' => $data['note'] ?? null,
        ]);

        return back()->with('success', 'Subscription request submitted successfully.');
    }

    public function cancelRequest(StoreSubscriptionRequest $subscriptionRequest): RedirectResponse
    {
        abort_unless($subscriptionRequest->status === 'pending', 422, 'Only pending requests can be cancelled.');
        $subscriptionRequest->update([
            'status' => 'cancelled',
            'processed_at' => now(),
            'processed_by' => storeConfigHelper::actorId(),
            'admin_note' => 'Cancelled by store user.',
        ]);
        return back()->with('success', 'Pending subscription request cancelled.');
    }
}
