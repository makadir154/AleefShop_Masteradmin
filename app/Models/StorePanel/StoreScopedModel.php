<?php

namespace App\Models\StorePanel;

use App\StorePanel\Helpers\storeConfigHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

abstract class StoreScopedModel extends Model
{
    /** Allow shared reference rows stored with store_id = 0. */
    protected bool $includeGlobalStoreRecords = false;

    protected static function booted(): void
    {
        static::addGlobalScope('current_store', function (Builder $builder) {
            $model = $builder->getModel();
            $table = $model->getTable();

            $storeId = storeConfigHelper::storeId();

            if ($model->includeGlobalStoreRecords) {
                $builder->where(function (Builder $query) use ($table, $storeId) {
                    $query->where($table . '.store_id', $storeId)
                        ->orWhere($table . '.store_id', 0);
                });
            } else {
                $builder->where($table . '.store_id', $storeId);
            }
        });

        static::creating(function ($model) {
            if (empty($model->store_id)) {
                $model->store_id = storeConfigHelper::storeId();
            }
        });

        static::updating(function ($model) {
            if (empty($model->store_id)) {
                $model->store_id = storeConfigHelper::storeId();
            }
        });
    }

    public function scopeWithoutStore($query)
    {
        return $query->withoutGlobalScope('current_store');
    }

    public static function existsRuleForCurrentStore(string $column = 'id')
    {
        return Rule::exists((new static())->getTable(), $column)
            ->where(fn ($query) => $query->where('store_id', storeConfigHelper::storeId()));
    }
}