<?php

namespace Tests\Feature;

use App\Models\Advisory;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MessageDelivery;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use App\Services\FinancialTrendService;
use App\Services\OperationalNotificationService;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CompactInterfaceTest extends TestCase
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

    private function document(string $html): \DOMXPath
    {
        $d = new \DOMDocument;
        @$d->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new \DOMXPath($d);
    }

    public function test_relocation_selects_only_its_sidebar_link(): void
    {
        $html = $this->actingAs($this->admin())->get(route('admin.subscribers.index', ['feature' => 'relocation-transfer']))->assertOk()->getContent();
        $selected = $this->document($html)->query('//*[@id="sidebar"]//a[@aria-current="page"]');
        $this->assertCount(1, $selected);
        $this->assertSame('Relocation & Transfer', trim($selected->item(0)->textContent));
    }

    public function test_shared_destinations_have_distinct_active_entries(): void
    {
        $this->actingAs($this->admin());
        foreach ([
            [route('admin.subscribers.index', ['feature' => 'customer-documents']), 'Customer Documents'],
            [route('admin.subscribers.index', ['feature' => 'plan-change']), 'Plan Change Requests'],
            [route('admin.coverage.index'), 'Coverage Areas'],
            [route('admin.advisories.index', ['type' => 'maintenance']), 'Maintenance Notices'],
            [route('admin.advisories.index', ['type' => 'announcement']), 'Announcements'],
            [route('admin.reports.index', ['view' => 'analytics']), 'Analytics'],
            [route('notifications.index', ['delivery_log' => 1]), 'Delivery Log'],
        ] as [$url,$expected]) {
            $html = $this->get($url)->assertOk()->getContent();
            $links = $this->document($html)->query('//*[@id="sidebar"]//a[@aria-current="page"]');
            $this->assertCount(1, $links, $expected);
            $this->assertSame($expected, trim($links->item(0)->textContent));
        }
    }

    public function test_bell_counts_owned_in_app_messages_once_and_bulk_read_does_not_affect_others(): void
    {
        $a = $this->admin();
        $other = $this->admin();
        $service = app(OperationalNotificationService::class);
        $service->user($a, 'own-event', 'Own notice', 'Account update');
        $service->user($other, 'private-event', 'Other notice', 'Private update');
        $this->actingAs($a)->getJson(route('notifications.summary'))->assertOk()->assertJsonPath('unread', 1)->assertJsonPath('messages.0.title', 'Own notice')->assertJsonMissing(['title' => 'Other notice']);
        $html = $this->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('Notifications, 1 unread', $html);
        $this->post(route('notifications.read-all'))->assertRedirect();
        $this->getJson(route('notifications.summary'))->assertJsonPath('unread', 0);
        $this->assertSame(1, MessageDelivery::where('user_id', $other->id)->where('channel', 'in_app')->whereNull('read_at')->count());
        $this->assertSame(1, MessageDelivery::where('user_id', $a->id)->whereIn('channel', ['email', 'sms'])->whereNull('read_at')->count());
    }

    public function test_guest_cannot_read_inbox_and_zero_badge_is_hidden(): void
    {
        $this->getJson(route('notifications.summary'))->assertUnauthorized();
        $html = $this->actingAs($this->admin())->get(route('dashboard'))->assertOk()->getContent();
        $x = $this->document($html);
        $this->assertCount(1, $x->query('//*[@data-notification-count and @hidden]'));
        $this->assertCount(4, $x->query('//*[contains(concat(" ",normalize-space(@class)," ")," rc-kpi-grid ")]/a'));
    }

    public function test_login_keeps_two_forms_employee_activation_and_tower_art(): void
    {
        $html = $this->get(route('login'))->assertOk()->assertSee('Employee Login')->assertSee('employee-number')->assertSee('data-password-toggle', false)->getContent();
        $x = $this->document($html);
        $this->assertCount(2, $x->query('//*[contains(@class,"rc-login-form-area")]//form'));
        $this->assertCount(1, $x->query('//*[contains(@class,"rc-tower-art")]//svg'));
    }

    public function test_collection_chart_ignores_pending_payments(): void
    {
        $this->seed(DemoDataSeeder::class);
        $c = Customer::firstOrFail();
        $i = Invoice::create(['customer_id' => $c->id, 'subscription_id' => Subscription::where('customer_id', $c->id)->firstOrFail()->id, 'invoice_number' => 'CHART-1', 'billing_date' => today(), 'due_date' => today()->addDays(5), 'status' => 'issued', 'total_amount' => '1000.00', 'subtotal' => '1000.00']);
        foreach (['completed' => '120.50', 'pending' => '500.00'] as $status => $amount) {
            Payment::create(['invoice_id' => $i->id, 'customer_id' => $c->id, 'payment_reference' => 'CHART-'.$status, 'amount' => $amount, 'payment_status' => $status, 'payment_method' => 'cash', 'paid_at' => now()]);
        }
        $trend = app(FinancialTrendService::class)->dailyCollections();
        $this->assertCount(7, $trend);
        $this->assertSame(120.5, $trend[6]['amount']);
        $this->assertSame(87950, app(FinancialTrendService::class)->outstandingCents());
    }

    public function test_technician_dashboard_keeps_its_original_work_layout(): void
    {
        $this->seed(DemoDataSeeder::class);
        $u = User::where('role', 'technician')->firstOrFail();
        $html = $this->actingAs($u)->get(route('technician.dashboard'))->assertOk()->getContent();
        $x = $this->document($html);
        $this->assertCount(1, $x->query('//body[contains(@class,"rc-legacy-dashboard")]'));
        $this->assertCount(0, $x->query('//*[contains(concat(" ",normalize-space(@class)," ")," rc-kpi-grid ")]'));
        $this->assertStringContainsString('Field Operations', $html);
        $this->assertStringContainsString('Open Job Orders', $html);
    }

    public function test_customer_dashboard_keeps_original_plan_and_billing_layout(): void
    {
        $this->seed(DemoDataSeeder::class);
        $u = User::where('role', 'customer')->whereHas('customer')->firstOrFail();
        $html = $this->actingAs($u)->get(route('customer.dashboard'))->assertOk()->getContent();
        $x = $this->document($html);
        $this->assertCount(1, $x->query('//body[contains(@class,"rc-legacy-dashboard")]'));
        $this->assertCount(0, $x->query('//*[contains(concat(" ",normalize-space(@class)," ")," rc-kpi-grid ")]'));
        $this->assertCount(1, $x->query('//*[@data-notification-menu]'));
        $this->assertStringContainsString('LIVE PPPOE CONNECTION', strtoupper($html));
    }

    public function test_advisory_filter_does_not_show_another_advisory_type(): void
    {
        $a = $this->admin();
        foreach (['outage', 'maintenance'] as $type) {
            Advisory::create(['type' => $type, 'title' => 'TYPE-'.$type, 'message' => 'Status update', 'starts_at' => now(), 'created_by' => $a->id]);
        }
        $this->actingAs($a)->get(route('admin.advisories.index',['type' => 'maintenance']))->assertOk()->assertSee('TYPE-maintenance')->assertDontSee('TYPE-outage');
    }
}
