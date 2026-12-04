@if($invoice->due_date && !in_array($invoice->status, ['paid', 'cancelled', 'draft'], true))
<section class="rc-schedule" aria-label="Invoice schedule">
    <h2>Billing and disconnection timeline</h2>
    <dl>
        @if($invoice->billing_date)
            <div><dt>Bill issued</dt><dd>{{ $invoice->billing_date->format('M j, Y') }}</dd></div>
        @endif
        <div><dt>Reminder</dt><dd>{{ $invoice->due_date->copy()->subDays(2)->format('M j, Y') }}</dd></div>
        <div><dt>Payment due</dt><dd>{{ $invoice->due_date->format('M j, Y') }}</dd></div>
        @if($invoice->disconnection_notice_date)
            <div><dt>Notice if unpaid</dt><dd>{{ $invoice->disconnection_notice_date->format('M j, Y') }}</dd></div>
        @endif
        @if($invoice->scheduledDisconnectionDate())
            <div><dt>Disconnection review if unpaid</dt><dd>{{ $invoice->scheduledDisconnectionDate()->format('M j, Y') }}</dd></div>
        @endif
    </dl>
</section>
@endif
