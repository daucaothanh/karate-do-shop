<?php

namespace App\Console\Commands;

use App\Services\WorkLogAttendanceService;
use Illuminate\Console\Command;

class AutoCheckoutExpiredShifts extends Command
{
    protected $signature = 'work-shifts:auto-checkout';

    protected $description = 'Automatically check out active staff shifts after four hours';

    public function handle(WorkLogAttendanceService $attendanceService): int
    {
        $closedCount = $attendanceService->closeExpiredShifts();

        $this->info("Automatically checked out {$closedCount} expired shift(s).");

        return self::SUCCESS;
    }
}
