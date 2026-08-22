<?php

namespace App\Models\StorePanel;

class ProductUnit extends StoreScopedModel
{
    protected $table = 'units';
    protected bool $includeGlobalStoreRecords = true;
    protected $fillable = ['unit', 'store_id'];

    // Compatibility attributes used by the StorePanel sale UI. The legacy units
    // table has a single label and no conversion multiplier, so multiplier = 1.
    protected $appends = ['name', 'short_name', 'base_name', 'base_value', 'status'];

    public function getNameAttribute(): string { return (string) $this->unit; }
    public function getShortNameAttribute(): string { return (string) $this->unit; }
    public function getBaseNameAttribute(): string { return (string) $this->unit; }
    public function getBaseValueAttribute(): float { return 1.0; }
    public function getStatusAttribute(): string { return 'active'; }
}
