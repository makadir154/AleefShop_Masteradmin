<?php
namespace App\Models\StorePanel;
class PosRegister extends StoreScopedModel
{
    protected $guarded = ['id'];
    public function sessions(){ return $this->hasMany(PosRegisterSession::class,'pos_register_id'); }
    public function openSession(){ return $this->hasOne(PosRegisterSession::class,'pos_register_id')->where('status','open')->latestOfMany(); }
    public function sales(){ return $this->hasMany(Sale::class,'pos_register_id'); }
}
