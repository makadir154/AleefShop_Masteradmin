<?php
// app/Models/MedicinForm.php

namespace App\Models\StorePanel;

class MedicinForm extends StoreScopedModel
{
    protected bool $includeGlobalStoreRecords = true;
    protected $fillable = [
        'name',
        'short_name',
        'status',
    ];

    public function medicines()
    {
        return $this->hasMany(Product::class, 'medicin_form_id');
    }
}