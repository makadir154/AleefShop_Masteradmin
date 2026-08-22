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
            // store_id=0 is an intentional shared/global reference row. Only a
            // truly missing value should be replaced with the current store.
            if ($model->getAttribute('store_id') === null) {
                $model->store_id = storeConfigHelper::storeId();
            }
        });

        static::updating(function ($model) {
            if ($model->getAttribute('store_id') === null) {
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

    public static function existsRuleForCurrentOrGlobalStore(string $column = 'id')
    {
        $storeId = (int) storeConfigHelper::storeId();

        return Rule::exists((new static())->getTable(), $column)
            ->where(fn ($query) => $query->where(function ($where) use ($storeId) {
                $where->where('store_id', $storeId)->orWhere('store_id', 0);
            }));
    }
}