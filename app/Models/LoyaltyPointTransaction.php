<?php
namespace App\Models;

use App\Traits\ReportFilter;
use Illuminate\Database\Eloquent\Model;

class LoyaltyPointTransaction extends Model
{
    use ReportFilter;
    public $timestamps = false;

    protected $casts = [
        'user_id' => 'integer',
        'credit' => 'float',
        'debit' => 'float',
        'balance'=>'float',
        'reference' => 'string',
        'payload' => 'array'
    ];

    /**
     * Get the user that owns the LoyaltyPointTransaction
     *
     * @return \App\Models\User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
}