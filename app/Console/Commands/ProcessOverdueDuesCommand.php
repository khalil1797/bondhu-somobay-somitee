<?php

namespace App\Console\Commands;

use App\Services\DueService;
use Illuminate\Console\Command;

class ProcessOverdueDuesCommand extends Command
{
    protected $signature = 'samity:process-overdue-dues';

    protected $description = 'Mark past-due monthly deposits as overdue and queue automatic WhatsApp reminders';

    public function handle(DueService $dueService): int
    {
        $result = $dueService->processOverdueAndNotify(true);

        $this->info("Overdue marked: {$result['overdue_updated']}, WhatsApp reminders queued: {$result['overdue_notified']}");

        return self::SUCCESS;
    }
}
