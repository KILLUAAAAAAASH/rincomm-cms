<?php

namespace App\Console\Commands;

use App\Contracts\PaymentGateway;
use App\Models\Payment;
use App\Services\GatewayPaymentReconciliationService;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ReconcilePendingGatewayPayments extends Command
{
    protected $signature = 'payments:reconcile-pending';

    protected $description = 'Check existing pending GCash payments directly with PayMongo';

    public function handle(
        PaymentGateway $gateway,
        GatewayPaymentReconciliationService $reconciliation
    ): int {
        if (blank(config('services.paymongo.secret_key'))) {
            $this->warn('Configure the PayMongo secret key before checking payments.');

            return self::FAILURE;
        }

        $liveMode = filter_var(config('services.paymongo.live_mode'), FILTER_VALIDATE_BOOLEAN);
        $cursorKey = 'payments:reconcile-pending:'.($liveMode ? 'live' : 'test');
        $pending = Payment::query()
            ->where('payment_method', 'gcash')
            ->where('payment_status', 'pending')
            ->whereNotNull('gateway_reference')
            ->where('gateway_reference', '!=', '')
            ->where(fn ($query) => $query->whereNull('gateway_livemode')->orWhere('gateway_livemode', $liveMode))
            ->orderBy('id');

        $batch = (clone $pending)->where('id', '>', (int) Cache::get($cursorKey, 0))->limit(10)->get();
        if ($batch->isEmpty()) {
            $batch = $pending->limit(10)->get();
        }

        $updated = 0;
        $failed = 0;
        foreach ($batch as $payment) {
            try {
                $intent = $gateway->retrievePaymentIntent($payment->gateway_reference);
            } catch (RuntimeException|ConnectionException $exception) {
                Log::warning('PayMongo payment status lookup failed.', [
                    'payment_id' => $payment->id,
                    'exception' => class_basename($exception),
                ]);
                $failed++;

                continue;
            }

            // Nonterminal intents can still be used by an active checkout.
            if (in_array($intent['status'] ?? null, ['succeeded', 'cancelled'], true)
                && $reconciliation->reconcilePaymentIntent($payment->id, $intent)) {
                $updated++;
            }
        }

        if ($batch->isNotEmpty()) {
            Cache::forever($cursorKey, $batch->last()->id);
        }

        $this->info("Checked {$batch->count()} payment(s). Updated {$updated}. Lookup failures: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
