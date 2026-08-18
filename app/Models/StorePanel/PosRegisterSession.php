<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;

class PosRegisterSession extends StoreScopedModel
{
    protected $guarded = ['id'];
    protected $casts = ['opened_at'=>'datetime','closed_at'=>'datetime','submitted_at'=>'datetime'];
    public function register(){ return $this->belongsTo(PosRegister::class,'pos_register_id'); }
}
