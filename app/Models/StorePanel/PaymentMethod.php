<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $guarded = ['id'];

    public function accounts()
    {
        return $this->hasMany(Account::class);
    }
}
