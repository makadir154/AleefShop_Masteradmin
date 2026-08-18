<?php

namespace App\Http\Controllers\Admin\Subscription;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use App\Models\StorePanel\SubscriptionChangeRequest;
use App\Models\SubscriptionPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StorePanelSubscriptionRequestController extends Controller
{
    public function index()
    {
        $requests = SubscriptionChangeRequest::query()
            ->with(['store', 'currentPackage', 'requestedPackage'])
            ->latest('id')
            ->paginate(40);

        return view('admin-views.subscription.store-panel-requests', compact('requests'));
    }

    public function approve(Request $request, SubscriptionChangeRequest $changeRequest)
    {
        abort_unless($changeRequest->status === 'pending', 422, 'This request has already been reviewed.');
        $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);
        $package = SubscriptionPackage::withoutGlobalScopes()->findOrFail($changeRequest->requested_package_id);

        DB::transaction(function () use ($changeRequest, $package, $request) {
            // Lock the request so two admins cannot approve it simultaneously.
            $locked = SubscriptionChangeRequest::query()->whereKey($changeRequest->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'pending', 422, 'This request has already been reviewed.');

            $ok = Helpers::subscription_plan_chosen(
                store_id: $locked->store_id,
                package_id: $package->id,
                payment_method: 'manual_payment_by_admin',
                discount: 0,
                pending_bill: 0,
                reference: 'store_panel_request_' . $locked->id,
                type: 'new_plan'
            );

            abort_if($ok === false, 422, 'Subscription engine rejected this plan change.');

            $locked->update([
                'status' => 'approved',
                'reviewed_by' => auth('admin')->id(),
                'admin_note' => $request->input('admin_note'),
                'reviewed_at' => now(),
            ]);
        });

        return back()->with('success', 'Subscription request approved and plan applied.');
    }

    public function reject(Request $request, SubscriptionChangeRequest $changeRequest)
    {
        abort_unless($changeRequest->status === 'pending', 422, 'This request has already been reviewed.');
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);

        $changeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => auth('admin')->id(),
            'admin_note' => $data['admin_note'] ?? null,
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Subscription request rejected.');
    }
}
