<?php

namespace App\Services;

use App\Models\BillingSetting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class BillingCycleService
{
    public const DAYS_TO_DUE = 2;
    public const DAYS_TO_NOTICE = 2;
    public const DAYS_AFTER_NOTICE = 2;

    public function datesForCycle(
        CarbonInterface|string $anchorDate,
        int $cycleNumber,
        ?int $billingCycleMonths = null
    ): array {
        if ($cycleNumber < 1) {
            throw new InvalidArgumentException(
                'Cycle number must be at least 1.'
            );
        }

        $cycleMonths = $this->cycleMonths($billingCycleMonths);

        $billingMonthOffset =
            ($cycleNumber - 1) * $cycleMonths;

        $billingDate = $this->anchoredDate(
            $anchorDate,
            $billingMonthOffset
        );

        $dueDate = $billingDate->addDays(self::DAYS_TO_DUE);

        return [
            'billing_date' => $billingDate,
            'due_date' => $dueDate,
            'disconnection_notice_date' =>
                $dueDate->addDays(self::DAYS_TO_NOTICE),
        ];
    }

    /**
     * Get the first scheduled billing date strictly after a change.
     */
    public function nextBillingDateAfter(
        CarbonInterface|string $anchorDate,
        CarbonInterface|string $referenceDate,
        ?int $billingCycleMonths = null
    ): CarbonImmutable {
        $reference = CarbonImmutable::parse($referenceDate)
            ->startOfDay();

        $billingDate = CarbonImmutable::parse($anchorDate)
            ->startOfDay();

        $cycleMonths = $this->cycleMonths($billingCycleMonths);

        $monthOffset = 0;

        while ($billingDate->lessThanOrEqualTo($reference)) {
            $monthOffset += $cycleMonths;

            $billingDate = $this->anchoredDate(
                $anchorDate,
                $monthOffset
            );
        }

        return $billingDate;
    }

    private function anchoredDate(
        CarbonInterface|string $anchorDate,
        int $monthOffset
    ): CarbonImmutable {
        if ($monthOffset < 0) {
            throw new InvalidArgumentException(
                'Month offset cannot be negative.'
            );
        }

        $anchor = CarbonImmutable::parse($anchorDate)
            ->startOfDay();

        $targetMonth = $anchor
            ->startOfMonth()
            ->addMonthsNoOverflow($monthOffset);

        $targetDay = min(
            $anchor->day,
            $targetMonth->daysInMonth
        );

        return $targetMonth->setDate(
            $targetMonth->year,
            $targetMonth->month,
            $targetDay
        );
    }

    private function cycleMonths(?int $months): int
    {
        $months ??= (int) (BillingSetting::where('setting_key', 'default')->value('billing_cycle_months') ?? 1);
        if ($months < 1) {
            throw new InvalidArgumentException('Billing cycle must be at least 1 month.');
        }

        return $months;
    }
}
