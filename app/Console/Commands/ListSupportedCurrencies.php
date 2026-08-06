<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CurrencyService;

class ListSupportedCurrencies extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'currency:list-supported';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'List all currencies supported by ExchangeRate-API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Fetching supported currencies from ExchangeRate-API...');
        
        $supportedCurrencies = CurrencyService::getSupportedCurrenciesFromApi();
        
        if (empty($supportedCurrencies)) {
            $this->error('Failed to fetch supported currencies from API');
            return Command::FAILURE;
        }
        
        $this->info('✅ Found ' . count($supportedCurrencies) . ' supported currencies:');
        $this->newLine();
        
        // Create table headers
        $headers = ['Currency Code', 'Currency Name'];
        $rows = [];
        
        foreach ($supportedCurrencies as $currency) {
            $rows[] = [
                $currency[0] ?? 'N/A', // Currency code
                $currency[1] ?? 'N/A'  // Currency name
            ];
        }
        
        // Display table with pagination
        $perPage = 20;
        $totalPages = ceil(count($rows) / $perPage);
        
        for ($page = 1; $page <= $totalPages; $page++) {
            $start = ($page - 1) * $perPage;
            $pageRows = array_slice($rows, $start, $perPage);
            
            $this->info("Page {$page} of {$totalPages}:");
            $this->table($headers, $pageRows);
            
            if ($page < $totalPages) {
                if (!$this->confirm('Show next page?', true)) {
                    break;
                }
            }
        }
        
        $this->newLine();
        $this->info('💡 You can add any of these currencies to your system using the admin panel.');
        
        return Command::SUCCESS;
    }
}