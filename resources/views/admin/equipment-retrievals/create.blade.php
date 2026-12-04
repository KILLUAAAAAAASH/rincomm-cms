@extends('layouts.app')

@section('title', 'Record Equipment Retrieval | Rincomm CMS')
@section('page-title', 'Record Equipment Retrieval')

@section('content')
<div class="mx-auto max-w-5xl space-y-4">
    <div>
        <a href="{{ route('admin.equipment-retrievals.index') }}" class="text-sm font-medium text-[#008080] hover:underline dark:text-teal-300">← Equipment Retrieval</a>
        <h1 class="mt-2 text-xl font-semibold">Record Physical Equipment Retrieval</h1>
        <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-400">Log a device only after Rincomm has physically received it. A disconnection or completed Job Order alone does not prove retrieval.</p>
    </div>

    <section class="border border-neutral-200 bg-white p-4 dark:border-neutral-800 dark:bg-neutral-900">
        <h2 class="mb-3 text-sm font-semibold">1. Choose the active equipment assignment</h2>
        <form method="GET" action="{{ route('admin.equipment-retrievals.create') }}" role="search" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[240px] flex-1">
                <label for="search" class="mb-1 block text-xs font-semibold">Subscriber name or code, asset tag, serial</label>
                <input type="search" id="search" name="search" maxlength="120" value="{{ $filters['search'] ?? '' }}" placeholder="Find equipment currently assigned to subscribers" class="min-h-10 w-full border border-neutral-300 bg-white px-3 text-sm dark:border-neutral-700 dark:bg-neutral-950">
            </div>
            <button type="submit" class="min-h-10 bg-[#008080] px-4 text-sm font-semibold text-white hover:bg-[#006666]">Find Matches</button>
            <a href="{{ route('admin.equipment-retrievals.create') }}" class="inline-flex min-h-10 items-center border border-neutral-300 px-4 text-sm dark:border-neutral-700">Reset</a>
        </form>
        @if (isset($filters['assignment_id']) && ! $selected)
            <p role="alert" class="mt-3 border-l-2 border-amber-600 bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">That assignment is no longer eligible for retrieval. Select a currently assigned, deployed device.</p>
        @endif
        <p class="my-3 text-xs text-neutral-500 dark:text-neutral-400">Showing up to 40 active assignments. Narrow your search if needed; select the correct device below.</p>
        @if ($assignments->isEmpty())
            <p role="status" class="border-l-2 border-amber-600 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">No active deployed equipment matches. Try another subscriber, or review <a href="{{ route('admin.equipment-assignments.index') }}" class="underline">Customer Equipment</a>.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[580px] text-left text-sm">
                    <thead class="bg-neutral-50 text-xs uppercase text-neutral-500 dark:bg-neutral-950"><tr><th class="px-3 py-2">Subscriber</th><th class="px-3 py-2">Asset</th><th class="px-3 py-2">Serial</th><th class="px-3 py-2">Action</th></tr></thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-800">
                        @foreach ($assignments as $assignment)
                            <tr class="{{ $selected?->id === $assignment->id ? 'bg-[#008080]/10 dark:bg-[#008080]/20' : '' }}">
                                <td class="px-3 py-3">{{ $assignment->customer->customer_code }} — {{ $assignment->customer->first_name }} {{ $assignment->customer->last_name }}</td>
                                <td class="px-3 py-3 font-medium">{{ $assignment->equipmentAsset->asset_tag }}</td>
                                <td class="px-3 py-3 font-mono text-xs">{{ $assignment->equipmentAsset->serial_number ?? 'Not recorded' }}</td>
                                <td class="px-3 py-3"><a class="font-semibold text-[#008080] hover:underline dark:text-teal-300" href="{{ route('admin.equipment-retrievals.create', ['assignment_id' => $assignment->id, 'search' => $filters['search'] ?? null]) }}#retrieval-form">{{ $selected?->id === $assignment->id ? 'Selected' : 'Select' }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($selected)
        @include('admin.equipment-retrievals._return-form')
    @endif
</div>
@endsection
