<section class="rc-panel mb-4 p-4" aria-labelledby="job-team-heading">
    <h2 id="job-team-heading" class="font-semibold">Technician team</h2>
    <p class="mt-1 text-sm">The lead technician and selected team members can view and work on this job.</p>

    @php($teamIds = $jobOrder->team()->pluck('technicians.id')->all())

    <form method="post" action="{{ route('admin.job-orders.team', $jobOrder) }}" class="rc-form mt-3">
        @csrf
        @method('PATCH')

        <div class="grid gap-2 sm:grid-cols-2">
            @forelse ($eligibleTechnicians->where('id', '!=', $jobOrder->technician_id) as $technician)
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="technician_ids[]" value="{{ $technician->id }}"
                           @checked(in_array($technician->id, $teamIds, true))>
                    {{ $technician->user->name }} ({{ $technician->technician_code }})
                </label>
            @empty
                <p class="text-sm">No additional technicians are available.</p>
            @endforelse
        </div>

        <button type="submit" class="mt-3 justify-self-start">Save team members</button>
    </form>
</section>
