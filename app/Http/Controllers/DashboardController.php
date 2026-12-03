<?php

namespace App\Http\Controllers;

use App\Models\Advisory;
use App\Models\Customer;
use App\Models\CustomerProfileUpdateRequest;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\MessageDelivery;
use App\Models\Payment;
use App\Models\PaymentProofSubmission;
use App\Models\ServiceApplication;
use App\Models\ServiceRequest;
use App\Models\Subscription;
use App\Services\FinancialTrendService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalCustomers = Customer::count();

        $activeSubscriptions = Subscription::query()
            ->where('status', 'active')
            ->count();

        $openTickets = ServiceRequest::query()
            ->where('status', 'open')
            ->count();

        $pendingJobOrders = JobOrder::query()
            ->where('status', 'pending')
            ->count();

        $pendingApplicationsCount = ServiceApplication::query()
            ->where('status', 'pending')
            ->count();

        $pendingApplications = ServiceApplication::query()
            ->select([
                'id',
                'application_number',
                'service_plan_id',
                'first_name',
                'middle_name',
                'last_name',
                'status',
                'submitted_at',
                'created_at',
            ])
            ->with([
                'servicePlan:id,name',
            ])
            ->where('status', 'pending')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $trend = app(FinancialTrendService::class);
        $dailyCollections = $trend->dailyCollections();
        $todayCollections = Payment::where('payment_status', 'completed')->whereDate('paid_at', today())->sum('amount');
        $outstandingCents = $trend->outstandingCents();
        $overdueInvoices = Invoice::where('status', 'overdue')->count();
        $pendingProofs = PaymentProofSubmission::where('status', 'pending')->count();
        $deliveryIssues = MessageDelivery::whereIn('channel', ['sms', 'email'])->whereIn('status', ['failed', 'unknown', 'invalid_recipient'])->count();
        $queuedMessages = MessageDelivery::where('status', 'queued')->count();
        $profileRequests = CustomerProfileUpdateRequest::where('status', 'pending')->count();
        $activeAdvisories = Advisory::visible()->count();
        $todayJobs = JobOrder::with('customer', 'technician.user')->whereDate('scheduled_date', today())->whereNotIn('status', ['completed', 'cancelled'])->orderBy('scheduled_time')->limit(3)->get();

        return view('admin.dashboard', compact('dailyCollections', 'todayCollections', 'outstandingCents', 'overdueInvoices', 'pendingProofs', 'deliveryIssues', 'queuedMessages', 'profileRequests', 'activeAdvisories', 'todayJobs') + [
            'totalCustomers' => $totalCustomers,
            'activeSubscriptions' => $activeSubscriptions,
            'openTickets' => $openTickets,
            'pendingJobOrders' => $pendingJobOrders,
            'pendingApplicationsCount' => $pendingApplicationsCount,
            'pendingApplications' => $pendingApplications,
        ]);
    }
}
