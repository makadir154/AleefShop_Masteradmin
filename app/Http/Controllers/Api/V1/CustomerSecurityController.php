<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerSecurityController extends Controller
{
    private const CONSENT_KEYS = ['order_updates', 'promotions', 'marketing', 'data_sharing', 'personalized_ads'];

    private const DEFAULT_CONSENTS = [
        'order_updates' => true,
        'promotions' => false,
        'marketing' => false,
        'data_sharing' => false,
        'personalized_ads' => false,
    ];

    /**
     * Settings & Security overview: active login devices, OTP/verification state and the
     * customer's privacy consents.
     */
    public function index(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.settings');

        $user = $request->user();
        $userId = (int) $user->id;
        $currentTokenId = method_exists($user, 'currentAccessToken') && $user->currentAccessToken()
            ? (int) $user->currentAccessToken()->getKey()
            : null;

        $devices = [];
        if (Schema::hasTable('personal_access_tokens')) {
            $devices = DB::table('personal_access_tokens')
                ->where('tokenable_id', $userId)->where('tokenable_type', 'like', '%User')
                ->orderByDesc('last_used_at')->orderByDesc('id')->limit(50)->get()
                ->map(static fn ($t): array => [
                    'id' => (int) $t->id,
                    'device_name' => $t->name ?: 'Unknown device',
                    'ability' => $t->abilities ? (json_decode($t->abilities, true) ?: []) : [],
                    'is_current' => $currentTokenId !== null && (int) $t->id === $currentTokenId,
                    'last_used_at' => $t->last_used_at ?? $t->created_at,
                    'created_at' => $t->created_at,
                ])->values()->all();
        }

        $consents = self::DEFAULT_CONSENTS;
        if (Schema::hasTable('customer_consents')) {
            $stored = DB::table('customer_consents')->where('user_id', $userId)->whereIn('consent_key', self::CONSENT_KEYS)
                ->pluck('is_granted', 'consent_key');
            foreach (self::CONSENT_KEYS as $key) {
                if ($stored->has($key)) {
                    $consents[$key] = (bool) $stored[$key];
                }
            }
        }

        $phoneVerified = ! empty($user->phone_verified_at) || (bool) ($user->is_phone_verified ?? false);
        $emailVerified = ! empty($user->email_verified_at) || (bool) ($user->is_email_verified ?? false);

        return response()->json([
            'available' => true,
            'devices' => $devices,
            'otp' => [
                'phone' => $user->phone ?? null,
                'email' => $user->email ?? null,
                'phone_verified' => $phoneVerified,
                'email_verified' => $emailVerified,
                'otp_enabled' => $phoneVerified || $emailVerified,
                'login_otp_required' => false,
            ],
            'consents' => $consents,
            'consent_labels' => [
                'order_updates' => 'Order & delivery updates',
                'promotions' => 'Promotional offers and coupons',
                'marketing' => 'Marketing messages',
                'data_sharing' => 'Share data with delivery and vendor partners',
                'personalized_ads' => 'Personalized recommendations and ads',
            ],
        ], 200);
    }

    /**
     * Update the customer's privacy consents (whitelisted keys only).
     */
    public function updateConsents(Request $request)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.settings');

        abort_unless(Schema::hasTable('customer_consents'), 503, 'Consent storage is not installed.');

        $input = $request->validate([
            'consents' => ['required', 'array', 'min:1'],
            'consents.*' => ['boolean'],
        ])['consents'];

        $updates = array_intersect_key($input, array_flip(self::CONSENT_KEYS));
        abort_if($updates === [], 422, 'No supported consent key was provided.');

        $userId = (int) $request->user()->id;
        foreach ($updates as $key => $granted) {
            DB::table('customer_consents')->updateOrInsert(
                ['user_id' => $userId, 'consent_key' => $key],
                ['is_granted' => (bool) $granted, 'updated_at' => now(), 'created_at' => now()]
            );
        }

        return $this->index($request);
    }

    /**
     * Revoke one of the customer's own login devices (never the current session).
     */
    public function revokeDevice(Request $request, int $id)
    {
        app(\App\Services\CustomerFeatureAccess::class)->assertEnabled($request, 'customer.settings');

        abort_unless(Schema::hasTable('personal_access_tokens'), 503, 'Device storage is not installed.');

        $user = $request->user();
        $currentTokenId = method_exists($user, 'currentAccessToken') && $user->currentAccessToken()
            ? (int) $user->currentAccessToken()->getKey()
            : null;
        abort_if($currentTokenId === $id, 422, 'You cannot revoke the device you are using right now.');

        $token = DB::table('personal_access_tokens')
            ->where('id', $id)->where('tokenable_id', (int) $user->id)->where('tokenable_type', 'like', '%User')->first();
        abort_if($token === null, 404, 'Device not found.');

        DB::table('personal_access_tokens')->where('id', $id)->delete();

        return response()->json(['available' => true, 'revoked' => true, 'id' => $id], 200);
    }
}
