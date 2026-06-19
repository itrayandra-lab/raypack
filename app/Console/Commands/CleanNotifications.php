<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\NotificationRead;
use Illuminate\Console\Command;

class CleanNotifications extends Command
{
    protected $signature = 'notifications:clean
                            {--days= : Delete notifications older than N days}
                            {--type= : Filter by notification type}
                            {--force : Skip confirmation}';

    protected $description = 'Delete notifications from the system';

    public function handle()
    {
        $query = Notification::query();

        if ($days = $this->option('days')) {
            $query->where('created_at', '<', now()->subDays((int)$days));
            $this->info("Filter: older than {$days} days");
        }

        if ($type = $this->option('type')) {
            $query->where('type', $type);
            $this->info("Filter: type = {$type}");
        }

        $count = $query->count();

        if ($count === 0) {
            $this->info('No notifications to delete.');
            return 0;
        }

        $this->warn("Found {$count} notification(s) to delete.");

        if (!$this->option('force') && !$this->confirm("Delete {$count} notification(s) permanently?")) {
            $this->info('Cancelled.');
            return 0;
        }

        $query->delete();

        $this->info("Deleted {$count} notification(s) permanently.");
        return 0;
    }
}
