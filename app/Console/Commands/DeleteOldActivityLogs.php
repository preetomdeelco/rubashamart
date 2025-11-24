<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Spatie\Activitylog\Models\Activity;

class DeleteOldActivityLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:delete-old';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete activity logs older than 90 days';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $date = Carbon::now()->subDays(90);
        $deletedLogsCount = Activity::where('created_at', '<', $date)->delete();

        $this->info("Deleted $deletedLogsCount old activity logs.");
        return Command::SUCCESS;
    }
}
