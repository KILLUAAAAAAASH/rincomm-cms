@extends('layouts.app')

@section('title', 'Statement of Account')

@section('page-title', 'Statement of Account')

@section('content')
@include('shared.invoice-schedule', ['invoice' => $invoice])
<div class="rin-actions mb-4 print:hidden">
    <a href="{{ route('notifications.index', ['delivery_log' => 1, 'invoice_id' => $invoice->id]) }}">View delivery log for this invoice</a>
</div>


@php
$statusMap = [
'draft' => [
'label' => 'Draft',
'icon' => 'file-pen-line',
'class' =>
'border-gray-200 bg-gray-50 text-gray-700
dark:border-neutral-700 dark:bg-neutral-800 dark:text-gray-300',
],
'issued' => [
'label' => 'Issued',
'icon' => 'send',
'class' =>
'border-blue-200 bg-blue-50 text-blue-700
dark:border-blue-900 dark:bg-blue-950/30 dark:text-blue-300',
],
'paid' => [
'label' => 'Paid',
'icon' => 'circle-check',
'class' =>
'border-green-200 bg-green-50 text-green-700
dark:border-green-900 dark:bg-green-950/30 dark:text-green-300',
],
'partially_paid' => [
'label' => 'Partially Paid',
'icon' => 'circle-dot',
'class' =>
'border-amber-200 bg-amber-50 text-amber-700
dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300',
],
'overdue' => [
'label' => 'Overdue',
'icon' => 'clock-alert',
'class' =>
'border-red-200 bg-red-50 text-red-700
dark:border-red-900 dark:bg-red-950/30 dark:text-red-300',
],
'cancelled' => [
'label' => 'Cancelled',
'icon' => 'ban',
'class' =>
'border-gray-200 bg-gray-50 text-gray-600
dark:border-neutral-700 dark:bg-neutral-800 dark:text-gray-400',
],
];

$invoiceStatus = $statusMap[$invoice->status]
?? [
'label' => ucfirst(str_replace('_', ' ', $invoice->status)),
'icon' => 'circle',
'class' =>
'border-gray-200 bg-gray-50 text-gray-700
dark:border-neutral-700 dark:bg-neutral-800 dark:text-gray-300',
];

$customer = $invoice->customer;

// Older invoices may store the billed plan only in a monthly-service item.
// Do not use the subscriber's current service plan for historical invoices.
$billedPlanName = trim((string) $invoice->billed_service_plan_name);

if ($billedPlanName === '') {
    $legacyPlanNames = $invoice->items
        ->pluck('description')
        ->filter(fn ($description) => is_string($description)
            && str_starts_with($description, 'Monthly internet service - '))
        ->map(fn ($description) => trim(substr(
            $description,
            strlen('Monthly internet service - ')
        )))
        ->filter(fn ($name) => $name !== '')
        ->unique()
        ->values();

    $billedPlanName = $legacyPlanNames->count() === 1
        ? $legacyPlanNames->first()
        : 'Not recorded';
}

$billedSpeedMbps = $invoice->billed_speed_mbps;
$billedSpeedFromName = false;

// Legacy invoices may contain the speed tier in the recorded
// plan name. This is a display hint, not a historical snapshot.
if (
    $billedSpeedMbps === null
    && preg_match('/^Fiber\s+([1-9][0-9]{0,4})$/i', $billedPlanName, $matches) === 1
) {
    $billedSpeedMbps = (int) $matches[1];
    $billedSpeedFromName = true;
}

$subscriberName = trim(
collect([
$customer?->first_name,
$customer?->middle_name,
$customer?->last_name,
])
->filter()
->implode(' ')
);

$billingAddress = trim(
(string) (
$customer?->billing_address
?: $customer?->address
)
);

$locality = collect([
$customer?->city,
$customer?->province,
$customer?->postal_code,
])
->filter()
->implode(', ');

$cashPaymentHasErrors =
$errors->has('payment')
|| $errors->has('payment_token')
|| $errors->has('amount')
|| $errors->has('remarks');

$activePaymentToken = old(
'payment_token',
$paymentToken
);
@endphp

<div class="space-y-1.5">
    {{-- Compact page controls --}}
    <div
        class="
            rincomm-soa-controls
            flex flex-col gap-2
            sm:flex-row
            sm:items-center
            sm:justify-between
            print:hidden
        ">

        <div class="min-w-0">

            <a
                href="{{ route('admin.invoices.index') }}"
                class="
                    inline-flex items-center gap-1.5
                    text-xs font-medium
                    text-gray-500
                    transition
                    hover:text-[#008080]
                    dark:text-gray-400
                    dark:hover:text-[#5EEAD4]
                ">

                <i
                    data-lucide="arrow-left"
                    class="h-3.5 w-3.5"
                    aria-hidden="true">
                </i>

                Billing & Invoicing

            </a>

            <div
                class="
                    mt-0.5
                    flex flex-wrap
                    items-baseline gap-x-2 gap-y-0.5
                ">

                <h1
                    class="
                        text-lg font-semibold
                        tracking-tight
                        text-gray-900
                        dark:text-white
                    ">
                    Statement of Account
                </h1>

                <p
                    class="
                        text-xs text-gray-500
                        dark:text-gray-400
                    ">
                    {{ $invoice->invoice_number }}
                </p>

            </div>

        </div>


        <div
            class="
                flex flex-col gap-2
                sm:flex-row
                sm:items-center
            ">

            @if ($canRecordCashPayment)

            <button
                type="button"
                data-cash-payment-open
                class="
                    inline-flex min-h-9
                    shrink-0
                    items-center justify-center
                    gap-2
                    border border-[#008080]
                    bg-[#008080]
                    px-3 py-1.5
                    text-xs font-semibold
                    text-white
                    transition
                    hover:bg-[#006f6f]
                    focus:outline-none
                    focus:ring-2
                    focus:ring-[#008080]/25
                    dark:border-[#14B8A6]
                    dark:bg-[#008080]
                    dark:hover:bg-[#0f766e]
                ">

                <i
                    data-lucide="banknote"
                    class="h-3.5 w-3.5"
                    aria-hidden="true">
                </i>

                Record Cash Payment

            </button>

            @endif


            <button
                type="button"
                onclick="window.print()"
                class="
                    inline-flex min-h-9
                    shrink-0
                    items-center justify-center
                    gap-2
                    border border-gray-300
                    bg-white
                    px-3 py-1.5
                    text-xs font-semibold
                    text-gray-700
                    transition
                    hover:border-[#008080]/40
                    hover:bg-gray-50
                    hover:text-[#008080]
                    focus:outline-none
                    focus:ring-2
                    focus:ring-[#008080]/20
                    dark:border-neutral-700
                    dark:bg-neutral-900
                    dark:text-gray-200
                    dark:hover:bg-neutral-800
                    dark:hover:text-[#5EEAD4]
                ">

                <i
                    data-lucide="printer"
                    class="h-3.5 w-3.5"
                    aria-hidden="true">
                </i>

                Print SOA

            </button>

        </div>

    </div>


    {{-- Digital SOA --}}
    <section
        class="
            border border-gray-200
            bg-white
            dark:border-neutral-800
            dark:bg-neutral-900
            print:border-0
            print:bg-white
            print:text-black
        ">

        <p class="px-4 text-xs">{{ \App\Models\SystemSetting::valueFor('soa_footer') }}</p>
        {{-- SOA header --}}
        <header
            class="
                border-b border-gray-200
                px-4 py-3
                dark:border-neutral-800
                sm:px-5
                lg:py-2.5
                print:border-gray-300
            ">

            <div
                class="
                    flex flex-col gap-3
                    sm:flex-row
                    sm:items-start
                    sm:justify-between
                ">

                <div>

                    <p
                        class="
                            text-base font-bold
                            tracking-tight
                            text-[#008080]
                            dark:text-[#5EEAD4]
                            print:text-black
                        ">
                        {{ $subscriberName ?: 'Customer' }}<br><small>{{ \App\Models\SystemSetting::valueFor('company_address') }} {{ \App\Models\SystemSetting::valueFor('company_phone') }}</small>
                    </p>

                    <p
                        class="
                            mt-0.5
                            text-[11px] text-gray-500
                            dark:text-gray-400
                            print:text-gray-600
                        ">
                        Rincomm · Internet Service Statement of Account
                    </p>

                </div>


                <div class="sm:text-right">

                    <p
                        class="
                            text-[10px] font-semibold
                            uppercase tracking-[0.08em]
                            text-gray-500
                            dark:text-gray-400
                            print:text-gray-600
                        ">
                        Invoice Number
                    </p>

                    <p
                        class="
                            mt-0.5
                            text-sm font-semibold
                            text-gray-900
                            dark:text-white
                            print:text-black
                        ">
                        {{ $invoice->invoice_number }}
                    </p>

                    <span
                        class="
                            mt-1.5 inline-flex
                            items-center gap-1.5
                            border px-2 py-0.5
                            text-xs font-medium
                            {{ $invoiceStatus['class'] }}
                            print:border-gray-400
                            print:bg-white
                            print:text-black
                        ">

                        <i
                            data-lucide="{{ $invoiceStatus['icon'] }}"
                            class="h-3 w-3 print:hidden"
                            aria-hidden="true">
                        </i>

                        {{ $invoiceStatus['label'] }}

                    </span>

                </div>

            </div>

        </header>


        {{-- Subscriber and billing metadata --}}
        <div
            class="
                grid gap-0
                border-b border-gray-200
                dark:border-neutral-800
                md:grid-cols-2
                print:grid-cols-2
                print:border-gray-300
            ">

            {{-- Subscriber --}}
            <div
                class="
                    px-4 py-3
                    sm:px-5
                    lg:py-2.5
                    md:border-r
                    md:border-gray-200
                    dark:md:border-neutral-800
                    print:border-r
                    print:border-gray-300
                ">

                <h2
                    class="
                        text-[10px] font-semibold
                        uppercase tracking-[0.08em]
                        text-gray-500
                        dark:text-gray-400
                        print:text-gray-600
                    ">
                    Bill To
                </h2>

                <p
                    class="
                        mt-1.5
                        text-sm font-semibold
                        text-gray-900
                        dark:text-white
                        print:text-black
                    ">
                    {{ $subscriberName !== ''
                        ? $subscriberName
                        : 'Subscriber' }}
                </p>

                <p
                    class="
                        mt-0.5
                        text-[11px] font-medium
                        text-gray-500
                        dark:text-gray-400
                        print:text-gray-600
                    ">
                    {{ $customer?->customer_code ?? 'No customer code' }}
                </p>


                <div
                    class="
                        mt-2 space-y-0.5
                        text-[11px] leading-4
                        text-gray-600
                        dark:text-gray-300
                        print:text-gray-700
                    ">

                    @if ($billingAddress !== '')

                    <p>
                        {{ $billingAddress }}
                    </p>

                    @endif

                    @if ($locality !== '')

                    <p>
                        {{ $locality }}
                    </p>

                    @endif

                    @if ($customer?->email)

                    <p>
                        {{ $customer->email }}
                    </p>

                    @endif

                    @if ($customer?->phone)

                    <p>
                        {{ $customer->phone }}
                    </p>

                    @endif

                </div>

            </div>


            {{-- Billing details --}}
            <div
                class="
                    px-4 py-3
                    sm:px-5
                    lg:py-2.5
                ">

                <h2
                    class="
                        text-[10px] font-semibold
                        uppercase tracking-[0.08em]
                        text-gray-500
                        dark:text-gray-400
                        print:text-gray-600
                    ">
                    Billing Details
                </h2>

                <dl
                    class="
                        mt-1.5
                        grid grid-cols-2
                        gap-x-4 gap-y-2
                        text-[11px]
                    ">

                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Billing Date
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            {{ $invoice->billing_date?->format('M d, Y')
                                ?? 'Not set' }}
                        </dd>

                    </div>


                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            {{ $invoice->status === 'paid' ? 'Original due date' : 'Due date' }}
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            {{ $invoice->due_date?->format('M d, Y')
                                ?? 'Not set' }}
                        </dd>

                    </div>


                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Service Plan
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            {{ $billedPlanName }}
                        </dd>

                    </div>


                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Speed
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            @if ($billedSpeedMbps !== null)
                            {{ number_format(
                                    (float) $billedSpeedMbps,
                                    0
                                ) }}
                            Mbps
@if ($billedSpeedFromName)
    <span class="text-xs text-gray-500 dark:text-gray-400">
    </span>
@endif
                            @else
                            Not recorded
                            @endif
                        </dd>

                    </div>


                    @if ($invoice->status === 'paid')
                    <div><dt>Disconnection notice</dt><dd class="font-medium">Closed · Paid in full</dd></div>
                    @elseif ($invoice->disconnection_notice_date)

                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Notice Date
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            {{ $invoice
                                ->disconnection_notice_date
                                ->format('M d, Y') }}
                        </dd>

                    </div>


                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Notice State
                        </dt>

                        <dd
                            class="
                                mt-0.5
                                inline-flex items-center gap-1.5
                                font-medium
                                {{ $invoice->disconnection_notice_triggered_at
                                    ? 'text-red-700 dark:text-red-300'
                                    : 'text-gray-700 dark:text-gray-200' }}
                                print:text-black
                            ">

                            @if ($invoice->disconnection_notice_triggered_at)

                            <i
                                data-lucide="circle-alert"
                                class="h-3 w-3 print:hidden"
                                aria-hidden="true">
                            </i>

                            Triggered

                            @else

                            <i
                                data-lucide="calendar-clock"
                                class="h-3 w-3 print:hidden"
                                aria-hidden="true">
                            </i>

                            Scheduled

                            @endif

                        </dd>

                    </div>

                    @endif

                </dl>


                @if (
                $invoice->disconnection_notice_date
                && $invoice->status !== 'paid'
                && ! $invoice->disconnection_notice_triggered_at
                )

                <p
                    class="
                        mt-2
                        text-[10px] leading-4
                        text-gray-500
                        dark:text-gray-400
                        print:text-gray-600
                    ">
                    The notice becomes actionable only if an outstanding
                    balance remains on the notice date.
                </p>

                @endif

            </div>

        </div>


        {{-- Invoice items --}}
        <div class="overflow-x-auto">

            <table class="w-full min-w-[640px]">

                <thead
                    class="
                        border-b border-gray-200
                        bg-gray-50
                        dark:border-neutral-800
                        dark:bg-neutral-950
                        print:border-gray-300
                        print:bg-gray-100
                    ">

                    <tr>

                        <th
                            class="
                                px-4 py-2
                                text-left
                                text-[10px] font-semibold
                                uppercase tracking-[0.08em]
                                text-gray-500
                                dark:text-gray-400
                                sm:px-5
                                print:text-gray-600
                            ">
                            Description
                        </th>

                        <th
                            class="
                                w-24
                                px-3 py-2
                                text-right
                                text-[10px] font-semibold
                                uppercase tracking-[0.08em]
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Qty
                        </th>

                        <th
                            class="
                                w-32
                                px-3 py-2
                                text-right
                                text-[10px] font-semibold
                                uppercase tracking-[0.08em]
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Unit Price
                        </th>

                        <th
                            class="
                                w-32
                                px-4 py-2
                                text-right
                                text-[10px] font-semibold
                                uppercase tracking-[0.08em]
                                text-gray-500
                                dark:text-gray-400
                                sm:px-5
                                print:text-gray-600
                            ">
                            Amount
                        </th>

                    </tr>

                </thead>


                <tbody
                    class="
                        divide-y divide-gray-100
                        dark:divide-neutral-800
                        print:divide-gray-200
                    ">

                    @forelse ($invoice->items as $item)

                    <tr>

                        <td
                            class="
                                px-4 py-2
                                text-sm text-gray-800
                                dark:text-gray-200
                                sm:px-5
                                print:text-black
                            ">
                            {{ $item->description }}
                        </td>

                        <td
                            class="
                                px-3 py-2
                                text-right
                                text-sm text-gray-600
                                dark:text-gray-300
                                print:text-gray-700
                            ">
                            {{ number_format(
                                (float) $item->quantity,
                                2
                            ) }}
                        </td>

                        <td
                            class="
                                px-3 py-2
                                text-right
                                text-sm text-gray-600
                                dark:text-gray-300
                                print:text-gray-700
                            ">
                            &#8369;{{ number_format(
                                (float) $item->unit_price,
                                2
                            ) }}
                        </td>

                        <td
                            class="
                                px-4 py-2
                                text-right
                                text-sm font-medium
                                text-gray-900
                                dark:text-white
                                sm:px-5
                                print:text-black
                            ">
                            &#8369;{{ number_format(
                                (float) $item->amount,
                                2
                            ) }}
                        </td>

                    </tr>

                    @empty

                    <tr>

                        <td
                            colspan="4"
                            class="
                                px-4 py-6
                                text-center
                                text-sm text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            No invoice line items are available.
                        </td>

                    </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- Totals --}}
        <div
            class="
                border-t border-gray-200
                px-4 py-3
                dark:border-neutral-800
                sm:px-5
                lg:py-2.5
                print:border-gray-300
            ">

            <div class="ml-auto max-w-sm">

                <dl class="space-y-1.5 text-sm">

                    <div
                        class="
                            flex items-center
                            justify-between gap-4
                        ">

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Subtotal
                        </dt>

                        <dd
                            class="
                                font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            &#8369;{{ number_format(
                                (float) $invoice->subtotal,
                                2
                            ) }}
                        </dd>

                    </div>


                    <div
                        class="
                            flex items-center
                            justify-between gap-4
                        ">

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Discount
                        </dt>

                        <dd
                            class="
                                font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            {{ (float) $invoice->discount_amount > 0 ? '-' : '' }}&#8369;{{ number_format(
                                (float) $invoice->discount_amount,
                                2
                            ) }}
                        </dd>

                    </div>


                    @if ((float) $invoice->adjustment_amount !== 0.0)

                    <div
                        class="
                            flex items-center
                            justify-between gap-4
                        ">

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Adjustment
                        </dt>

                        <dd
                            class="
                                font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            &#8369;{{ number_format(
                                (float) $invoice->adjustment_amount,
                                2
                            ) }}
                        </dd>

                    </div>

                    @endif


                    <div
                        class="
                            flex items-center
                            justify-between gap-4
                            border-t border-gray-200
                            pt-2
                            dark:border-neutral-700
                            print:border-gray-300
                        ">

                        <dt
                            class="
                                font-semibold
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            Total Amount
                        </dt>

                        <dd
                            class="
                                font-semibold
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            &#8369;{{ number_format(
                                (float) $invoice->total_amount,
                                2
                            ) }}
                        </dd>

                    </div>


                    <div
                        class="
                            flex items-center
                            justify-between gap-4
                        ">

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                                print:text-gray-600
                            ">
                            Amount Paid
                        </dt>

                        <dd
                            class="
                                font-medium
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            &#8369;{{ number_format(
                                (float) $amountPaid,
                                2
                            ) }}
                        </dd>

                    </div>


                    <div
                        class="
                            flex items-center
                            justify-between gap-4
                            border-t border-gray-200
                            pt-2
                            dark:border-neutral-700
                            print:border-gray-300
                        ">

                        <dt
                            class="
                                font-semibold
                                text-gray-900
                                dark:text-white
                                print:text-black
                            ">
                            Outstanding Balance
                        </dt>

                        <dd
                            class="
                                text-base font-bold
                                {{ (float) $outstandingBalance > 0
                                    ? 'text-[#008080] dark:text-[#5EEAD4]'
                                    : 'text-green-700 dark:text-green-300' }}
                                print:text-black
                            ">
                            &#8369;{{ number_format(
                                (float) $outstandingBalance,
                                2
                            ) }}
                        </dd>

                    </div>

                </dl>

            </div>

        </div>


        @include('shared.payment-ledger')

        {{-- Gateway payments --}}
        <section
            class="
                border-t border-gray-200
                dark:border-neutral-800
                print:border-gray-300
            ">

            <div
                class="
                    flex flex-col gap-2
                    border-b border-gray-200
                    bg-gray-50
                    px-4 py-2.5
                    dark:border-neutral-800
                    dark:bg-neutral-950
                    sm:flex-row
                    sm:items-start
                    sm:justify-between
                    sm:px-5
                    print:border-gray-300
                    print:bg-white
                ">

                <div>

                    <h2
                        class="
                            text-sm font-semibold
                            text-gray-900
                            dark:text-white
                            print:text-black
                        ">
                        Gateway Payments
                    </h2>

                    <p
                        class="
                            mt-0.5
                            text-[11px] leading-4
                            text-gray-500
                            dark:text-gray-400
                            print:text-gray-600
                        ">
                        Read-only GCash transaction activity recorded for this invoice.
                    </p>

                </div>


                <span
                    class="
                        inline-flex w-fit
                        items-center gap-1.5
                        border border-gray-200
                        bg-white
                        px-2 py-0.5
                        text-[10px] font-semibold
                        uppercase tracking-[0.08em]
                        text-gray-500
                        dark:border-neutral-700
                        dark:bg-neutral-900
                        dark:text-gray-400
                        print:border-gray-400
                        print:text-black
                    ">

                    <i
                        data-lucide="lock-keyhole"
                        class="h-3 w-3 print:hidden"
                        aria-hidden="true">
                    </i>

                    Read only

                </span>

            </div>


            @if ($gatewayPayments->isEmpty())

            <div
                class="
                    px-4 py-4
                    text-sm text-gray-500
                    dark:text-gray-400
                    sm:px-5
                    print:text-gray-600
                ">
                No GCash payment attempts have been recorded for this invoice.
            </div>

            @else

            <div class="divide-y divide-gray-200 dark:divide-neutral-800 print:divide-gray-300">

                @foreach ($gatewayPayments as $gatewayPayment)

                @php
                $gatewayStatusClasses = match ($gatewayPayment->payment_status) {
                    'completed' =>
                        'border-green-200 bg-green-50 text-green-700
                        dark:border-green-900 dark:bg-green-950/30 dark:text-green-300',

                    'failed' =>
                        'border-red-200 bg-red-50 text-red-700
                        dark:border-red-900 dark:bg-red-950/30 dark:text-red-300',

                    'cancelled' =>
                        'border-gray-200 bg-gray-50 text-gray-600
                        dark:border-neutral-700 dark:bg-neutral-800 dark:text-gray-300',

                    default =>
                        'border-amber-200 bg-amber-50 text-amber-700
                        dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-300',
                };

                $gatewayConfirmation = match ($gatewayPayment->payment_status) {
                    'completed' =>
                        $gatewayPayment->paid_at?->format('M d, Y h:i A')
                        ?? 'Confirmed',

                    'failed' =>
                        'Payment failed',

                    'cancelled' =>
                        'Payment cancelled',

                    default =>
                        'Awaiting provider confirmation',
                };
                @endphp

                <div class="px-4 py-3 sm:px-5">

                    <div
                        class="
                            grid gap-x-5 gap-y-3
                            sm:grid-cols-2
                            lg:grid-cols-4
                        ">

                        <div>

                            <p
                                class="
                                    text-[10px] font-semibold
                                    uppercase tracking-[0.08em]
                                    text-gray-500
                                    dark:text-gray-400
                                    print:text-gray-600
                                ">
                                Method
                            </p>

                            <p
                                class="
                                    mt-0.5
                                    text-sm font-semibold
                                    text-gray-900
                                    dark:text-white
                                    print:text-black
                                ">
                                GCash
                            </p>

                        </div>


                        <div>

                            <p
                                class="
                                    text-[10px] font-semibold
                                    uppercase tracking-[0.08em]
                                    text-gray-500
                                    dark:text-gray-400
                                    print:text-gray-600
                                ">
                                Status
                            </p>

                            <span
                                class="
                                    mt-1 inline-flex
                                    border px-2 py-0.5
                                    text-[11px] font-semibold
                                    {{ $gatewayStatusClasses }}
                                    print:border-gray-400
                                    print:bg-white
                                    print:text-black
                                ">
                                {{ str($gatewayPayment->payment_status)->title() }}
                            </span>

                        </div>


                        <div>

                            <p
                                class="
                                    text-[10px] font-semibold
                                    uppercase tracking-[0.08em]
                                    text-gray-500
                                    dark:text-gray-400
                                    print:text-gray-600
                                ">
                                Amount
                            </p>

                            <p
                                class="
                                    mt-0.5
                                    text-sm font-semibold
                                    text-gray-900
                                    dark:text-white
                                    print:text-black
                                ">
                                &#8369;{{ number_format(
                                    (float) $gatewayPayment->amount,
                                    2
                                ) }}
                            </p>

                        </div>


                        <div>

                            <p
                                class="
                                    text-[10px] font-semibold
                                    uppercase tracking-[0.08em]
                                    text-gray-500
                                    dark:text-gray-400
                                    print:text-gray-600
                                ">
                                Started
                            </p>

                            <p
                                class="
                                    mt-0.5
                                    text-sm font-medium
                                    text-gray-900
                                    dark:text-white
                                    print:text-black
                                ">
                                {{ $gatewayPayment
                                    ->created_at
                                    ?->format('M d, Y h:i A')
                                    ?? 'Unavailable' }}
                            </p>

                        </div>

                    </div>


                    <div
                        class="
                            mt-3
                            grid gap-x-5 gap-y-3
                            border-t border-gray-100
                            pt-3
                            dark:border-neutral-800
                            sm:grid-cols-2
                            lg:grid-cols-4
                            print:border-gray-300
                        ">

                        <div class="min-w-0">

                            <p
                                class="
                                    text-[10px] font-semibold
                                    uppercase tracking-[0.08em]
                                    text-gray-500
                                    dark:text-gray-400
                                    print:text-gray-600
                                ">
                                Payment Reference
                            </p>

                            <p
                                class="
                                    mt-0.5
                                    break-all
                                    text-[11px] font-medium
                                    text-gray-900
                                    dark:text-white
                                    print:text-black
                                ">
                                {{ $gatewayPayment->payment_reference }}
                            </p>

                        </div>


                        <div class="min-w-0">

                            <p
                                class="
                                    text-[10px] font-semibold
                                    uppercase tracking-[0.08em]
                                    text-gray-500
                                    dark:text-gray-400
                                    print:text-gray-600
                                ">
                                Gateway Intent
                            </p>

                            <p
                                class="
                                    mt-0.5
                                    break-all
                                    text-[11px] font-medium
                                    text-gray-900
                                    dark:text-white
                                    print:text-black
                                ">
                                {{ $gatewayPayment->gateway_reference
                                    ?: 'Not assigned' }}
                            </p>

                        </div>


                        <div class="min-w-0">

                            <p
                                class="
                                    text-[10px] font-semibold
                                    uppercase tracking-[0.08em]
                                    text-gray-500
                                    dark:text-gray-400
                                    print:text-gray-600
                                ">
                                Provider Payment
                            </p>

                            <p
                                class="
                                    mt-0.5
                                    break-all
                                    text-[11px] font-medium
                                    text-gray-900
                                    dark:text-white
                                    print:text-black
                                ">
                                {{ $gatewayPayment->gateway_payment_reference
                                    ?: 'Not available' }}
                            </p>

                        </div>


                        <div class="min-w-0">

                            <p
                                class="
                                    text-[10px] font-semibold
                                    uppercase tracking-[0.08em]
                                    text-gray-500
                                    dark:text-gray-400
                                    print:text-gray-600
                                ">
                                Confirmation
                            </p>

                            <p
                                class="
                                    mt-0.5
                                    text-[11px] font-medium
                                    text-gray-700
                                    dark:text-gray-300
                                    print:text-black
                                ">
                                {{ $gatewayConfirmation }}
                            </p>

                        </div>

                    </div>

                </div>

                @endforeach

            </div>

            @endif

        </section>


        {{-- Formal disconnection notice --}}
        @if ($invoice->status !== 'paid' && $invoice->disconnection_notice_triggered_at)

        <section
            class="
                border-t border-gray-300
                px-4 py-3
                dark:border-neutral-700
                sm:px-5
                print:border-gray-400
            ">

            <div
                class="
                    flex flex-col gap-2
                    sm:flex-row
                    sm:items-start
                    sm:justify-between
                ">

                <div>

                    <p
                        class="
                            text-[10px] font-semibold
                            uppercase tracking-[0.12em]
                            text-gray-500
                            dark:text-gray-400
                            print:text-gray-600
                        ">
                        Account Notice
                    </p>

                    <h2
                        class="
                            mt-0.5
                            text-sm font-bold
                            tracking-tight
                            text-gray-900
                            dark:text-white
                            print:text-black
                        ">
                        Disconnection Notice
                    </h2>

                </div>


                <span
                    class="
                        inline-flex w-fit
                        items-center gap-1.5
                        border border-red-200
                        bg-red-50
                        px-2 py-0.5
                        text-[11px] font-semibold
                        text-red-700
                        dark:border-red-900
                        dark:bg-red-950/30
                        dark:text-red-300
                        print:border-gray-400
                        print:bg-white
                        print:text-black
                    ">

                    <i
                        data-lucide="circle-alert"
                        class="h-3 w-3 print:hidden"
                        aria-hidden="true">
                    </i>

                    Triggered

                </span>

            </div>


            <dl
                class="
                    mt-2
                    grid gap-x-6 gap-y-1.5
                    text-[11px]
                    sm:grid-cols-4
                ">

                <div>

                    <dt
                        class="
                            text-gray-500
                            dark:text-gray-400
                            print:text-gray-600
                        ">
                        Account
                    </dt>

                    <dd
                        class="
                            mt-0.5 font-medium
                            text-gray-900
                            dark:text-white
                            print:text-black
                        ">
                        {{ $customer?->customer_code ?? 'Unavailable' }}
                    </dd>

                </div>


                <div>

                    <dt
                        class="
                            text-gray-500
                            dark:text-gray-400
                            print:text-gray-600
                        ">
                        Invoice
                    </dt>

                    <dd
                        class="
                            mt-0.5 font-medium
                            text-gray-900
                            dark:text-white
                            print:text-black
                        ">
                        {{ $invoice->invoice_number }}
                    </dd>

                </div>


                <div>

                    <dt
                        class="
                            text-gray-500
                            dark:text-gray-400
                            print:text-gray-600
                        ">
                        Notice Date
                    </dt>

                    <dd
                        class="
                            mt-0.5 font-medium
                            text-gray-900
                            dark:text-white
                            print:text-black
                        ">
                        {{ $invoice
                            ->disconnection_notice_date
                            ?->format('M d, Y')
                            ?? 'Not set' }}
                    </dd>

                </div>


                <div>

                    <dt
                        class="
                            text-gray-500
                            dark:text-gray-400
                            print:text-gray-600
                        ">
                        Triggered On
                    </dt>

                    <dd
                        class="
                            mt-0.5 font-medium
                            text-gray-900
                            dark:text-white
                            print:text-black
                        ">
                        {{ $invoice
                            ->disconnection_notice_triggered_at
                            ->format('M d, Y') }}
                    </dd>

                </div>

            </dl>


            <p
                class="
                    mt-2
                    max-w-4xl
                    text-[11px] leading-4
                    text-gray-600
                    dark:text-gray-300
                    print:text-gray-700
                ">
                This notice was generated because an outstanding balance
                remained when the configured notice date was reached.
                If payment has already been completed, refer to the current
                invoice status and official payment record. Service
                disconnection, when required, is processed through the
                applicable service workflow.
            </p>

        </section>

        @endif


        {{-- Remarks --}}
        @if ($invoice->remarks)

        <footer
            class="
                border-t border-gray-200
                bg-gray-50
                px-4 py-2.5
                text-[11px] text-gray-600
                dark:border-neutral-800
                dark:bg-neutral-950
                dark:text-gray-400
                sm:px-5
                print:border-gray-300
                print:bg-white
                print:text-gray-700
            ">

            <span class="font-semibold">
                Remarks:
            </span>

            {{ $invoice->remarks }}

        </footer>

        @endif

    </section>

</div>


@if ($canRecordCashPayment || $cashPaymentHasErrors)

<div
    id="cash-payment-modal"
    class="
        fixed inset-0 z-[95]
        hidden
        items-center justify-center
        p-3
        sm:p-4
        print:hidden
    "
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="cash-payment-modal-title">

    <div
        data-cash-payment-overlay
        class="
            absolute inset-0
            bg-slate-950/60
            backdrop-blur-[1px]
        ">
    </div>


    <div
        class="
            relative z-10
            w-full max-w-lg
            overflow-hidden
            border border-gray-200
            bg-white
            shadow-2xl
            dark:border-neutral-700
            dark:bg-neutral-900
        ">

        <div
            class="
                flex items-start justify-between gap-4
                border-b border-gray-200
                px-4 py-3
                dark:border-neutral-800
            ">

            <div class="min-w-0">

                <p
                    class="
                        text-[10px] font-semibold
                        uppercase tracking-[0.1em]
                        text-[#008080]
                        dark:text-[#5EEAD4]
                    ">
                    Cashier Transaction
                </p>

                <h2
                    id="cash-payment-modal-title"
                    class="
                        mt-0.5
                        text-base font-semibold
                        text-gray-900
                        dark:text-white
                    ">
                    Record Cash Payment
                </h2>

                <p
                    class="
                        mt-1
                        text-xs leading-4
                        text-gray-500
                        dark:text-gray-400
                    ">
                    Confirm the invoice and amount before recording received
                    cash. This action creates a completed payment record.
                </p>

            </div>


            <button
                type="button"
                data-cash-payment-close
                aria-label="Close cash payment form"
                class="
                    inline-flex h-8 w-8 shrink-0
                    items-center justify-center
                    text-gray-500
                    transition
                    hover:bg-gray-100
                    hover:text-gray-900
                    dark:text-gray-400
                    dark:hover:bg-neutral-800
                    dark:hover:text-white
                ">

                <i
                    data-lucide="x"
                    class="h-4 w-4"
                    aria-hidden="true">
                </i>

            </button>

        </div>


        <form
            method="POST"
            action="{{ route(
                'admin.invoices.cash-payments.store',
                $invoice
            ) }}"
            data-lock-submit>

            @csrf

            <input
                type="hidden"
                name="payment_token"
                value="{{ $activePaymentToken }}">


            <div class="space-y-4 px-4 py-4">

                @if ($errors->has('payment'))

                <div
                    class="
                        border border-red-200
                        bg-red-50
                        px-3 py-2
                        text-xs text-red-700
                        dark:border-red-900
                        dark:bg-red-950/30
                        dark:text-red-300
                    ">
                    {{ $errors->first('payment') }}
                </div>

                @endif


                @if ($errors->has('payment_token'))

                <div
                    class="
                        border border-red-200
                        bg-red-50
                        px-3 py-2
                        text-xs text-red-700
                        dark:border-red-900
                        dark:bg-red-950/30
                        dark:text-red-300
                    ">
                    {{ $errors->first('payment_token') }}
                </div>

                @endif


                <dl
                    class="
                        grid grid-cols-2 gap-3
                        border border-gray-200
                        bg-gray-50
                        p-3
                        text-xs
                        dark:border-neutral-700
                        dark:bg-neutral-950
                    ">

                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                            ">
                            Subscriber
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-semibold
                                text-gray-900
                                dark:text-white
                            ">
                            {{ $subscriberName !== ''
                                ? $subscriberName
                                : 'Subscriber' }}
                        </dd>

                    </div>


                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                            ">
                            Invoice
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-semibold
                                text-gray-900
                                dark:text-white
                            ">
                            {{ $invoice->invoice_number }}
                        </dd>

                    </div>


                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                            ">
                            Payment Method
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-semibold
                                text-gray-900
                                dark:text-white
                            ">
                            Cash
                        </dd>

                    </div>


                    <div>

                        <dt
                            class="
                                text-gray-500
                                dark:text-gray-400
                            ">
                            Outstanding Balance
                        </dt>

                        <dd
                            class="
                                mt-0.5 font-semibold
                                text-[#008080]
                                dark:text-[#5EEAD4]
                            ">
                            &#8369;{{ number_format(
                                (float) $outstandingBalance,
                                2
                            ) }}
                        </dd>

                    </div>

                </dl>


                <div>

                    <label
                        for="cash-payment-amount"
                        class="
                            block text-xs font-semibold
                            text-gray-700
                            dark:text-gray-200
                        ">
                        Payment Amount
                    </label>

                    <div class="relative mt-1">

                        <span
                            class="
                                pointer-events-none
                                absolute inset-y-0 left-0
                                flex items-center
                                pl-3
                                text-sm text-gray-500
                                dark:text-gray-400
                            ">
                            &#8369;
                        </span>

                        <input
                            id="cash-payment-amount"
                            name="amount"
                            type="text"
                            inputmode="decimal"
                            autocomplete="off"
                            value="{{ old('amount') }}"
                            placeholder="0.00"
                            class="
                                block w-full
                                border
                                {{ $errors->has('amount')
                                    ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20'
                                    : 'border-gray-300 focus:border-[#008080] focus:ring-[#008080]/20' }}
                                bg-white
                                py-2 pl-8 pr-3
                                text-sm
                                text-gray-900
                                outline-none
                                transition
                                focus:ring-2
                                dark:border-neutral-700
                                dark:bg-neutral-950
                                dark:text-white
                            ">

                    </div>

                    <p
                        class="
                            mt-1
                            text-[11px]
                            text-gray-500
                            dark:text-gray-400
                        ">
                        Partial payments are allowed. The amount cannot exceed
                        the current outstanding balance.
                    </p>

                    @error('amount')

                    <p
                        class="
                            mt-1
                            text-xs font-medium
                            text-red-600
                            dark:text-red-400
                        ">
                        {{ $message }}
                    </p>

                    @enderror

                </div>


                <div>

                    <label
                        for="cash-payment-remarks"
                        class="
                            block text-xs font-semibold
                            text-gray-700
                            dark:text-gray-200
                        ">
                        Remarks
                        <span
                            class="
                                font-normal
                                text-gray-400
                                dark:text-gray-500
                            ">
                            (optional)
                        </span>
                    </label>

                    <textarea
                        id="cash-payment-remarks"
                        name="remarks"
                        rows="3"
                        maxlength="1000"
                        class="
                            mt-1 block w-full
                            border
                            {{ $errors->has('remarks')
                                ? 'border-red-400 focus:border-red-500 focus:ring-red-500/20'
                                : 'border-gray-300 focus:border-[#008080] focus:ring-[#008080]/20' }}
                            bg-white
                            px-3 py-2
                            text-sm
                            text-gray-900
                            outline-none
                            transition
                            focus:ring-2
                            dark:border-neutral-700
                            dark:bg-neutral-950
                            dark:text-white
                        "
                        placeholder="Optional cashier note">{{ old('remarks') }}</textarea>

                    @error('remarks')

                    <p
                        class="
                            mt-1
                            text-xs font-medium
                            text-red-600
                            dark:text-red-400
                        ">
                        {{ $message }}
                    </p>

                    @enderror

                </div>


                <div
                    class="
                        border border-amber-200
                        bg-amber-50
                        px-3 py-2
                        text-[11px] leading-4
                        text-amber-800
                        dark:border-amber-900
                        dark:bg-amber-950/30
                        dark:text-amber-200
                    ">

                    <span class="font-semibold">
                        Confirmation:
                    </span>

                    Verify that physical cash has been received before
                    submitting. The invoice balance and status will be
                    recalculated immediately.

                </div>

            </div>


            <div
                class="
                    flex flex-col-reverse gap-2
                    border-t border-gray-200
                    bg-gray-50
                    px-4 py-3
                    dark:border-neutral-800
                    dark:bg-neutral-950
                    sm:flex-row
                    sm:justify-end
                ">

                <button
                    type="button"
                    data-cash-payment-close
                    class="
                        inline-flex min-h-9
                        items-center justify-center
                        border border-gray-300
                        bg-white
                        px-3 py-1.5
                        text-xs font-semibold
                        text-gray-700
                        transition
                        hover:bg-gray-100
                        focus:outline-none
                        focus:ring-2
                        focus:ring-gray-400/20
                        dark:border-neutral-700
                        dark:bg-neutral-900
                        dark:text-gray-200
                        dark:hover:bg-neutral-800
                    ">
                    Cancel
                </button>


                <button
                    type="submit"
                    class="
                        inline-flex min-h-9
                        items-center justify-center
                        gap-2
                        border border-[#008080]
                        bg-[#008080]
                        px-3 py-1.5
                        text-xs font-semibold
                        text-white
                        transition
                        hover:bg-[#006f6f]
                        focus:outline-none
                        focus:ring-2
                        focus:ring-[#008080]/25
                        disabled:cursor-not-allowed
                        disabled:opacity-60
                    ">

                    <i
                        data-lucide="circle-check"
                        class="h-3.5 w-3.5"
                        aria-hidden="true">
                    </i>

                    Record Cash Payment

                </button>

            </div>

        </form>

    </div>

</div>

@endif


<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById(
            'cash-payment-modal'
        );

        if (!modal) {
            return;
        }

        const openButtons = [
            ...document.querySelectorAll(
                '[data-cash-payment-open]'
            ),
        ];

        const closeButtons = [
            ...document.querySelectorAll(
                '[data-cash-payment-close]'
            ),
        ];

        const overlay = document.querySelector(
            '[data-cash-payment-overlay]'
        );

        const amountInput = document.getElementById(
            'cash-payment-amount'
        );


        const openModal = () => {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.setAttribute(
                'aria-hidden',
                'false'
            );

            document.body.classList.add(
                'overflow-hidden'
            );

            window.setTimeout(() => {
                amountInput?.focus();
            }, 0);
        };


        const closeModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            modal.setAttribute(
                'aria-hidden',
                'true'
            );

            document.body.classList.remove(
                'overflow-hidden'
            );
        };


        openButtons.forEach((button) => {
            button.addEventListener(
                'click',
                openModal
            );
        });


        closeButtons.forEach((button) => {
            button.addEventListener(
                'click',
                closeModal
            );
        });


        overlay?.addEventListener(
            'click',
            closeModal
        );


        document.addEventListener(
            'keydown',
            (event) => {
                if (
                    event.key === 'Escape'
                    && modal.getAttribute(
                        'aria-hidden'
                    ) === 'false'
                ) {
                    event.preventDefault();
                    closeModal();
                }
            }
        );


        @if ($cashPaymentHasErrors)
        openModal();
        @endif
    });
</script>

@include('operations.invoice-adjustment')
    {{-- Feature 4: staff payment proof review. Never approve solely from a screenshot. --}}
    <section class="mb-4 rounded-lg border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900 print:hidden" aria-label="Payment proof review">
        <h2 class="text-sm font-semibold text-neutral-900 dark:text-white">Payment proof review</h2>
        <p class="mt-1 text-xs text-neutral-600 dark:text-neutral-400">Approve only after independently confirming the transfer in Rincomm's actual receiving account. Approval records a completed payment, updates the invoice, and issues a receipt. Do not approve a screenshot alone.</p>
        @if ($errors->has('review'))
            <p role="alert" class="mt-2 text-sm text-red-700 dark:text-red-300">{{ $errors->first('review') }}</p>
        @endif
        @if ($paymentProofSubmissions->isEmpty())
            <p class="mt-3 text-xs text-neutral-500">No payment proofs submitted for this invoice.</p>
        @else
            <div class="mt-3 space-y-3">
                @foreach ($paymentProofSubmissions as $proofSubmission)
                    <div class="rounded-md border border-neutral-200 p-3 dark:border-neutral-700">
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <strong>{{ strtoupper(str_replace('_', ' ', $proofSubmission->payment_method)) }}</strong>
                            <span>PHP {{ number_format((float) $proofSubmission->amount, 2) }}</span>
                            <span>Reference: {{ $proofSubmission->transaction_reference }}</span>
                            <span>Status: {{ ucfirst($proofSubmission->status) }}</span>
                            <a class="font-semibold text-teal-700 underline dark:text-teal-300" href="{{ route('admin.invoices.payment-proofs.download', [$invoice, $proofSubmission]) }}">Download private proof</a>
                        </div>
                        @if ($proofSubmission->status === 'pending')
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <form method="POST" action="{{ route('admin.invoices.payment-proofs.review', [$invoice, $proofSubmission]) }}" class="space-y-2 rounded-md border border-teal-200 p-3 dark:border-teal-900">
                                    @csrf
                                    <input type="hidden" name="decision" value="approve">
                                    <label class="block text-xs font-medium" for="proof-approve-note-{{ $proofSubmission->id }}">Independent verification details (minimum 10 characters)</label>
                                    <textarea id="proof-approve-note-{{ $proofSubmission->id }}" name="review_notes" required minlength="10" maxlength="1000" rows="2" class="w-full rounded-md border border-neutral-300 bg-white p-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-white" placeholder="e.g. Confirmed in bank transaction ledger"></textarea>
                                    <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="confirmed_received" value="1" required><span>I independently verified that Rincomm received these funds.</span></label>
                                    <button type="submit" class="rounded-md bg-teal-700 px-3 py-2 text-xs font-semibold text-white hover:bg-teal-800">Approve verified payment</button>
                                </form>
                                <form method="POST" action="{{ route('admin.invoices.payment-proofs.review', [$invoice, $proofSubmission]) }}" class="space-y-2 rounded-md border border-red-200 p-3 dark:border-red-900">
                                    @csrf
                                    <input type="hidden" name="decision" value="reject">
                                    <label class="block text-xs font-medium" for="proof-reject-note-{{ $proofSubmission->id }}">Reason for rejection (minimum 10 characters)</label>
                                    <textarea id="proof-reject-note-{{ $proofSubmission->id }}" name="review_notes" required minlength="10" maxlength="1000" rows="2" class="w-full rounded-md border border-neutral-300 bg-white p-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-white" placeholder="e.g. No matching transfer was received"></textarea>
                                    <button type="submit" class="rounded-md border border-red-500 px-3 py-2 text-xs font-semibold text-red-700 dark:text-red-300">Reject proof</button>
                                </form>
                            </div>
                        @else
                            <p class="mt-2 text-xs text-neutral-500">Reviewed {{ $proofSubmission->reviewed_at?->format('Y-m-d H:i') ?? '' }}. Notes: {{ $proofSubmission->review_notes ?? 'N/A' }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>


@endsection
