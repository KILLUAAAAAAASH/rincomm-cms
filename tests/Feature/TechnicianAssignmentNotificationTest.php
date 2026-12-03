<?php

namespace Tests\Feature;

use App\Models\JobOrder;
use App\Models\MessageDelivery;
use App\Models\Technician;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TechnicianAssignmentNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function technician(): Technician
    {
        $user = User::factory()->create(['role' => 'technician', 'account_status' => 'active', 'phone' => '0917'.str_pad((string) (User::count() + 100), 7, '0', STR_PAD_LEFT)]);

        return Technician::create(['user_id' => $user->id, 'technician_code' => 'FIX-'.$user->id, 'status' => 'available']);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        $this->seed(DemoDataSeeder::class);
    }

    public function test_assignment_endpoint_creates_owned_inbox_and_email_without_scheduler(): void
    {
        $tech = $this->technician();
        $admin = User::factory()->create(['role' => 'admin', 'account_status' => 'active']);
        $job = JobOrder::firstOrFail();
        $job->forceFill(['status' => 'pending', 'technician_id' => null])->saveQuietly();
        MessageDelivery::query()->delete();
        $this->actingAs($admin)->patch(route('admin.job-orders.assignment.update', $job), [
            'technician_id' => $tech->id, 'scheduled_date' => today()->addDays(2)->toDateString(), 'scheduled_time' => '13:30',
        ])->assertSessionHasNoErrors()->assertRedirect();
        foreach (['in_app' => 'available', 'email' => 'queued'] as $channel => $status) {
            $this->assertDatabaseHas('message_deliveries', ['user_id' => $tech->user_id, 'channel' => $channel, 'status' => $status, 'title' => 'Job assigned']);
        }
        $this->assertDatabaseMissing('message_deliveries', ['user_id' => $tech->user_id, 'channel' => 'sms']);
        $this->actingAs($tech->user)->getJson(route('notifications.summary'))->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('messages.0.title', 'Job assigned');
        $this->get(route('notifications.index'))->assertOk()->assertSee($job->job_order_number);
        Http::assertNothingSent();
    }

    public function test_assignment_ignores_cached_null_technician(): void
    {
        $tech = $this->technician();
        $job = JobOrder::firstOrFail();
        $job->forceFill(['technician_id' => null])->saveQuietly();
        $job->unsetRelation('technician');
        $this->assertNull($job->technician);
        MessageDelivery::query()->delete();
        $job->update(['technician_id' => $tech->id, 'status' => 'assigned']);
        $this->assertDatabaseHas('message_deliveries', ['user_id' => $tech->user_id, 'channel' => 'in_app', 'title' => 'Job assigned']);
    }

    public function test_reassignment_notifies_new_lead_and_removal_to_old_lead(): void
    {
        $old = $this->technician();
        $new = $this->technician();
        $job = JobOrder::firstOrFail();
        $job->forceFill(['technician_id' => $old->id, 'status' => 'assigned'])->saveQuietly();
        $job->load('technician.user');
        MessageDelivery::query()->delete();
        $job->update(['technician_id' => $new->id]);
        $this->assertDatabaseHas('message_deliveries', ['user_id' => $new->user_id, 'channel' => 'in_app', 'title' => 'Job assigned']);
        $this->assertDatabaseHas('message_deliveries', ['user_id' => $old->user_id, 'channel' => 'in_app', 'title' => 'Job reassigned']);
        $this->assertDatabaseMissing('message_deliveries', ['user_id' => $old->user_id, 'title' => 'Job assigned']);
        $before = MessageDelivery::count();
        $job->save();
        $this->assertSame($before, MessageDelivery::count());
    }

    public function test_repair_restores_existing_assignments_once_without_external_messages(): void
    {
        $tech = $this->technician();
        $job = JobOrder::firstOrFail();
        $job->forceFill(['technician_id' => $tech->id, 'status' => 'assigned'])->saveQuietly();
        MessageDelivery::query()->delete();
        $this->artisan('notifications:sync-job-assignments')->assertSuccessful();
        $this->artisan('notifications:sync-job-assignments')->assertSuccessful();
        $this->assertSame(1, MessageDelivery::where('user_id', $tech->user_id)->count());
        $this->assertDatabaseHas('message_deliveries', ['user_id' => $tech->user_id, 'channel' => 'in_app', 'title' => 'Assigned job reminder']);
        Http::assertNothingSent();
        Mail::assertNothingSent();
    }
}
