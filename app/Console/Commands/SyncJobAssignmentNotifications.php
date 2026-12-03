<?php

namespace App\Console\Commands;

use App\Models\JobOrder;
use App\Models\MessageDelivery;
use App\Services\OperationalNotificationService;
use Illuminate\Console\Command;

class SyncJobAssignmentNotifications extends Command
{
    protected $signature = 'notifications:sync-job-assignments';

    protected $description = 'Restore missing in-app notices for current assigned jobs without sending email or SMS';

    public function handle(): int
    {
        $created = 0;
        JobOrder::whereIn('status', ['assigned', 'in_progress'])->with(['technician.user'])->chunkById(100, function ($jobs) use (&$created) {
            foreach ($jobs as $job) {
                $users = collect([$job->technician?->user])->filter()->unique('id');
                foreach ($users as $user) {
                    if ($user->role !== 'technician' || $user->account_status !== 'active') {
                        continue;
                    }
                    $exists = MessageDelivery::where('user_id', $user->id)->where('channel', 'in_app')
                        ->whereIn('title', ['Job assigned', 'Job order update', 'Job team assignment', 'Assigned job reminder'])
                        ->where('body', 'like', '%'.$job->job_order_number.'%')->exists();
                    if ($exists) {
                        continue;
                    }
                    app(OperationalNotificationService::class)->user($user, 'job-assignment-inbox-repair:'.$job->id, 'Assigned job reminder',
                        "Rincomm job {$job->job_order_number} is assigned to you. Sign in to view the current schedule and instructions.", ['in_app']);
                    $created++;
                }
            }
        });
        $this->info("Restored {$created} missing in-app assignment notice(s). No SMS or email sent.");

        return self::SUCCESS;
    }
}
