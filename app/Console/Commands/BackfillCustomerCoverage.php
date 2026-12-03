<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\RelocationRequest;
use App\Models\ServiceApplication;
use Illuminate\Console\Command;

class BackfillCustomerCoverage extends Command
{
    protected $signature = 'coverage:backfill';

    protected $description = 'Assign unclassified subscribers from their latest approved application or completed relocation';

    public function handle(): int
    {
        Customer::whereNull('service_area_id')->chunkById(100, function ($customers) {
            foreach ($customers as $c) {
                $relocation = RelocationRequest::where('customer_id', $c->id)->where('status', 'completed')->latest('id')->first();
                $area = $relocation?->requested_service_area_id ?? ServiceApplication::where('user_id', $c->user_id)->where('status', 'approved')->latest('id')->value('service_area_id');
                if ($area) {
                    Customer::whereKey($c->id)->update(['service_area_id' => $area]);
                }
            }
        });

        return self::SUCCESS;
    }
}
