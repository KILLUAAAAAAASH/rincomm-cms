<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Must run before invoice generation; invoicing also fails closed on unapplied changes.
Schedule::command('subscriptions:apply-scheduled-plan-changes')
    ->hourlyAt(5)->between('07:00', '23:59')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

Schedule::command('billing:generate-recurring-invoices')
    ->hourlyAt(10)->between('07:00', '23:59')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

Schedule::command('billing:sync-invoice-lifecycle')
    ->hourlyAt(20)->between('07:00', '23:59')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

Schedule::command('billing:generate-disconnection-notices')
    ->hourlyAt(30)->between('07:00', '23:59')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

Schedule::command('notifications:billing-reminders')->hourlyAt(35)->between('07:00', '23:59')->timezone(config('app.timezone'))->withoutOverlapping();
Schedule::command('notifications:deliver')->everyMinute()->withoutOverlapping();

Schedule::command('payments:reconcile-pending')
    ->everyFiveMinutes()
    ->when(fn () => filled(config('services.paymongo.secret_key')))
    ->withoutOverlapping(10);
