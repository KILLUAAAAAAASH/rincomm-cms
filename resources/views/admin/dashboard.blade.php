@extends('layouts.app')
@section('title','Dashboard - Rincomm CMS')
@section('page-title','Dashboard')
@section('content')
<div class="rc-dashboard">
 <div class="rc-dashboard-heading"><div><h1>Operations Dashboard</h1><p>Monitor current Rincomm operations and pending work.</p></div><a class="rc-button" href="{{ route('admin.reports.index') }}">Reports & Analytics <span aria-hidden="true">→</span></a></div>
 <div class="rc-kpi-grid" aria-label="Key operational figures">
 @foreach([
 ['label'=>'Total Subscribers','value'=>number_format($totalCustomers),'short'=>number_format($totalCustomers),'icon'=>'users','url'=>route('admin.subscribers.index')],
 ['label'=>'Active Subscriptions','value'=>number_format($activeSubscriptions),'short'=>number_format($activeSubscriptions),'icon'=>'radio-tower','url'=>route('admin.subscribers.index')],
 ['label'=>'Collections Today','value'=>'PHP '.number_format($todayCollections,2),'short'=>'₱'.number_format($todayCollections/1000,1).'k','icon'=>'credit-card','url'=>route('admin.invoices.index',['section'=>'payments'])],
 ['label'=>'Outstanding Balance','value'=>'PHP '.number_format($outstandingCents/100,2),'short'=>'₱'.number_format($outstandingCents/100000,1).'k','icon'=>'receipt-text','url'=>route('admin.invoices.index')]
 ] as $card)
 <a class="rc-kpi" href="{{ $card['url'] }}" aria-label="{{ $card['label'] }}: {{ $card['value'] }}"><div><span class="rc-kpi-label">{{ $card['label'] }}</span><strong class="rc-kpi-value"><span class="rc-value-full">{{ $card['value'] }}</span><span class="rc-value-short" aria-hidden="true">{{ $card['short'] }}</span></strong></div><span class="rc-kpi-icon"><i data-lucide="{{ $card['icon'] }}" aria-hidden="true"></i></span></a>
 @endforeach
 </div>
 <div class="rc-workload" aria-label="Pending workload"><a href="{{ route('admin.tickets.index') }}"><strong>{{ $openTickets }}</strong> Open Tickets</a><a href="{{ route('admin.job-orders.index') }}"><strong>{{ $pendingJobOrders }}</strong> Pending Job Orders</a><a href="{{ route('admin.applications.index') }}"><strong>{{ $pendingApplicationsCount }}</strong> Pending Applications</a><a href="{{ route('admin.profile-update-requests.index') }}"><strong>{{ $profileRequests }}</strong> Profile Requests</a><a href="{{ route('admin.advisories.index') }}"><strong>{{ $activeAdvisories }}</strong> Advisories</a></div>
 <div class="rc-dashboard-columns">
  <section class="rc-surface"><div class="rc-section-heading"><h2>Collections Overview</h2><small>Last 7 days</small></div><x-collection-chart :points="$dailyCollections"/></section>
  <section class="rc-surface"><div class="rc-section-heading"><h2>Needs Attention</h2><small>Review queue</small></div>
   <a class="rc-review-row" href="{{ route('admin.invoices.index',['status'=>'overdue']) }}"><span>Overdue invoices</span><strong>{{ $overdueInvoices }} <span aria-hidden="true">→</span></strong></a>
   <a class="rc-review-row" href="{{ route('admin.invoices.index') }}"><span>Payment proofs<small>Awaiting verification</small></span><strong>{{ $pendingProofs }} <span aria-hidden="true">→</span></strong></a>
   <a class="rc-review-row" href="{{ route('notifications.index',['delivery_log'=>1]) }}"><span>Delivery issues<small>Review provider status before retrying</small></span><strong>{{ $deliveryIssues }} <span aria-hidden="true">→</span></strong></a>
   <div class="rc-review-row"><span>Queued messages</span><strong>{{ $queuedMessages }}</strong></div>
  </section>
 </div>
 <div class="rc-dashboard-columns">
  <section class="rc-surface"><div class="rc-section-heading"><h2>Pending Applications <span class="rc-count-label">{{ $pendingApplicationsCount }}</span></h2><a class="rc-action-link" href="{{ route('admin.applications.index') }}">View All Applications →</a></div>
   @forelse($pendingApplications->take(3) as $application)<a class="rc-review-row" href="{{ route('admin.applications.show',$application) }}"><span>{{ $application->application_number }}<small>{{ $application->first_name }} {{ $application->last_name }} · {{ $application->servicePlan?->name ?? 'Plan not recorded' }}</small></span><span class="rc-count-label">Review →</span></a>@empty<p class="rc-empty">No applications awaiting review.</p>@endforelse
  </section>
  <section class="rc-surface"><div class="rc-section-heading"><h2>Today’s Field Work</h2><a class="rc-action-link" href="{{ route('admin.job-orders.index') }}">View All →</a></div>
   @forelse($todayJobs as $job)<a class="rc-review-row" href="{{ route('admin.job-orders.show',$job) }}"><span>{{ $job->scheduled_time?substr($job->scheduled_time,0,5):'Time not set' }} · {{ $job->job_order_number }}<small>{{ $job->technician?->user?->name ?? 'Unassigned' }} · {{ str($job->job_type)->replace('_',' ')->title() }}</small></span><span class="rc-count-label">{{ str($job->status)->replace('_',' ')->title() }}</span></a>@empty<p class="rc-empty">No jobs scheduled for today.</p>@endforelse
  </section>
 </div>
 <p class="rc-dashboard-footnote">Collections include completed payments only. Outstanding balance excludes drafts and cancelled invoices.</p>
</div>
@endsection
