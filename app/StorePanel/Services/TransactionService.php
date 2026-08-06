<?php

namespace App\StorePanel\Services\Accounting;

use App\Models\StorePanel\AccountTransaction;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    /**
     * Record single transaction.
     */
    public function record(array $data): AccountTransaction
    {
        // required keys:
        // account_id, dc, amount, type, tx_date
        return DB::transaction(function () use ($data) {
            return AccountTransaction::create([
                'account_id'       => $data['account_id'],
                'dc'               => $data['dc'], // debit|credit
                'amount'           => $data['amount'],
                'type'             => $data['type'] ?? 'other',
                'reference_no'     => $data['reference_no'] ?? null,
                'reference_id'     => $data['reference_id'] ?? null,
                'reference_table'  => $data['reference_table'] ?? null,
                'tx_date'          => $data['tx_date'],
                'remark'           => $data['remark'] ?? null,
                'group_uuid'       => $data['group_uuid'] ?? null,
                'created_by'       => $data['created_by'] ?? \App\StorePanel\Helpers\storeConfigHelper::actorId(),
            ]);
        });
    }

    /**
     * Transfer between two accounts (creates 2 rows).
     */
    public function transfer(array $data): array
    {
        // required: from_account_id, to_account_id, amount, tx_date
        return DB::transaction(function () use ($data) {
            $uuid = (string) Str::uuid();

            $out = $this->record([
                'account_id'      => $data['from_account_id'],
                'dc'              => 'debit',
                'amount'          => $data['amount'],
                'type'            => 'transfer',
                'tx_date'         => $data['tx_date'],
                'reference_no'    => $data['reference_no'] ?? null,
                'remark'          => $data['remark'] ?? null,
                'group_uuid'      => $uuid,
            ]);

            $in = $this->record([
                'account_id'      => $data['to_account_id'],
                'dc'              => 'credit',
                'amount'          => $data['amount'],
                'type'            => 'transfer',
                'tx_date'         => $data['tx_date'],
                'reference_no'    => $data['reference_no'] ?? null,
                'remark'          => $data['remark'] ?? null,
                'group_uuid'      => $uuid,
            ]);

            return [$out, $in];
        });
    }
}
