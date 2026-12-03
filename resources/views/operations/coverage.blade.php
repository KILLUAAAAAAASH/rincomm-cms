@extends('layouts.app')
@section('page-title','Coverage areas')
@section('content')
@include('operations.nav')
<section class="rc-panel"><div class="flex flex-wrap items-center justify-between gap-3"><div><h1>Coverage areas</h1><p>Manage service availability. Existing areas stay linked to subscriber history.</p></div><a class="rc-button" href="{{ route('admin.coverage.create') }}">Add coverage area</a></div>
<form method="get" class="my-4 flex gap-2"><label class="sr-only" for="coverage-search">Search coverage</label><input id="coverage-search" name="search" value="{{ $search }}" placeholder="City, municipality or barangay"><button>Search</button></form>
<div class="overflow-x-auto"><table class="rc-table"><thead><tr><th>Location</th><th>Availability</th><th>Map coordinates</th><th>Action</th></tr></thead><tbody>
@forelse($areas as $area)<tr><td>{{ $area->barangay }}, {{ $area->city_municipality }}, {{ $area->province }}</td><td>{{ $area->is_serviceable?'Serviceable':'Unavailable' }}</td><td>{{ $area->latitude ?? 'Not set' }} / {{ $area->longitude ?? 'Not set' }}</td><td><a href="{{ route('admin.coverage.edit',$area) }}">Edit area</a></td></tr>@empty<tr><td colspan="4">No coverage areas found. Add your first area to enable coverage checking.</td></tr>@endforelse
</tbody></table></div><div class="mt-4">{{ $areas->links() }}</div></section>
@endsection
