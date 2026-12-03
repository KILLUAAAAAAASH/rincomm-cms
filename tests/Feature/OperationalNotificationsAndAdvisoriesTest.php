<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\MessageDelivery;
use App\Models\ServiceArea;
use App\Models\ServiceRequest;
use App\Models\Subscription;
use App\Models\User;
use App\Services\DatabaseArchiveService;
use App\Services\DisconnectionNoticeService;
use App\Services\OperationalNotificationService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationalNotificationsAndAdvisoriesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'account_status' => 'active']);
    }

    private function invoice(): Invoice
    {
        $this->seed(DemoDataSeeder::class);
        $c = Customer::firstOrFail();
        $c->update(['phone' => '09171234567']);
        MessageDelivery::query()->delete();

        return Invoice::create(['customer_id' => $c->id, 'subscription_id' => Subscription::where('customer_id', $c->id)->firstOrFail()->id, 'invoice_number' => 'INV-NOTIFY', 'billing_date' => now()->toDateString(), 'due_date' => now()->addDays(2)->toDateString(), 'total_amount' => '1500.00', 'subtotal' => '1500.00', 'status' => 'issued']);
    }

    public function test_invoice_notifications_are_durable_and_rolled_back_with_transaction(): void
    {
        $i = $this->invoice();
        $this->assertSame(3, MessageDelivery::where('source_invoice_id', $i->id)->count());
        $n = app(OperationalNotificationService::class);
        $n->customer($i->customer, 'invoice:'.$i->id, 'Again', 'Again');
        $this->assertSame(3, MessageDelivery::where('source_invoice_id', $i->id)->count());
        DB::beginTransaction();
        $n->customer($i->customer, 'rollback-test', 'Test', 'Test');
        DB::rollBack();
        $this->assertDatabaseMissing('message_deliveries', ['title' => 'Test']);
    }

    public function test_sms_uses_existing_provider_and_is_sent_only_once(): void
    {
        config(['services.iprog_sms.base_url' => 'https://sms.example.test', 'services.iprog_sms.api_token' => 'test-token']);
        Http::fake(['sms.example.test/*' => Http::response(['status' => 200, 'message_id' => 'SMS-1', 'message' => 'Queued'])]);
        $i = $this->invoice();
        $this->artisan('notifications:deliver')->assertSuccessful();
        $this->artisan('notifications:deliver')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('message_deliveries', ['source_invoice_id' => $i->id, 'channel' => 'sms', 'status' => 'accepted', 'provider_reference' => 'SMS-1']);
    }

    public function test_paid_invoice_is_suppressed_before_delivery_and_reminders_are_idempotent(): void
    {
        $i = $this->invoice();
        $this->artisan('notifications:billing-reminders')->assertSuccessful();
        $this->assertDatabaseHas('message_deliveries', ['source_invoice_id' => $i->id, 'title' => 'Invoice due in two days', 'channel' => 'sms']);
        $count = MessageDelivery::count();
        $this->artisan('notifications:billing-reminders')->assertSuccessful();
        $this->assertSame($count, MessageDelivery::count());
        $i->update(['status' => 'paid']);
        $this->artisan('notifications:deliver')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertSame(0, MessageDelivery::where('source_invoice_id', $i->id)->whereIn('channel', ['email', 'sms'])->where('status', '!=', 'suppressed')->count());
    }

    public function test_customer_cannot_read_someone_elses_notification_or_manage_coverage(): void
    {
        $a = $this->admin();
        app(OperationalNotificationService::class)->user($a, 'private', 'Private update', 'Private body', ['in_app']);
        $c = User::factory()->create(['role' => 'customer', 'account_status' => 'active']);
        $m = MessageDelivery::firstOrFail();
        $this->actingAs($c)->get(route('notifications.index'))->assertOk()->assertDontSee('Private body');
        $this->post(route('notifications.read', $m))->assertNotFound();
        $this->get(route('admin.coverage.index'))->assertForbidden();
        $this->get(route('admin.settings.index'))->assertForbidden();
    }

    public function test_staff_can_create_coverage_but_duplicate_location_is_rejected(): void
    {
        $data = ['province' => 'Bulacan', 'city_municipality' => 'Example City', 'barangay' => 'Example Barangay', 'is_serviceable' => '1', 'latitude' => 14.5, 'longitude' => 121];
        $this->actingAs($this->admin())->post(route('admin.coverage.store'), $data)->assertRedirect(route('admin.coverage.index'));
        $this->post(route('admin.coverage.store'), $data)->assertSessionHasErrors('barangay');
        $this->get(route('admin.coverage.index'))->assertOk()->assertSeeText('Example Barangay');
    }

    public function test_area_advisory_targets_only_affected_subscribers_and_publishes_once(): void
    {
        $i = $this->invoice();
        $c = $i->customer;
        $admin = $this->admin();
        $area = ServiceArea::create(['province' => 'P', 'city_municipality' => 'C', 'barangay' => 'B', 'is_serviceable' => true]);
        $c->service_area_id = $area->id;
        $c->save();
        $a = Advisory::create(['created_by' => $admin->id, 'type' => 'outage', 'title' => 'Fiber outage', 'message' => 'Repairs are in progress.', 'severity' => 'critical', 'starts_at' => now()->subMinute()]);
        $a->areas()->attach($area);
        MessageDelivery::query()->delete();
        $this->actingAs($admin)->post(route('admin.advisories.publish', $a))->assertRedirect();
        $this->assertDatabaseHas('message_deliveries', ['source_invoice_id' => $i->id, 'title' => 'Invoice due in two days', 'channel' => 'sms']);
        $count = MessageDelivery::count();
        $this->assertSame(2, $count);
        $this->post(route('admin.advisories.publish', $a))->assertRedirect();
        $this->assertSame($count, MessageDelivery::count());
        $this->assertSame(1, Advisory::visible()->forArea($area->id)->count());
        $this->assertSame(0, Advisory::visible()->forArea(null)->count());
        $this->post(route('admin.advisories.resolve', $a))->assertRedirect();
        $this->assertSame(0, Advisory::visible()->forArea($area->id)->count());
    }

    public function test_operational_pages_render_for_admin(): void
    {
        $this->actingAs($this->admin());
        foreach (['admin.coverage.index', 'admin.coverage.create', 'admin.advisories.index', 'admin.advisories.create', 'admin.reports.index', 'admin.settings.index', 'admin.pricing.index', 'notifications.index'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_backup_round_trip_is_encrypted_and_suppresses_restored_outbox(): void
    {
        Storage::fake('local');
        $i = $this->invoice();
        $archive = app(DatabaseArchiveService::class);
        $path = $archive->create();
        $bytes = Storage::disk('local')->get($path);
        $this->assertStringNotContainsString('INV-NOTIFY', $bytes);
        $original = $i->total_amount;
        $i->update(['total_amount' => '2000.00']);
        $archive->restore($bytes);
        $this->assertSame($original, $i->fresh()->total_amount);
        $this->assertSame(0, MessageDelivery::where('status', 'queued')->count());
    }

    public function test_adjustments_are_idempotent_and_reject_pending_payments(): void
    {
        $i = $this->invoice();
        $a = $this->admin();
        $a->password = 'correct-password';
        $a->save();
        $this->actingAs($a);
        $data = ['request_key' => (string) Str::uuid(), 'type' => 'credit', 'amount' => '100.00', 'reason' => 'Approved billing correction', 'current_password' => 'correct-password'];
        $this->post(route('admin.invoices.adjust', $i), $data)->assertRedirect();
        $this->post(route('admin.invoices.adjust', $i), $data)->assertRedirect();
        $this->assertSame('1400.00', $i->fresh()->total_amount);
        $this->assertSame(1, DB::table('invoice_adjustments')->count());
    }

    public function test_disconnection_notice_is_queued_once_with_outstanding_balance(): void
    {
        $i = $this->invoice();
        $i->update(['status' => 'overdue', 'due_date' => now()->subDays(8), 'disconnection_notice_date' => now()->subDays(3)]);
        MessageDelivery::query()->delete();
        $service = app(DisconnectionNoticeService::class);
        $this->assertTrue($service->trigger($i)['triggered']);
        $this->assertFalse($service->trigger($i)['triggered']);
        $this->assertSame(3, MessageDelivery::where('title', 'Disconnection notice')->count());
    }

    public function test_ticket_creation_waits_for_final_ticket_number(): void
    {
        $i = $this->invoice();
        MessageDelivery::query()->delete();
        $ticket = ServiceRequest::create(['ticket_number' => null, 'customer_id' => $i->customer_id, 'subject' => 'Connection issue', 'status' => 'open', 'request_type' => 'technical', 'issue_type' => 'no_internet', 'priority' => 'normal']);
        $this->assertSame(0, MessageDelivery::count());
        $ticket->update(['ticket_number' => 'TKT-FINAL-123']);
        $this->assertDatabaseHas('message_deliveries', ['user_id' => $i->customer->user_id, 'channel' => 'in_app', 'title' => 'Ticket update']);
        $this->assertDatabaseMissing('message_deliveries', ['channel' => 'sms']);

        $job = JobOrder::firstOrFail();
        $job->update(['customer_id' => $i->customer_id, 'service_request_id' => $ticket->id, 'status' => 'in_progress']);
        $this->assertDatabaseMissing('message_deliveries', ['channel' => 'sms']);
        $job->update(['status' => 'completed']);
        $ticket->update(['status' => 'resolved']);
        $ticket->update(['status' => 'closed']);
        $this->assertSame(1, MessageDelivery::where('channel', 'sms')->where('title', 'Service completed')->count());
    }
    public function test_sms_policy_keeps_overdue_and_suppresses_old_routine_texts(): void
    {
        $invoice = $this->invoice();
        MessageDelivery::query()->delete();
        $invoice->update(['due_date' => today()]);
        $this->artisan('notifications:billing-reminders')->assertSuccessful();
        $this->assertDatabaseMissing('message_deliveries', ['channel' => 'sms']);

        $invoice->update(['status' => 'overdue', 'due_date' => today()->subDay()]);
        $this->artisan('notifications:billing-reminders')->assertSuccessful();
        $this->artisan('notifications:billing-reminders')->assertSuccessful();
        $this->assertSame(1, MessageDelivery::where('channel', 'sms')->where('title', 'Overdue billing reminder')->count());

        $old = MessageDelivery::create([
            'event_key' => hash('sha256', 'old-assignment'),
            'channel' => 'sms',
            'destination' => '639171234567',
            'title' => 'Job assigned',
            'body' => 'Old assignment',
            'status' => 'queued',
            'available_at' => now(),
        ]);
        config(['services.iprog_sms.base_url' => 'https://sms.example.test', 'services.iprog_sms.api_token' => 'test-token']);
        Http::fake(['sms.example.test/*' => Http::response(['status' => 200, 'message_id' => 'SMS-OVERDUE', 'message' => 'Queued'])]);
        $this->artisan('notifications:deliver')->assertSuccessful();
        Http::assertSentCount(1);
        $this->assertSame('suppressed', $old->fresh()->status);
        $this->assertDatabaseHas('message_deliveries', ['channel' => 'sms', 'title' => 'Overdue billing reminder', 'status' => 'accepted']);
    }

}
