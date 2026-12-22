<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;

class RunBillingCommand extends Command
{
    protected $signature = 'billing:run';

    protected $description = 'Generate monthly invoices, send reminders, and suspend overdue PPPoE accounts';

    public function handle(BillingService $billing): int
    {
        $result = $billing->run();
        $this->info("Billing completed: {$result['created']} invoices created, {$result['reminders']} reminders sent, {$result['suspended']} accounts suspended.");

        return self::SUCCESS;
    }
}
