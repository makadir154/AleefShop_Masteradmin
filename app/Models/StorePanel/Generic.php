<?php

// app/Models/Generic.php

namespace App\Models\StorePanel;

use Illuminate\Support\Str;

class Generic extends StoreScopedModel
{
    protected bool $includeGlobalStoreRecords = true;
    protected $fillable = [
        'name',
        'slug',
        'description',
        'status',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->slug) {
                $model->slug = Str::slug($model->name);
            }
        });
    }

    public function medicines()
    {
        return $this->hasMany(Product::class, 'generic_id');
    }
}
