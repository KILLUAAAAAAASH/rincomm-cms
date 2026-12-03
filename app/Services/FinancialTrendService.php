<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Carbon\CarbonImmutable;

class FinancialTrendService
{
    public function dailyCollections(int $days = 7): array
    {
        $days = max(1, min(31, $days));
        $first = now()->startOfDay()->subDays($days - 1);
        $last = now()->endOfDay();
        $amounts = Payment::where('payment_status', 'completed')->whereBetween('paid_at', [$first, $last])->selectRaw('DATE(paid_at) as day, SUM(amount) as total')->groupByRaw('DATE(paid_at)')->pluck('total', 'day');
        $result = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $first->copy()->addDays($i);
            $result[] = ['label' => $date->format('D'), 'date' => $date->format('M j'), 'amount' => (float) ($amounts[$date->toDateString()] ?? 0)];
        }

        return $result;
    }

    public function monthly(string $from, string $to): array
    {
        // At most twelve bins, independent of database-specific date formatting.
        $start = CarbonImmutable::parse($from)->startOfMonth();
        $end = CarbonImmutable::parse($to)->startOfMonth();
        if ($start->diffInMonths($end) > 11) {
            $start = $end->subMonths(11);
        }
        $result = [];
        for ($month = $start; $month->lte($end); $month = $month->addMonth()) {
            $a = max($month->toDateString(), $from);
            $b = min($month->endOfMonth()->toDateString(), $to);
            $result[] = ['label' => $month->format('M Y'), 'billed' => (float) Invoice::whereNotIn('status', ['draft', 'cancelled'])->whereBetween('billing_date', [$a, $b])->sum('total_amount'),
                'collected' => (float) Payment::where('payment_status', 'completed')->whereDate('paid_at', '>=', $a)->whereDate('paid_at', '<=', $b)->sum('amount')];
        }

        return $result;
    }

    public function outstandingCents(): int
    {
        $total = 0;
        Invoice::whereNotIn('status', ['draft', 'cancelled'])->withSum(['payments as received' => fn ($q) => $q->where('payment_status', 'completed')], 'amount')->chunkById(200, function ($rows) use (&$total) {
            foreach ($rows as $invoice) {
                $total += max(0, (int) round((float) $invoice->total_amount * 100) - (int) round((float) $invoice->received * 100));
            }
        });

        return $total;
    }
}
