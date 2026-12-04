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

        $serviceAddress = implode(', ', array_filter([
            trim($customer?->installation_address ?? '') ?: trim($customer?->address ?? ''),
            trim($customer?->city ?? ''),
            trim($customer?->province ?? ''),
            trim($customer?->postal_code ?? ''),
        ], static fn ($part) => $part !== ''));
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
        <div class="customer-overview">
            <section class="customer-overview__bill" aria-labelledby="latest-bill">
                <div>
                    <h2 id="latest-bill">Latest bill</h2>
                    @if ($hasInvoice)
                        <p>{{ $latestInvoice->invoice_number }} &middot; {{ $invoiceStatusLabel }}</p>
                        <p class="customer-overview__amount">₱{{ number_format((float) $latestInvoiceBalance['balance_amount'], 2) }}</p>
                        <p>{{ $hasOutstandingBalance ? 'Amount due' : 'Remaining balance' }}
                            @if ($hasOutstandingBalance && $latestInvoice->due_date)
                                &middot; Due {{ $latestInvoice->due_date->format('M j, Y') }}
                            @endif
                        </p>
                    @else
                        <p>No bill issued yet.</p>
                    @endif
                </div>
                <div class="customer-overview__bill-links">
                    @if ($hasInvoice)
                        <a class="customer-overview__button" href="{{ route('customer.billing.show', $latestInvoice) }}">View bill</a>
                    @endif
                    <a href="{{ route('customer.billing.index') }}">Billing &amp; Invoices</a>
                </div>
            </section>

            <div class="customer-overview__grid">
                <section class="customer-overview__card" aria-labelledby="connection-heading">
                    <h2 id="connection-heading"><i data-lucide="activity" aria-hidden="true"></i>Service Status</h2>
                    @include('customer.partials.live-connection')
                </section>
                <section class="customer-overview__card" aria-labelledby="plan-heading">
                    <h2 id="plan-heading"><i data-lucide="gauge" aria-hidden="true"></i>Your plan</h2>
                    <p class="customer-overview__plan">{{ $subscription?->servicePlan?->name ?? 'No plan on file' }}</p>
                    @if ($subscription?->servicePlan)
                        <p class="customer-overview__muted">
                            {{ rtrim(rtrim(number_format((float) $subscription->servicePlan->speed_mbps, 2), '0'), '.') }} Mbps
                            &middot; ₱{{ number_format((float) $subscription->servicePlan->monthly_fee, 2) }}/month plan rate
                        </p>
                    @endif
                    <a class="customer-overview__link" href="{{ route('customer.plan-changes.index') }}">Manage plan</a>
                </section>
            </div>

            <section class="customer-overview__card" aria-labelledby="account-heading">
                <h2 id="account-heading"><i data-lucide="user-round" aria-hidden="true"></i>Account details</h2>
                <dl class="customer-overview__facts">
                    <div><dt>Account number</dt><dd>{{ $customer->customer_code }}</dd></div>
                    <div><dt>Service address</dt><dd>{{ $serviceAddress !== '' ? $serviceAddress : 'Not recorded' }}</dd></div>
                    <div><dt>Subscription status</dt><dd>{{ $subscriptionStatusLabel ?? 'Unavailable' }}</dd></div>
                </dl>
                <a class="customer-overview__link" href="{{ route('profile.edit') }}">Manage account</a>
            </section>
        </div>
    @endif

@endsection
