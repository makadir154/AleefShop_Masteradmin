<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LevelPoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 
        'level_1', 
        'level_2', 
        'level_3', 
        'level_4', 
        'level_5', 
        'level_6', 
        'level_7', 
        'level_8', 
        'level_9', 
        'level_10',
        'status'
    ];
}