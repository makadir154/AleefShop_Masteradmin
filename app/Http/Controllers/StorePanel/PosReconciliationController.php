<?php

namespace App\Http\Controllers\StorePanel;

use App\Models\StorePanel\Account;
use App\StorePanel\Helpers\storeConfigHelper;
use App\StorePanel\Services\Accounting\AccountingJournalService;
use App\StorePanel\Services\Accounting\ChartOfAccountsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosReconciliationController extends Controller
{
    public function index()
    {
        $this->authorizeFinanceRole();

        $items = DB::table('pos_session_reconciliations')
            ->where('store_id', $this->storeId())
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->orderByDesc('submitted_at')
            ->paginate(30);

        return view('store-panel::pos_reconciliations.index', compact('items'));
    }

    public function show(int $reconciliationId)
    {
        $this->authorizeFinanceRole();

        $reconciliation = $this->reconciliation($reconciliationId);
        $this->assertIndependentReviewer($reconciliation);

        $session = DB::table('pos_register_sessions')
            ->where('store_id', $this->storeId())
            ->where('id', $reconciliation->pos_register_session_id)
            ->first();

        abort_unless($session, 404);

        $register = DB::table('pos_registers')
            ->where('store_id', $this->storeId())
            ->where('id', $reconciliation->pos_register_id)
            ->first();

        $sales = DB::table('sales')
            ->where('store_id', $this->storeId())
            ->where('pos_register_session_id', $session->id)
            ->orderBy('id')
            ->get(['id', 'invoice_no', 'sale_date', 'total', 'payment_type', 'status']);

        $declaredTenders = json_decode((string) $reconciliation->declared_tenders, true) ?: [];
        $expectedTenders = json_decode((string) $reconciliation->expected_tenders, true) ?: [];

        return view('store-panel::pos_reconciliations.show', compact(
            'reconciliation', 'session', 'register', 'sales', 'declaredTenders', 'expectedTenders'
        ));
    }

    public function review(Request $request, int $reconciliationId)
    {
        $this->authorizeFinanceRole();

        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'approved_cash' => ['required_if:decision,approve', 'nullable', 'numeric', 'min:0'],
            'review_note' => ['required', 'string', 'max:2000'],
        ]);

        return DB::transaction(function () use ($data, $reconciliationId) {
            $reconciliation = DB::table('pos_session_reconciliations')
                ->where('store_id', $this->storeId())
                ->where('id', $reconciliationId)
                ->lockForUpdate()
                ->first();

            abort_unless($reconciliation, 404);
            $this->assertIndependentReviewer($reconciliation);
            abort_unless($reconciliation->status === 'pending', 409, 'Only pending POS reconciliations can be reviewed.');

            $session = DB::table('pos_register_sessions')
                ->where('store_id', $this->storeId())
                ->where('id', $reconciliation->pos_register_session_id)
                ->lockForUpdate()
                ->first();

            abort_unless($session && $session->locked_at, 409, 'The cashier session is not locked for finance review.');

            $actorId = (int) storeConfigHelper::actorId();
            $actorType = (string) storeConfigHelper::authType();
            $now = now();
            $approvedCash = $data['decision'] === 'approve'
                ? round((float) $data['approved_cash'], 2)
                : null;
            $approvedVariance = $approvedCash !== null
                ? round($approvedCash - (float) $reconciliation->expected_cash, 2)
                : null;
            $declaredCash = round((float) $reconciliation->declared_cash, 2);
            $adjustmentReason = null;

            if ($approvedCash !== null && abs($approvedCash - $declaredCash) > 0.009) {
                $adjustmentReason = trim((string) $data['review_note']);
                if ($adjustmentReason === '') {
                    throw ValidationException::withMessages([
                        'review_note' => 'A reason is required when Finance adjusts the cashier-declared cash.',
                    ]);
                }
            }

            $status = $data['decision'] === 'approve' ? 'approved' : 'rejected';

            DB::table('pos_session_reconciliations')
                ->where('id', $reconciliation->id)
                ->update([
                    'status' => $status,
                    'approved_cash' => $approvedCash,
                    'approved_variance' => $approvedVariance,
                    'adjustment_reason' => $adjustmentReason,
                    'reviewed_by' => $actorId,
                    'reviewed_by_type' => $actorType,
                    'reviewed_at' => $now,
                    'review_note' => trim((string) $data['review_note']),
                    'updated_at' => $now,
                ]);

            DB::table('pos_register_sessions')
                ->where('id', $session->id)
                ->update([
                    'finance_review_status' => $status,
                    'finance_reviewed_by' => $actorId,
                    'finance_reviewed_by_type' => $actorType,
                    'finance_reviewed_at' => $now,
                    'finance_approved_cash' => $approvedCash,
                    'finance_variance' => $approvedVariance ?? round((float) $reconciliation->cash_variance, 2),
                    'finance_note' => trim((string) $data['review_note']),
                    // Rejection does not erase the original declared-vs-expected variance.
                    'cash_difference' => $approvedVariance ?? round((float) $reconciliation->cash_variance, 2),
                    'updated_at' => $now,
                ]);

            $this->audit(
                $status === 'approved' ? 'pos.reconciliation.approved' : 'pos.reconciliation.rejected',
                (int) $session->id,
                $reconciliation,
                ['status' => $status, 'approved_cash' => $approvedCash, 'approved_variance' => $approvedVariance],
                trim((string) $data['review_note']),
                $session
            );

            return redirect()
                ->route('store-panel.pos-reconciliations.show', $reconciliationId)
                ->with('success', $status === 'approved'
                    ? 'Finance approval recorded. Post the approved variance to the accounting ledger.'
                    : 'Reconciliation rejected and held. No accounting adjustment was posted.');
        });
    }

    public function post(
        int $reconciliationId,
        ChartOfAccountsService $chart,
        AccountingJournalService $journals
    ) {
        $this->authorizeFinanceRole();

        return DB::transaction(function () use ($reconciliationId, $chart, $journals) {
            $reconciliation = DB::table('pos_session_reconciliations')
                ->where('store_id', $this->storeId())
                ->where('id', $reconciliationId)
                ->lockForUpdate()
                ->first();

            abort_unless($reconciliation, 404);
            $this->assertIndependentReviewer($reconciliation);
            abort_unless($reconciliation->status === 'approved', 409, 'Only an approved reconciliation can be posted.');
            abort_if($reconciliation->posted_at, 409, 'This reconciliation has already been posted.');

            $session = DB::table('pos_register_sessions')
                ->where('store_id', $this->storeId())
                ->where('id', $reconciliation->pos_register_session_id)
                ->lockForUpdate()
                ->first();

            abort_unless($session && $session->finance_review_status === 'approved', 409, 'Finance approval is missing.');

            $storeId = $this->storeId();
            $variance = round((float) $reconciliation->approved_variance, 2);
            $journal = null;

            if (abs($variance) > 0.009) {
                $chart->ensureDefaults($storeId);

                $cash = $this->postingAccount($storeId, 'CASH-PETTY');
                $counterAccount = $variance > 0
                    ? $this->postingAccount($storeId, 'INCOME-OTHER')
                    : $this->postingAccount($storeId, 'EXPENSE-GENERAL');
                $amount = abs($variance);

                $lines = $variance > 0
                    ? [
                        ['account_id' => (int) $cash->id, 'debit' => $amount, 'credit' => 0, 'narration' => 'POS cash overage approved by Finance'],
                        ['account_id' => (int) $counterAccount->id, 'debit' => 0, 'credit' => $amount, 'narration' => 'POS cash overage approved by Finance'],
                    ]
                    : [
                        ['account_id' => (int) $counterAccount->id, 'debit' => $amount, 'credit' => 0, 'narration' => 'POS cash shortage approved by Finance'],
                        ['account_id' => (int) $cash->id, 'debit' => 0, 'credit' => $amount, 'narration' => 'POS cash shortage approved by Finance'],
                    ];

                $journal = $journals->post([
                    'store_id' => $storeId,
                    'journal_date' => now()->toDateString(),
                    'journal_type' => 'system',
                    'source_type' => 'pos_session_reconciliation',
                    'source_id' => (int) $reconciliation->id,
                    'source_event' => 'variance_adjustment',
                    'source_no' => 'POS-SESSION-' . $session->id,
                    'description' => 'Finance-approved POS session cash variance #' . $session->id,
                    'created_by' => (int) storeConfigHelper::actorId(),
                    'created_by_type' => (string) storeConfigHelper::authType(),
                    'metadata' => [
                        'session_id' => (int) $session->id,
                        'reconciliation_id' => (int) $reconciliation->id,
                        'approved_cash' => (float) $reconciliation->approved_cash,
                        'expected_cash' => (float) $reconciliation->expected_cash,
                        'variance' => $variance,
                        'currency_code' => $reconciliation->currency_code,
                    ],
                ], $lines);

                if (! $journal) {
                    throw new \RuntimeException('The accounting journal could not be created for the approved variance.');
                }
            }

            $actorId = (int) storeConfigHelper::actorId();
            $actorType = (string) storeConfigHelper::authType();
            $now = now();

            DB::table('pos_session_reconciliations')
                ->where('id', $reconciliation->id)
                ->update([
                    'status' => 'posted',
                    'posted_by' => $actorId,
                    'posted_at' => $now,
                    'updated_at' => $now,
                ]);

            DB::table('pos_register_sessions')
                ->where('id', $session->id)
                ->update([
                    'finance_review_status' => 'posted',
                    'finance_posted_at' => $now,
                    'updated_at' => $now,
                ]);

            $this->audit(
                'pos.reconciliation.posted',
                (int) $session->id,
                $reconciliation,
                ['status' => 'posted', 'variance' => $variance, 'journal_id' => $journal?->id],
                'Approved cash variance posted through the Store Panel double-entry journal.',
                $session
            );

            return redirect()
                ->route('store-panel.pos-reconciliations.show', $reconciliationId)
                ->with('success', $journal
                    ? 'Approved variance posted to the accounting journal.'
                    : 'No variance existed. Reconciliation was marked posted without a journal adjustment.');
        });
    }

    private function authorizeFinanceRole(): void
    {
        if (storeConfigHelper::authType() !== 'vendor_employee') {
            return;
        }

        $modules = json_decode((string) (storeConfigHelper::employee()?->role?->modules ?? '[]'), true);
        $modules = is_array($modules) ? $modules : [];
        $allowed = ['pos_reconciliation.review', 'accounts.manage', 'accounting.manage'];

        abort_unless((bool) array_intersect($allowed, $modules), 403, 'A Finance / POS Reconciliation permission is required.');
    }

    private function assertIndependentReviewer(object $reconciliation): void
    {
        $actorId = (int) storeConfigHelper::actorId();
        $actorType = (string) storeConfigHelper::authType();

        abort_if(
            (int) ($reconciliation->submitted_by ?? 0) === $actorId
            && (string) ($reconciliation->submitted_by_type ?? '') === $actorType,
            403,
            'The cashier who submitted this shift cannot review or post their own reconciliation.'
        );
    }

    private function reconciliation(int $id): object
    {
        $record = DB::table('pos_session_reconciliations')
            ->where('store_id', $this->storeId())
            ->where('id', $id)
            ->first();

        abort_unless($record, 404);

        return $record;
    }

    private function postingAccount(int $storeId, string $code): Account
    {
        $account = Account::withoutStore()
            ->where('store_id', $storeId)
            ->where('code', $code)
            ->where('allow_posting', 1)
            ->where('status', 'active')
            ->first();

        abort_unless($account, 422, "Required accounting account {$code} is not available for this store.");

        return $account;
    }

    private function storeId(): int
    {
        $storeId = (int) storeConfigHelper::storeId();
        abort_if($storeId <= 0, 403, 'No store selected.');

        return $storeId;
    }

    private function audit(
        string $event,
        int $sessionId,
        object $before,
        array $after,
        ?string $reason,
        object $session
    ): void {
        DB::table('aleefshop_audit_events')->insert([
            'event_key' => $event,
            'subject_type' => 'pos_register_session',
            'subject_id' => $sessionId,
            'actor_id' => storeConfigHelper::actorId(),
            'actor_type' => storeConfigHelper::authType(),
            'store_id' => $this->storeId(),
            'branch_id' => $session->branch_id ?? null,
            'cash_counter_id' => $session->cash_counter_id ?? null,
            'ip_address' => request()->ip(),
            'request_id' => request()->header('X-Request-ID') ?: (string) Str::uuid(),
            'before_data' => json_encode((array) $before, JSON_THROW_ON_ERROR),
            'after_data' => json_encode($after, JSON_THROW_ON_ERROR),
            'reason' => $reason,
            'occurred_at' => now(),
        ]);
    }
}
