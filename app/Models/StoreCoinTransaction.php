<?php

namespace App\Models;

use App\Traits\ReportFilter;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StoreCoinTransaction extends Model
{
    use HasFactory, ReportFilter;

    protected $fillable = ['store_id','vendor_id','user_id','debit','credit','amount','current_coin','action','payload','status'];

    protected $casts = [
        'payload' => 'array',
        'debit' => 'decimal:3',
        'credit' => 'decimal:3',
        'current_coin' => 'decimal:3',
        'status' => 'boolean',
    ];

    public function store()
    {
        return $this->belongsTo(Store::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}