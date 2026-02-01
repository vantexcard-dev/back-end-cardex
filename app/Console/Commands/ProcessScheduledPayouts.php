<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\Api\PaymentController;

class ProcessScheduledPayouts extends Command
{
    protected $signature = 'payouts:process';
    protected $description = 'Process scheduled payouts and credit wallets';

    public function handle()
    {
        $this->info('Processing scheduled payouts...');

        // Appelle la méthode de ton controller
        $controller = new PaymentController();
        $response = $controller->processScheduledPayouts();

        $this->info('Done: ' . json_encode($response->getData(true)));
    }
}
