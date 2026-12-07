<?php

namespace App\Console\Commands;

use App\Services\Notification\GoalReminderService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('goals:send-reminders')]
#[Description('Send the daily goal reminder to users whose reminder time has come (in their own timezone)')]
class SendGoalReminders extends Command
{
    public function handle(GoalReminderService $reminders): int
    {
        $count = $reminders->sendDue(now());

        $this->info("Sent {$count} goal reminder(s).");

        return self::SUCCESS;
    }
}
