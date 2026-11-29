<?php

namespace App\Console\Commands;

use App\Services\Platform\ExamAttemptService;
use Illuminate\Console\Command;

class CloseExpiredExamAttempts extends Command
{
    /**
     * @var string
     */
    protected $signature = 'exams:close-expired';

    /**
     * @var string
     */
    protected $description = 'Grade and close platform exam attempts whose time has run out';

    public function handle(ExamAttemptService $service): int
    {
        $closed = $service->closeExpiredAttempts();

        $this->info("Closed {$closed} expired attempt(s).");

        return self::SUCCESS;
    }
}
