@extends('layouts.app')
@section('page-title','Outages and advisories')
@section('content')
@include('operations.nav')
<section class="rin-card rc-panel"><div class="flex flex-wrap justify-between gap-3"><div><h1>Outages and advisories</h1><p>Publish area-specific outages, planned maintenance and announcements.</p></div><a class="rc-button" href="{{ route('admin.advisories.create') }}">Create advisory</a></div>
@forelse($advisories as $a)<article class="mt-4 rounded border border-neutral-300 p-4 dark:border-neutral-700"><div class="flex flex-wrap justify-between gap-2"><h2>{{ $a->title }}</h2><span>{{ $a->resolved_at?'Resolved':($a->published_at?($a->ends_at && $a->ends_at->isPast()?'Expired':'Published'):'Draft') }}</span></div><p class="whitespace-pre-line">{{ $a->message }}</p><p>{{ ucfirst($a->type) }} · {{ $a->severity }} · {{ $a->starts_at->format('M d, Y H:i') }} {{ config('app.timezone') }}@if($a->ends_at) – {{ $a->ends_at->format('M d, Y H:i') }}@endif</p><p>Areas: {{ $a->areas->map(fn($x)=>$x->barangay.', '.$x->city_municipality)->join('; ') ?: 'All subscribers' }}</p>
@if(!$a->published_at)<form method="post" action="{{ route('admin.advisories.publish',$a) }}" class="mt-3">@csrf<button class="rc-button">{{ $a->areas->isEmpty() ? 'Publish to all subscribers' : 'Publish to selected areas' }}</button></form>@elseif(!$a->resolved_at)<form method="post" action="{{ route('admin.advisories.resolve',$a) }}" class="mt-3">@csrf<button>Resolve and notify affected subscribers</button></form>@endif</article>@empty<p class="py-8">No advisories yet.</p>@endforelse
<div class="mt-4">{{ $advisories->links() }}</div></section>
@endsection
