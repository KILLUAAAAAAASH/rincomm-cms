@extends('layouts.app')
@section('title', 'Administrator Email Settings')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 sm:py-8">
    <nav aria-label="Breadcrumb" class="mb-4 text-sm text-neutral-500 dark:text-neutral-400">Users &rarr; My Admin Email</nav>
    <h1 class="text-2xl font-semibold">Administrator email settings</h1>
    <p class="mt-2 text-sm text-neutral-600 dark:text-neutral-300">Change the login address for your own administrator account. We verify the new inbox before making the change.</p>

    @if(session('success'))
    <div role="status" class="mt-5 border border-teal-300 bg-teal-50 px-4 py-3 text-sm text-teal-900 dark:border-teal-800 dark:bg-teal-950/30 dark:text-teal-100">{{ session('success') }}</div>
    @endif

    <section class="mt-6 border border-neutral-200 bg-white p-5 dark:border-neutral-800 dark:bg-neutral-900 sm:p-6" aria-labelledby="change-email-heading">
        <h2 id="change-email-heading" class="text-lg font-semibold">Request a new login email</h2>
        <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">You must know your current password and have access to the new email inbox. The current email stays active until confirmation.</p>
        <dl class="mt-4"><dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Current login email</dt><dd class="mt-1 break-all font-medium">{{ $admin->email }}</dd></dl>

        @if($pending)
        <div role="status" class="mt-5 border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-100">
            <strong>Pending verification:</strong> {{ $pending->requested_email }}<br>
            Expires: {{ \Illuminate\Support\Carbon::parse($pending->expires_at)->format('M j, Y g:i A') }}.
            You may submit another request to replace it.
        </div>
        @endif

        <form action="{{ route('admin.email-change.request') }}" method="POST" class="mt-6 space-y-5" data-lock-submit>
            @csrf
            <div>
                <label for="new_email" class="mb-2 block text-sm font-medium">New administrator login email <span class="text-red-600">*</span></label>
                <input id="new_email" name="new_email" type="email" inputmode="email" autocomplete="email" required maxlength="255" value="{{ old('new_email') }}" aria-describedby="email-change-help email-change-error" @error('new_email') aria-invalid="true" @enderror class="min-h-11 w-full border bg-white px-3 py-2.5 text-base outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20 dark:bg-neutral-950 dark:text-neutral-100 @error('new_email') border-red-500 ring-2 ring-red-500/20 @else border-neutral-300 dark:border-neutral-700 @enderror">
                <p id="email-change-help" class="mt-2 text-xs text-neutral-600 dark:text-neutral-400">We'll email a one-time verification link to this address.</p>
                @error('new_email')<p id="email-change-error" role="alert" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="current_password" class="mb-2 block text-sm font-medium">Current password <span class="text-red-600">*</span></label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required aria-describedby="email-password-error" @error('current_password') aria-invalid="true" @enderror class="min-h-11 w-full border bg-white px-3 py-2.5 text-base outline-none focus:border-teal-700 focus:ring-2 focus:ring-teal-700/20 dark:bg-neutral-950 dark:text-neutral-100 @error('current_password') border-red-500 ring-2 ring-red-500/20 @else border-neutral-300 dark:border-neutral-700 @enderror">
                @error('current_password')<p id="email-password-error" role="alert" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="min-h-11 bg-[#008080] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#006666] focus:outline-none focus:ring-2 focus:ring-teal-700">Send verification email</button>
                <span class="text-xs text-neutral-600 dark:text-neutral-400">Only your own admin account can be changed here.</span>
            </div>
        </form>
    </section>
</div>
@endsection
