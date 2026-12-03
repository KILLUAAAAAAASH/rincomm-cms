<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobOrder;
use App\Models\Technician;
use App\Services\ActivityLogger;
use App\Services\OperationalNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JobOrderTeamController extends Controller
{
    public function update(Request $r, JobOrder $jobOrder)
    {
        $data = $r->validate(['technician_ids' => 'nullable|array|max:20', 'technician_ids.*' => 'integer|distinct|exists:technicians,id']);
        DB::transaction(function () use ($data, $jobOrder, $r) {
            $job = JobOrder::lockForUpdate()->findOrFail($jobOrder->id);
            abort_unless(in_array($job->status, ['pending', 'assigned'], true), 422, 'Only unstarted jobs can change teams.');
            $ids = collect($data['technician_ids'] ?? [])->filter(fn ($id) => (int) $id !== $job->technician_id)->map(fn ($id) => (int) $id)->sort()->values();
            $technicians = Technician::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            foreach ($technicians as $tech) {
                abort_unless($tech->status === 'available' && $tech->user?->account_status === 'active' && $tech->user?->role === 'technician', 422, 'Every team member must be an active available technician.');
                if ($job->scheduled_date) {
                    abort_if(JobOrder::assignedTo($tech->id)->where('id', '!=', $job->id)->whereIn('status', ['assigned', 'in_progress'])->whereDate('scheduled_date', $job->scheduled_date)->where('scheduled_time', $job->scheduled_time)->exists(), 422, 'A team member already has a job at this date and time.');
                }
            }
            $before = $job->team()->pluck('technicians.id');
            if ($before->sort()->values()->all() === $ids->all()) {
                return;
            } $job->team()->sync($ids);
            $event = 'job-team:'.$job->id.':'.Str::uuid();
            foreach ($before->diff($ids) as $id) {
                app(OperationalNotificationService::class)->user(Technician::find($id)?->user, $event.':removed', 'Job team updated', "You are no longer assigned to Rincomm job {$job->job_order_number}.");
            }
            foreach ($technicians as $tech) {
                app(OperationalNotificationService::class)->user($tech->user, $event, 'Job team assignment', "You are assigned to Rincomm job {$job->job_order_number}. Sign in to view the schedule and details.");
            }
            app(ActivityLogger::class)->record('job.team_updated', actor: $r->user(), metadata: ['job_order_id' => $job->id, 'technician_ids' => $ids->all()]);
        });

        return back()->with('success', 'Job team updated.');
    }
}
