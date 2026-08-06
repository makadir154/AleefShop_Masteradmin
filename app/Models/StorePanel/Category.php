<?php

namespace App\Models\StorePanel;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'name',
        'image',
        'parent_id',
        'position',
        'status',
        'priority',
        'module_id',
        'slug',
        'featured',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'position' => 'integer',
        'status' => 'boolean',
        'priority' => 'integer',
        'module_id' => 'integer',
        'featured' => 'boolean',
    ];

    protected $appends = [
        'status_label',
        'type_label',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function activeChildren(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')
            ->where('status', true)
            ->orderBy('priority')
            ->orderBy('name');
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status ? 'Active' : 'Inactive';
    }

    public function getTypeLabelAttribute(): string
    {
        return (int) $this->parent_id === 0 ? 'Parent' : 'Sub Category';
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image || $this->image === 'def.png') {
            return null;
        }

        return asset($this->image);
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeParentOnly($query)
    {
        return $query->where('parent_id', 0);
    }

    public function scopeSubOnly($query)
    {
        return $query->where('parent_id', '>', 0);
    }

    public function scopeByModule($query, $moduleId)
    {
        return $moduleId ? $query->where('module_id', $moduleId) : $query;
    }
}