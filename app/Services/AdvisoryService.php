<?php

namespace App\Services;

use App\Models\Advisory;
use App\Models\Customer;

class AdvisoryService
{
    public function notify(Advisory $advisory, bool $restored = false): void
    {
        $ids = $advisory->areas()->pluck('service_areas.id');
        Customer::with('user')->when($ids->isNotEmpty(), fn ($q) => $q->whereIn('service_area_id', $ids))->chunkById(100, function ($customers) use ($advisory, $restored) {
            foreach ($customers as $customer) {
                app(OperationalNotificationService::class)->customer($customer, 'advisory:'.$advisory->id.($restored ? ':resolved' : ':published'), $restored ? 'Service advisory resolved' : $advisory->title,
                    $restored ? "Rincomm: {$advisory->title} has been resolved. Sign in for details." : 'Rincomm: '.$advisory->title.'. Start: '.$advisory->starts_at->format('M d H:i').' '.config('app.timezone').'. '.$advisory->message);
            }
        });
    }
}
