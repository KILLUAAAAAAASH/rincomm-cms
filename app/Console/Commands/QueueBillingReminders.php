<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Services\InvoiceBalanceService;
use App\Services\OperationalNotificationService;
use Illuminate\Console\Command;

class QueueBillingReminders extends Command
{
    protected $signature = 'notifications:billing-reminders';

    protected $description = 'Queue due-date and overdue reminders once per invoice and reminder milestone';

    public function handle(): int
    {
        $today = now()->startOfDay();
        Invoice::whereNotIn('status', ['draft', 'paid', 'cancelled'])->whereDate('due_date', '<=', $today->copy()->addDays(2))->with('customer.user')->chunkById(100, function ($invoices) use ($today) {
            foreach ($invoices as $invoice) {
                $balance = app(InvoiceBalanceService::class)->calculate($invoice->total_amount, $invoice->payments()->where('payment_status', 'completed')->pluck('amount'));
                if ($balance['balance_cents'] <= 0) {
                    continue;
                }
                $days = (int) $today->diffInDays($invoice->due_date, false);
                $milestone = match (true) {
                    $days === 2 || $days === 1 => 'due_soon', $days === 0 => 'due_today', $days < 0 => 'overdue', default => null
                };
                if (! $milestone) {
                    continue;
                }
                $due = $invoice->due_date->format('M d, Y');
                app(OperationalNotificationService::class)->customer($invoice->customer, "reminder:{$invoice->id}:{$due}:{$milestone}", match ($milestone) { 'due_soon' => $days === 2 ? 'Invoice due in two days' : 'Invoice due tomorrow', 'overdue' => 'Overdue billing reminder', default => 'Invoice due today' }, "Rincomm invoice {$invoice->invoice_number}: PHP {$balance['balance_amount']} outstanding. Due {$due}. Sign in to view your bill or payment options.");
            }
        });

        return self::SUCCESS;
    }
}
