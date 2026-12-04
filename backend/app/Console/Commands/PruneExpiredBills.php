<?php

namespace App\Console\Commands;

use App\Services\Bill\BillService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bills:prune-expired')]
#[Description('Delete bills (and their pictures) whose expiration date has been reached')]
class PruneExpiredBills extends Command
{
    public function handle(BillService $bills): int
    {
        $count = $bills->pruneExpired();

        $this->info("Deleted {$count} expired bill(s).");

        return self::SUCCESS;
    }
}
