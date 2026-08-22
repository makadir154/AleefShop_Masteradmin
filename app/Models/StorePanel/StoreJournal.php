<?php

namespace App\Models\StorePanel;

class StoreJournal extends StoreScopedModel
{
    protected $table = 'store_journals';
    protected $guarded = ['id'];

    protected $casts = [
        'journal_date' => 'date',
        'total_debit' => 'decimal:2',
        'total_credit' => 'decimal:2',
        'metadata' => 'array',
    ];

    public function entries()
    {
        return $this->hasMany(StoreJournalEntry::class, 'journal_id');
    }
}
