<?php

namespace Tests\Feature;

use App\Models\JobOrder;
use App\Models\Technician;
use App\Models\User;
use App\Services\OperationalNotificationService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class JobOrderTeamAndNotificationFailureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
    }

    public function test_team_member_can_access_job_but_removed_member_cannot(): void
    {
        $this->seed(DemoDataSeeder::class);
        $job = JobOrder::firstOrFail();
        $u = User::factory()->create(['role' => 'technician', 'account_status' => 'active']);
        $t = Technician::create(['user_id' => $u->id, 'technician_code' => 'TEAM-2', 'status' => 'available']);
        $a = User::factory()->create(['role' => 'admin', 'account_status' => 'active']);
        $this->actingAs($a)->patch(route('admin.job-orders.team', $job), ['technician_ids' => [$t->id]])->assertRedirect();
        $this->assertTrue($job->isAssignedTo($t->id));
        $this->actingAs($u)->get(route('technician.job-orders.show', $job))->assertOk();
        $this->get(route('technician.job-orders.index'))->assertOk()->assertSeeText($job->job_order_number);
        $this->actingAs($a)->patch(route('admin.job-orders.team', $job), ['technician_ids' => []])->assertRedirect();
        $this->actingAs($u)->get(route('technician.job-orders.show', $job))->assertNotFound();
    }

    public function test_uncertain_sms_failure_requires_review_and_is_not_automatically_retried(): void
    {
        config(['services.iprog_sms.base_url' => 'https://sms.example.test', 'services.iprog_sms.api_token' => 'test-token']);
        Http::fake(['sms.example.test/*' => Http::response(['error' => 'Unavailable'], 503)]);
        $u = User::factory()->create(['phone' => '09171234567']);
        app(OperationalNotificationService::class)->user($u, 'failure', 'Service completed', 'Test update', ['sms']);
        $this->artisan('notifications:deliver')->assertSuccessful();
        $this->artisan('notifications:deliver')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('message_deliveries', ['user_id' => $u->id, 'status' => 'unknown', 'attempts' => 1]);
    }

    public function test_invalid_phone_is_logged_and_never_sent(): void
    {
        $u = User::factory()->create(['phone' => 'invalid']);
        app(OperationalNotificationService::class)->user($u, 'invalid', 'Service completed', 'Test update', ['sms']);
        $this->artisan('notifications:deliver')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertDatabaseHas('message_deliveries', ['user_id' => $u->id, 'status' => 'invalid_recipient']);
    }
}
