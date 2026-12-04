<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\MessageDelivery;
use App\Services\InvoiceBalanceService;
use App\Services\IprogSmsService;
use App\Services\OperationalNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class DeliverOperationalNotifications extends Command
{
    protected $signature = 'notifications:deliver {--limit=100}';

    protected $description = 'Deliver queued email and SMS notifications using the existing provider';

    public function handle(): int
    {
        // An interrupted request may already have reached the provider: never retry it silently.
        MessageDelivery::where('status', 'processing')->where('updated_at', '<', now()->subMinutes(10))->update(['status' => 'unknown', 'error_code' => 'worker_interrupted']);
        $ids = MessageDelivery::where('status', 'queued')->whereIn('channel', ['email', 'sms'])->where('available_at', '<=', now())->orderBy('id')->limit(max(1, min(500, (int) $this->option('limit'))))->pluck('id');
        foreach ($ids as $id) {
            $row = DB::transaction(function () use ($id) {
                $m = MessageDelivery::lockForUpdate()->find($id);
                if (! $m || $m->status !== 'queued' || $m->available_at?->isFuture()) {
                    return null;
                }
                $m->update(['status' => 'processing', 'attempts' => $m->attempts + 1]);

                return $m;
            });
            if (! $row) {
                continue;
            }
            try {
                $invoice = $row->source_invoice_id ? Invoice::find($row->source_invoice_id) : null;
                if ($row->channel === 'sms' && ! $this->allowsSms($row, $invoice)) {
                    $row->update(['status' => 'suppressed', 'error_code' => 'sms_policy']);

                    continue;
                }
                if ($row->source_invoice_id) {
                    $balance = $invoice ? app(InvoiceBalanceService::class)->calculate($invoice->total_amount, $invoice->payments()->where('payment_status', 'completed')->pluck('amount')) : null;
                    if (($row->title === 'Disconnection notice' && $invoice?->status !== 'overdue') || ! $invoice || in_array($invoice->status, ['draft', 'paid', 'cancelled'], true) || $balance['balance_cents'] === 0) {
                        $row->update(['status' => 'suppressed', 'error_code' => 'invoice_no_longer_payable']);

                        continue;
                    }
                }
                if ($invoice && in_array($row->title, ['Invoice due in two days', 'Invoice due tomorrow'], true)) {
                    $days = (int) today()->diffInDays($invoice->due_date, false);
                    if ($days < 1 || $days > 2) {
                        $row->update(['status' => 'suppressed', 'error_code' => 'reminder_window_passed']);
                        continue;
                    }
                    $row->title = $days === 2 ? 'Invoice due in two days' : 'Invoice due tomorrow';
                }
                if ($invoice && $row->title === 'Invoice due today' && ! $invoice->due_date?->isToday()) {
                    $row->update(['status' => 'suppressed', 'error_code' => 'reminder_window_passed']);

                    continue;
                }
                $configured = $row->channel === 'sms' ? filled(config('services.iprog_sms.api_token')) && filled(config('services.iprog_sms.base_url')) : filled(config('mail.default'));
                if (! $configured) {
                    $row->update(['status' => 'failed', 'error_code' => 'not_configured']);

                    continue;
                }
                if ($row->channel === 'sms') {
                    $message = preg_replace('/[^\x20-\x7E]/', '?', $row->body);
                    $result = app(IprogSmsService::class)->sendNotificationMessage($row->destination, substr($message, 0, 320));
                    $reference = (string) $result['message_id'];
                } else {
                    Mail::raw($row->body, fn ($m) => $m->to($row->destination)->subject($row->title));
                    $reference = null;
                }
                $simulated = $row->channel === 'email' && in_array(config('mail.default'), ['log', 'array'], true);
                $row->update(['status' => $simulated ? 'simulated' : 'accepted', 'accepted_at' => $simulated ? null : now(), 'provider_reference' => $reference, 'error_code' => null]);
            } catch (\App\Exceptions\SmsRateLimitException $exception) {
                $row->update([
                    'status' => $row->attempts < 4 ? 'queued' : 'failed',
                    'available_at' => now()->addMinutes(5 * $row->attempts),
                    'error_code' => 'provider_rate_limit',
                ]);
            } catch (\Throwable $e) {
                // Transport errors can occur after acceptance. Manual review prevents duplicate SMS charges.
                $row->update(['status' => 'unknown', 'error_code' => class_basename($e)]);
            }
        }
        $this->info('Notification batch processed. Accepted means provider acceptance, not confirmed delivery.');

        return self::SUCCESS;
    }

    private function allowsSms(MessageDelivery $row, ?Invoice $invoice): bool
    {
        if ($row->title === 'Overdue billing reminder') {
            return $invoice?->due_date?->lt(today()) === true;
        }

        if (in_array($row->title, OperationalNotificationService::SMS_TITLES, true)) {
            return true;
        }

        // Older reminders share one title. Only the overdue event key is eligible.
        if ($row->title !== 'Billing reminder' || $invoice?->due_date?->lt(today()) !== true) {
            return false;
        }

        $identity = $row->user_id ? 'user:'.$row->user_id : 'contact:'.strtolower((string) $row->destination);
        $due = $invoice->due_date->format('M d, Y');

        return $row->event_key === hash('sha256', "reminder:{$invoice->id}:{$due}:overdue:{$identity}");
    }
}
