<?php
namespace App\Enums\Customer\Account;



enum LevelTypeEnum : string{

    case SHOPPING = 'shopping';
    case ACCOUNT_UPGRADE = 'account_upgrade';
    
    public static function getLevelName(): array
    {
        return array_column(LevelTypeEnum::cases(), 'value');
    }

}