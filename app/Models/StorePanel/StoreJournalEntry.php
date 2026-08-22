<?php

namespace App\Models\StorePanel;

class StoreJournalEntry extends StoreScopedModel
{
    protected $table = 'store_journal_entries';
    protected $guarded = ['id'];

    protected $casts = [
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
    ];

    public function journal()
    {
        return $this->belongsTo(StoreJournal::class, 'journal_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
