<?php

namespace App\Models\StorePanel;

class VendorEmployee extends StoreScopedModel
{
    protected $table = 'vendor_employees';

    protected $fillable = [
        'vendor_id',
        'store_id',
        'employee_code',
        'f_name',
        'l_name',
        'designation_id',
        'monthly_salary',
        'phone',
        'email',
        'address',
        'joining_date',
        'staff_status',
        'status',
        'photo_path',
        'image',
        'password',
        'firebase_token',
        'auth_token',
        'is_logged_in',
    ];

    protected $casts = [
        'joining_date' => 'date',
        'monthly_salary' => 'decimal:2',
        'status' => 'integer',
        'is_logged_in' => 'integer',
    ];

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(($this->f_name ?? '') . ' ' . ($this->l_name ?? ''));
    }

    public function getFirstNameAttribute(): ?string
    {
        return $this->f_name;
    }

    public function getLastNameAttribute(): ?string
    {
        return $this->l_name;
    }

    public function getDisplayPhotoAttribute(): ?string
    {
        return $this->photo_path ?: $this->image;
    }

    public function getStaffStatusTextAttribute(): string
    {
        return $this->staff_status ?: ((int) ($this->attributes['status'] ?? 1) === 1 ? 'active' : 'inactive');
    }

    public function setStaffStatusAttribute($value): void
    {
        $value = $value ?: 'active';

        $this->attributes['staff_status'] = $value;
        $this->attributes['status'] = $value === 'active' ? 1 : 0;
    }

    public function setPhotoPathAttribute($value): void
    {
        $this->attributes['photo_path'] = $value;
        $this->attributes['image'] = $value;
    }

    public function setImageAttribute($value): void
    {
        $this->attributes['image'] = $value;
        $this->attributes['photo_path'] = $value;
    }
}
