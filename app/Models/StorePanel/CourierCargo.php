<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class CourierCargo extends Model
{
    protected $guarded = [];

    protected $casts = [
        'cargo_date' => 'date',
        'loaded_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(CourierCargoItem::class, 'courier_cargo_id');
    }

    public function sourceBranch()
    {
        return $this->belongsTo(CourierBranch::class, 'source_branch_id');
    }

    public function destinationBranch()
    {
        return $this->belongsTo(CourierBranch::class, 'destination_branch_id');
    }

    public function loadedBy()
    {
        return $this->belongsTo(User::class, 'loaded_by');
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
