<?php

namespace App\Http\Controllers\Vendor;

use App\CentralLogics\Helpers;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CommercialAgreementController extends Controller
{
    public function index()
    {
        $this->assertSchema();
        $vendorId = (int) auth('vendor')->id();
        abort_unless($vendorId > 0, 403, 'Vendor authentication is required.');

        $storeIds = DB::table('stores')->where('vendor_id', $vendorId)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $agreements = DB::table('aleefshop_commercial_agreements as a')
            ->leftJoin('stores as s', 's.id', '=', 'a.store_id')
            ->where(function ($query) use ($vendorId, $storeIds) {
                $query->where('a.vendor_id', $vendorId);
                if ($storeIds !== []) {
                    $query->orWhereIn('a.store_id', $storeIds);
                }
            })
            ->whereIn('a.status', ['offered', 'accepted', 'active', 'rejected', 'expired', 'cancelled', 'suspended', 'superseded'])
            ->select('a.*', 's.name as store_name')
            ->orderByDesc('a.id')
            ->limit(100)
            ->get();

        $agreementIds = $agreements->pluck('id')->map(fn ($id) => (int) $id)->all();
        $charges = $agreementIds === []
            ? collect()
            : DB::table('aleefshop_commercial_agreement_charges')->whereIn('agreement_id', $agreementIds)->orderBy('id')->get()->groupBy('agreement_id');
        $entitlements = $agreementIds === []
            ? collect()
            : DB::table('aleefshop_commercial_agreement_entitlements')->whereIn('agreement_id', $agreementIds)->orderBy('id')->get()->groupBy('agreement_id');

        return view('vendor-views.subscription.agreements', compact('agreements', 'charges', 'entitlements'));
    }

    public function respond(Request $request, int $agreement)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:accept,reject'],
            'terms_accepted' => ['required_if:decision,accept', 'accepted'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $vendorId = (int) auth('vendor')->id();
        abort_unless($vendorId > 0, 403, 'Vendor authentication is required.');

        DB::transaction(function () use ($agreement, $data, $vendorId) {
            $record = DB::table('aleefshop_commercial_agreements')
                ->where('id', $agreement)->lockForUpdate()->first();
            abort_unless($record, 404, 'Agreement not found.');
            abort_unless($record->status === 'offered', 409, 'Only an active offer can be accepted or rejected.');
            abort_unless(! empty($record->terms_snapshot), 409, 'The offered terms snapshot is missing. Contact Master Admin.');

            $ownsAgreement = false;
            if ($record->party_type === 'vendor') {
                $ownsAgreement = (int) $record->party_id === $vendorId
                    && (int) $record->vendor_id === $vendorId
                    && (bool) $record->applies_to_all_stores;
            } elseif ($record->party_type === 'store' && $record->store_id) {
                $ownsAgreement = DB::table('stores')
                    ->where('id', (int) $record->store_id)
                    ->where('vendor_id', $vendorId)
                    ->exists();
            }

            abort_unless($ownsAgreement, 403, 'This agreement is not assigned to your Vendor account or Stores.');

            $decision = $data['decision'];
            if ($decision === 'reject') {
                DB::table('aleefshop_commercial_agreements')->where('id', $agreement)->update([
                    'status' => 'rejected',
                    'accepted_by_type' => 'vendor',
                    'accepted_by_id' => $vendorId,
                    'updated_at' => now(),
                ]);
                $this->recordEvent(
                    $agreement,
                    'rejected',
                    'offered',
                    'rejected',
                    $vendorId,
                    $data['reason'] ?? 'Vendor rejected the commercial offer.'
                );

                return;
            }

            $startsAt = $record->starts_at ? Carbon::parse($record->starts_at) : now();
            $activateNow = ! $startsAt->isFuture();

            DB::table('aleefshop_commercial_agreements')->where('id', $agreement)->update([
                'status' => $activateNow ? 'active' : 'accepted',
                'accepted_at' => now(),
                'accepted_by_type' => 'vendor',
                'accepted_by_id' => $vendorId,
                'activated_at' => $activateNow ? now() : null,
                'updated_at' => now(),
            ]);

            $this->recordEvent(
                $agreement,
                'accepted',
                'offered',
                'accepted',
                $vendorId,
                'Vendor accepted the immutable offered terms snapshot.'
            );

            if ($activateNow) {
                $this->recordEvent(
                    $agreement,
                    'activated',
                    'accepted',
                    'active',
                    $vendorId,
                    'Agreement became effective immediately upon acceptance.'
                );
            }
        });

        return back()->with(
            'success',
            $data['decision'] === 'accept'
                ? 'Commercial agreement accepted. The accepted terms are recorded in your agreement history.'
                : 'Commercial offer rejected. Master Admin can issue a revised offer.'
        );
    }

    private function assertSchema(): void
    {
        foreach ([
            'aleefshop_commercial_agreements',
            'aleefshop_commercial_agreement_charges',
            'aleefshop_commercial_agreement_entitlements',
            'aleefshop_commercial_agreement_events',
        ] as $table) {
            abort_unless(Schema::hasTable($table), 409, 'Commercial agreement service is not available yet.');
        }
    }

    private function recordEvent(
        int $agreementId,
        string $event,
        ?string $from,
        ?string $to,
        int $vendorId,
        string $reason
    ): void {
        DB::table('aleefshop_commercial_agreement_events')->insert([
            'agreement_id' => $agreementId,
            'event_key' => $event,
            'status_from' => $from,
            'status_to' => $to,
            'actor_type' => 'vendor',
            'actor_id' => $vendorId,
            'reason' => $reason,
            'event_snapshot' => json_encode([
                'agreement_id' => $agreementId,
                'vendor_id' => $vendorId,
                'event' => $event,
            ]),
            'occurred_at' => now(),
        ]);

        if (Schema::hasTable('aleefshop_audit_events')) {
            DB::table('aleefshop_audit_events')->insert([
                'event_key' => 'commercial_agreement.'.$event,
                'subject_type' => 'aleefshop_commercial_agreements',
                'subject_id' => $agreementId,
                'actor_id' => $vendorId,
                'actor_type' => 'vendor',
                'before_data' => json_encode(['status' => $from]),
                'after_data' => json_encode(['status' => $to]),
                'reason' => $reason,
                'occurred_at' => now(),
            ]);
        }
    }
}
