<details class="rc-panel mb-4"><summary class="cursor-pointer font-semibold">Technician team</summary><p>The lead technician and selected team members can view and work on this job.</p><form method="post" action="{{ route('admin.job-orders.team',$jobOrder) }}" class="rc-form mt-3">@csrf @method('PATCH')
@php
    $teamIds = $jobOrder->team()->pluck('technicians.id')->all();
@endphp

<div class="grid gap-2 sm:grid-cols-2">@foreach(\App\Models\Technician::with('user')->where('status','available')->get() as $tech)@if($tech->id!==$jobOrder->technician_id)<label class="flex items-center gap-2"><input type="checkbox" name="technician_ids[]" value="{{ $tech->id }}" @checked(in_array($tech->id,$teamIds))>{{ $tech->user?->name }} ({{ $tech->technician_code }})</label>@endif
@endforeach</div><button class="justify-self-start">Save team members</button></form></details>
