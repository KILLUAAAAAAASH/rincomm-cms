<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\MessageDelivery;
use App\Models\User;

class OperationalNotificationService
{
    public const SMS_TITLES = ['Monthly invoice available', 'Invoice due in two days', 'Invoice due tomorrow', 'Invoice due today', 'Overdue billing reminder', 'Disconnection notice', 'Service completed'];

    public function customer(?Customer $customer, string $event, string $title, string $body, array $channels = ['in_app', 'email', 'sms']): void
    {
        if (! $customer) {
            return;
        }
        $this->send($customer->user, $customer->email ?: $customer->user?->email, $customer->phone ?: $customer->user?->phone, $event, $title, $body, $channels);
    }

    public function user(?User $user, string $event, string $title, string $body, array $channels = ['in_app', 'email', 'sms']): void
    {
        if ($user) {
            $this->send($user, $user->email, $user->phone, $event, $title, $body, $channels);
        }
    }

    public function staff(string $event, string $title, string $body): void
    {
        User::whereIn('role', ['admin', 'staff'])->where('account_status', 'active')->each(fn ($u) => $this->user($u, $event, $title, $body, ['in_app']));
    }

    private function send(?User $user, ?string $email, ?string $phone, string $event, string $title, string $body, array $channels): void
    {
        foreach ($channels as $channel) {
            if ($channel === 'sms' && ! in_array($title, self::SMS_TITLES, true)) {
                continue;
            }


            $destination = match ($channel) {
                'email' => $email, 'sms' => $phone, default => null
            };
            if ($channel === 'in_app' && ! $user) {
                continue;
            }
            $status = $channel === 'in_app' ? 'available' : 'queued';
            if ($channel === 'email' && ! filter_var($destination, FILTER_VALIDATE_EMAIL)) {
                $status = 'invalid_recipient';
            }
            if ($channel === 'sms') {
                try {
                    $destination = app(PhilippinePhoneNumberService::class)->normalize((string) $phone);
                } catch (\InvalidArgumentException $e) {
                    $status = 'invalid_recipient';
                }
            }
            $identity = $user ? 'user:'.$user->id : 'contact:'.strtolower((string) $destination);
            $sourceInvoiceId = preg_match('/^(?:invoice|disconnection|reminder):(\d+)/', $event, $match) ? (int) $match[1] : null;
            MessageDelivery::firstOrCreate(['event_key' => hash('sha256', $event.':'.$identity), 'channel' => $channel], [
                'source_invoice_id' => $sourceInvoiceId, 'user_id' => $user?->id, 'destination' => $destination, 'title' => $title, 'body' => $body, 'status' => $status, 'available_at' => now(),
            ]);
        }
    }
}
