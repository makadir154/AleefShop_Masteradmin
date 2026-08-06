<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserCurrencyPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'guest_id',
        'currency_code'
    ];

    /**
     * Get the user that owns the preference
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the currency
     */
    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'currency_code');
    }

    /**
     * Get or create user currency preference
     */
    public static function getOrCreatePreference($userId = null, $guestId = null, $currencyCode = null)
    {
        $query = static::query();

        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($guestId) {
            $query->where('guest_id', $guestId);
        } else {
            return null;
        }

        $preference = $query->first();

        if (!$preference && $currencyCode) {
            $preference = static::create([
                'user_id' => $userId,
                'guest_id' => $guestId,
                'currency_code' => $currencyCode
            ]);
        }

        return $preference;
    }

    /**
     * Update user currency preference
     */
    public static function updatePreference($userId = null, $guestId = null, $currencyCode = null)
    {
        $query = static::query();

        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($guestId) {
            $query->where('guest_id', $guestId);
        } else {
            return false;
        }

        return $query->updateOrCreate(
            $userId ? ['user_id' => $userId] : ['guest_id' => $guestId],
            ['currency_code' => $currencyCode]
        );
    }
}