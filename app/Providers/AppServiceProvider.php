<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Models\Customer;
use App\Models\CustomerProfileUpdateRequest;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\PaymentProofSubmission;
use App\Models\PaymentReceipt;
use App\Models\PlanChangeRequest;
use App\Models\RelocationRequest;
use App\Models\ServiceApplication;
use App\Models\ServiceRequest;
use App\Models\Subscription;
use App\Models\TicketMessage;
use App\Observers\OperationalNotificationObserver;
use App\Services\PayMongoService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            PaymentGateway::class,
            PayMongoService::class
        );
    }

    public function boot(): void
    {
        foreach ([Invoice::class, PaymentReceipt::class,
            ServiceRequest::class, TicketMessage::class,
            JobOrder::class, ServiceApplication::class,
            PlanChangeRequest::class, RelocationRequest::class,
            CustomerProfileUpdateRequest::class, PaymentProofSubmission::class,
            Customer::class, Subscription::class] as $model) {
            $model::observe(OperationalNotificationObserver::class);
        }
    }
}
