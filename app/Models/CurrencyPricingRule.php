<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CurrencyPricingRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'currency_code',
        'rule_type',
        'rule_value',
        'apply_to',
        'target_id',
        'min_amount',
        'max_amount',
        'rounding_method',
        'rounding_precision',
        'is_active',
        'priority',
        'description'
    ];

    protected $casts = [
        'rule_value' => 'decimal:4',
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'rounding_precision' => 'decimal:2',
        'is_active' => 'boolean',
        'priority' => 'integer'
    ];

    /**
     * Get the currency that owns this rule
     */
    public function currency()
    {
        return $this->belongsTo(Currency::class, 'currency_code', 'currency_code');
    }

    /**
     * Scope to get only active rules
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get rules for a specific currency
     */
    public function scopeForCurrency($query, $currencyCode)
    {
        return $query->where('currency_code', $currencyCode);
    }

    /**
     * Get applicable rules for a product in a currency
     */
    public static function getApplicableRules($currencyCode, $productId = null, $categoryId = null, $brandId = null, $amount = null)
    {
        $query = static::active()
                      ->forCurrency($currencyCode)
                      ->orderBy('priority', 'desc');

        // Add amount filters if provided
        if ($amount !== null) {
            $query->where(function($q) use ($amount) {
                $q->whereNull('min_amount')
                  ->orWhere('min_amount', '<=', $amount);
            })->where(function($q) use ($amount) {
                $q->whereNull('max_amount')
                  ->orWhere('max_amount', '>=', $amount);
            });
        }

        $rules = $query->get();

        // Filter rules based on applicability
        return $rules->filter(function($rule) use ($productId, $categoryId, $brandId) {
            switch ($rule->apply_to) {
                case 'all_products':
                    return true;
                case 'product':
                    return $productId && $rule->target_id == $productId;
                case 'category':
                    return $categoryId && $rule->target_id == $categoryId;
                case 'brand':
                    return $brandId && $rule->target_id == $brandId;
                default:
                    return false;
            }
        });
    }

    /**
     * Apply pricing rule to an amount
     */
    public function applyRule($amount)
    {
        switch ($this->rule_type) {
            case 'markup':
                $result = $amount * (1 + ($this->rule_value / 100));
                break;
            case 'discount':
                $result = $amount * (1 - ($this->rule_value / 100));
                break;
            case 'fixed_adjustment':
                $result = $amount + $this->rule_value;
                break;
            case 'rounding':
                $result = $this->applyRounding($amount);
                break;
            default:
                $result = $amount;
        }

        return max(0, $result); // Ensure non-negative result
    }

    /**
     * Apply rounding rule
     */
    private function applyRounding($amount)
    {
        $precision = $this->rounding_precision;
        
        switch ($this->rounding_method) {
            case 'up':
                return ceil($amount / $precision) * $precision;
            case 'down':
                return floor($amount / $precision) * $precision;
            case 'nearest':
            default:
                return round($amount / $precision) * $precision;
        }
    }

    /**
     * Apply multiple rules to an amount
     */
    public static function applyRulesToAmount($amount, $currencyCode, $productId = null, $categoryId = null, $brandId = null)
    {
        $rules = static::getApplicableRules($currencyCode, $productId, $categoryId, $brandId, $amount);
        
        $result = $amount;
        $appliedRules = [];

        foreach ($rules as $rule) {
            $previousAmount = $result;
            $result = $rule->applyRule($result);
            
            $appliedRules[] = [
                'rule_id' => $rule->id,
                'rule_type' => $rule->rule_type,
                'rule_value' => $rule->rule_value,
                'before' => $previousAmount,
                'after' => $result,
                'adjustment' => $result - $previousAmount
            ];
        }

        return [
            'original_amount' => $amount,
            'final_amount' => $result,
            'total_adjustment' => $result - $amount,
            'applied_rules' => $appliedRules
        ];
    }

    /**
     * Validate rule configuration
     */
    public function validateRule()
    {
        $errors = [];

        // Validate rule value based on type
        if (in_array($this->rule_type, ['markup', 'discount']) && ($this->rule_value < 0 || $this->rule_value > 100)) {
            $errors[] = 'Markup and discount percentages must be between 0 and 100';
        }

        // Validate amount ranges
        if ($this->min_amount && $this->max_amount && $this->min_amount > $this->max_amount) {
            $errors[] = 'Minimum amount cannot be greater than maximum amount';
        }

        // Validate rounding precision
        if ($this->rule_type === 'rounding' && $this->rounding_precision <= 0) {
            $errors[] = 'Rounding precision must be greater than 0';
        }

        return $errors;
    }
}