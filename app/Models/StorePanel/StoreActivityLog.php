<?php
namespace App\Models\StorePanel;
use Illuminate\Database\Eloquent\Model;
class StoreActivityLog extends Model { protected $guarded=['id']; protected $casts=['meta'=>'array','occurred_at'=>'datetime']; }
