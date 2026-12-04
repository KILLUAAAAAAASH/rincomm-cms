@extends('layouts.customer')

@section('title', 'Overview - Rincomm Customer Portal')

@section('page-title', 'Overview')

@section('content')

    @php
        $hasInvoice = $latestInvoice !== null && $latestInvoiceBalance !== null;

        $hasOutstandingBalance = $hasInvoice
            && $latestInvoiceBalance['balance_cents'] > 0;

        $invoiceStatusLabel = $hasInvoice
            ? str($latestInvoice->status)->replace('_', ' ')->title()
            : null;

        $subscriptionStatusLabel = $subscription !== null
            ? str($subscription->status)->replace('_', ' ')->title()
            : null;
    @endphp


    @if (session('success'))

        <div
            role="status"
            aria-live="polite"
            class="
                mb-5 flex items-start gap-3
                rounded-md
                border border-emerald-200
                bg-emerald-50
                px-4 py-3
                text-sm text-emerald-800
                dark:border-emerald-900
                dark:bg-emerald-950/30
                dark:text-emerald-300
            ">

            <i
                data-lucide="circle-check"
                class="mt-0.5 h-4 w-4 shrink-0"
                aria-hidden="true">
            </i>

            <span>{{ session('success') }}</span>

        </div>

    @endif


    @if (session('error'))

        <div
            role="alert"
            aria-live="assertive"
            class="
                mb-5 flex items-start gap-3
                rounded-md
                border border-red-200
                bg-red-50
                px-4 py-3
                text-sm text-red-800
                dark:border-red-900
                dark:bg-red-950/30
                dark:text-red-300
            ">

            <i
                data-lucide="triangle-alert"
                class="mt-0.5 h-4 w-4 shrink-0"
                aria-hidden="true">
            </i>

            <span>{{ session('error') }}</span>

        </div>

    @endif


    <div class="mb-6">

        <h1 class="text-2xl font-semibold">Customer dashboard</h1>
        @if($customer === null)
            <p class="mt-2">Complete your service application to start your Rincomm subscription.</p>
        @endif


    </div>


    @if ($customer === null)

        <section
            class="
                max-w-3xl overflow-hidden rounded-md
                border border-neutral-200
                bg-white
                dark:border-neutral-800
                dark:bg-neutral-900
            ">

            <div
                class="
                    flex items-start gap-4
                    border-b border-neutral-200
                    px-5 py-5
                    dark:border-neutral-800
                ">

                <div
                    class="
                        flex h-10 w-10 shrink-0
                        items-center justify-center
                        rounded-md
                        bg-[#008080]/10
                        text-[#008080]
                        dark:bg-[#008080]/20
                        dark:text-[#5EEAD4]
                    ">

                    <i
                        data-lucide="user-check"
                        class="h-5 w-5"
                        aria-hidden="true">
                    </i>

                </div>

                <div>

                    <h3 class="text-base font-semibold">
                        Subscriber Profile Pending
                    </h3>

                    <p class="mt-1 max-w-xl text-sm leading-6 text-neutral-500 dark:text-neutral-400">
                        Your portal account is active, but no approved subscriber service is linked to it yet.
                    </p>

                </div>

            </div>


            <div class="px-5 py-5">

                <p class="max-w-2xl text-sm leading-6 text-neutral-600 dark:text-neutral-300">
                    Submit your service application first. Subscription and billing information will appear here after the application is approved and your service progresses through the installation process.
                </p>

                <a
                    href="{{ route('customer.application.create') }}"
                    class="
                        mt-5 inline-flex min-h-10
                        items-center gap-2
                        rounded-md
                        bg-[#008080]
                        px-4 py-2
                        text-sm font-semibold
                        text-white
                        transition
                        hover:bg-[#006666]
                        focus:outline-none
                        focus:ring-2
                        focus:ring-[#008080]/30
                        focus:ring-offset-2
                        dark:focus:ring-offset-neutral-900
                    ">

                    <i
                        data-lucide="clipboard-list"
                        class="h-4 w-4"
                        aria-hidden="true">
                    </i>

                    Service Application

                </a>

            </div>

        </section>

    @else
        <div class="rin-workspace">
            <section class="rin-card rin-balance">
                <div>
                    <p class="rin-muted">{{ $hasOutstandingBalance ? 'Amount due' : ($hasInvoice ? 'Outstanding balance' : 'Billing') }}</p>
                    @if($hasInvoice)
                        <strong>₱{{ number_format((float) $latestInvoiceBalance['balance_amount'], 2) }}</strong>
                        @if($hasOutstandingBalance && $latestInvoice->due_date)
                            <p>Due {{ $latestInvoice->due_date->format('M j, Y') }}</p>
                        @endif
                    @else
                        <h2>No bill issued yet</h2>
                    @endif
                </div>
                <a class="rin-primary" href="{{ $hasInvoice ? route('customer.billing.show', $latestInvoice) : route('customer.billing.index') }}">{{ $hasInvoice ? 'View bill' : 'View billing' }}</a>
            </section>
            <div class="rin-pair">
                <section class="rin-card">
                    <h2>Connection status</h2>
                    @include('customer.partials.live-connection')
                </section>
                <section class="rin-card">
                    <h2>Your plan</h2>
                    <p class="rin-value">{{ $subscription?->servicePlan?->name ?? 'No active plan' }}</p>
                    @if($subscription?->servicePlan)
                        <p class="rin-muted">{{ $subscription->servicePlan->speed_mbps }} Mbps</p>
                    @endif
                    <a href="{{ route('customer.plan-changes.index') }}">Manage plan</a>
                </section>
            </div>
            <section class="rin-card">
                <h2>Account details</h2>
                <dl class="rin-facts">
                    <div><dt>Account number</dt><dd>{{ $customer->customer_code }}</dd></div>
                    <div><dt>Service address</dt><dd>{{ $customer->address ?: 'Not recorded' }}</dd></div>
                    <div><dt>Subscription status</dt><dd>{{ $subscriptionStatusLabel ?? 'Unavailable' }}</dd></div>
                </dl>
                <a href="{{ route('profile.edit') }}">Manage account</a>
            </section>
        </div>
    @endif

@endsection
