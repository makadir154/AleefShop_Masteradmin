<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AffiliateLinkList;
use App\Http\Resources\AffiliateTrackingResourceCollection;
use App\Mail\Affiliate\NewAffiliateRequest;
use App\Models\Admin;
use App\Models\AffiliateLink;
use App\Models\AffiliateTracking;
use App\Models\Item;
use App\Services\AffiliateService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AffiliateLinkController extends Controller
{
    public function __construct(public AffiliateService $affiliateService) {}
    public function generateLink(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.affiliate');
        $request->validate([
            'item_id' => 'required'
        ]);

        $item = Item::query()
            ->where('id', $request->item_id)
            ->orWhere('slug', $request->item_id)
            ->active()
            ->first();

        if (!$item) {
            return response()->json(['error' => true, 'message' => 'Item not found'], 404);
        }

        $result = $this->affiliateService->generateAffiliateLink($item, $request->user());

        if (isset($result['success'])) {
            return response()->json($result);
        }

        if (isset($result['error']) && $result['code'] < 500)
            return response()->json($result, $result['code']);

        return response()->json(['message' => 'something went wrong on server'], 500);
    }

    public function getList(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.affiliate');

        $user = $request->user();

        $list = AffiliateLink::query()
            ->with([
                'item' => function ($query) {
                    $query->select('id', 'name', 'slug', 'image', 'store_id')
                        ->with('store');
                }
            ])
            ->where('user_id', $user->id)
            ->paginate($request->per_page ?? 10);

        return AffiliateLinkList::collection($list);
    }

    public function getLinkDetails($affiliateLinkId, Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.affiliate');
        $user = $request->user();

        $affiliateLink = AffiliateLink::query()
            ->where('id', $affiliateLinkId)
            ->where('user_id', $user->id)
            ->first();

        if (!$affiliateLink || $user->id !== $affiliateLink->user_id)
            return response()->json(['error' => true, 'message' => 'Not found any affiliate link'], 404);

        $trackings = AffiliateTracking::query()
            ->with('orderDetails:id,price,affiliate_tracking_id,affiliate_commission,quantity')
            ->where('affiliate_link_id', $affiliateLink->id)
            ->where('converted', 1)
            ->orderBy('converted_at')
            ->paginate(12);

        return AffiliateTrackingResourceCollection::collection($trackings);
    }

    public function trackLink()
    {
        return response()->json();
    }

    public function updateLink($code, Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.affiliate');

        $link  = AffiliateLink::query()
            ->where('user_id', $request->user()->id)
            ->where('code', $code)
            ->first();

        if (!$link)
            return response()->json(['error' => true, 'message' => 'Invalid link'], 422);

        $link->status = !$link->status;
        $link->save();
        return response()->json(['success' => true]);
    }

    public function submitAffiliateRequest(Request $request)
    {
        app(\\App\\Services\\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.affiliate');
        $user = $request->user();
        if ($user->affiliate_request_approved_at || $user->affiliate_requested_at) {
            return response()->json(['error' => true, 'message' => 'Already Affiliate Requested or Approved'], 422);
        }

        $user->affiliate_requested_at = now();

        if (!$user->save()) {
            return response()->json(['error' => true, 'message' => 'Affiliate Request Failed'], 422);
        }

        try {
            Mail::to(Admin::find(1)->email)->send(new NewAffiliateRequest($user->full_name));
        } catch (Exception $ex) {

            logs()->info('failed to send affiliate mail to admin', [$ex]);
        }



        return response()->json(['success' => true]);
    }
}