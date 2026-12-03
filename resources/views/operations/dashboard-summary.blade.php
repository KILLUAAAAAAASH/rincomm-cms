@include('operations.nav')
@php
$todayCollections=\App\Models\Payment::where('payment_status','completed')->whereDate('paid_at',today())->sum('amount');
$overdueInvoices=\App\Models\Invoice::where('status','overdue')->count();
$failedNotifications=\App\Models\MessageDelivery::whereIn('status',['failed','unknown','invalid_recipient'])->count();
$activeAdvisoryCount=\App\Models\Advisory::visible()->count();
@endphp
<div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">@foreach(['Collections today'=>'PHP '.number_format($todayCollections,2),'Overdue invoices'=>$overdueInvoices,'Messages needing review'=>$failedNotifications,'Current or upcoming advisories'=>$activeAdvisoryCount] as $label=>$value)<section class="rc-panel"><h2>{{ $label }}</h2><p class="text-2xl font-semibold">{{ $value }}</p></section>@endforeach</div>
