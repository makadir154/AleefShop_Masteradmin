<?php

namespace App\Enums\Store;

enum AffiliateCommissionTypeEnum: string
{

    case FLAT = 'flat';
    case DISCOUNT = 'discount';

    public static function getAffiliateCommissionType(): array
    {
        return array_column(AffiliateCommissionTypeEnum::cases(), 'value');
    }
}
