<?php

namespace App\Console\Commands;

use App\Services\SubscriptionManagementService;
use Illuminate\Console\Command;

class ProcessSubscriptionBilling extends Command
{
    protected $signature = 'aleefshop:process-subscription-billing {--limit=200}';

    protected $description = 'Create due trial-conversion and recurring AleefShop subscription invoices and expire overdue grace periods.';

    public function handle(SubscriptionManagementService $subscriptions): int
    {
        $result = $subscriptions->processDueBilling(max(1, min(1000, (int) $this->option('limit'))));
        $this->info('Invoices created: ' . $result['invoices_created'] . '; subscriptions expired: ' . $result['subscriptions_expired'] . '.');
        return self::SUCCESS;
    }
}
