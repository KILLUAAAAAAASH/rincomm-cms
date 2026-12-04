@extends('layouts.app')
@section('page-title','Create advisory')
@section('content')
@include('operations.nav')
<form method="post" action="{{ route('admin.advisories.store') }}" class="rin-card rc-panel rc-form max-w-3xl">@csrf<h1>Create advisory</h1><p>Save a draft, then review the audience before publishing. Times use {{ config('app.timezone') }}.</p>
<label>Type<select name="type">@foreach(['outage','maintenance','announcement'] as $type)<option @selected(old('type')===$type)>{{ $type }}</option>@endforeach</select></label>
<label>Title<input name="title" required maxlength="160" value="{{ old('title') }}"></label><label>Message<textarea name="message" required maxlength="2000" rows="5">{{ old('message') }}</textarea></label>
<label>Severity<select name="severity">@foreach(['info','warning','critical'] as $v)<option @selected(old('severity')===$v)>{{ $v }}</option>@endforeach</select></label>
<div class="grid gap-4 sm:grid-cols-2"><label>Start<input type="datetime-local" name="starts_at" required value="{{ old('starts_at',now()->format('Y-m-d\TH:i')) }}"></label><label>End (optional)<input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}"></label></div>
<fieldset><legend>Audience</legend><p>Select affected areas. Leave all unchecked for a system-wide announcement.</p><div class="max-h-64 overflow-y-auto rounded border p-3">@forelse($areas as $area)<label class="flex items-center gap-2 py-2"><input class="!w-auto" type="checkbox" name="area_ids[]" value="{{ $area->id }}" @checked(in_array($area->id,old('area_ids',[])))>{{ $area->barangay }}, {{ $area->city_municipality }}, {{ $area->province }}</label>@empty<p>Add coverage areas before creating an area-specific advisory.</p>@endforelse</div></fieldset>
<div class="rc-toolbar"><button class="rc-button">Save draft</button><a href="{{ route('admin.advisories.index') }}">Cancel</a></div></form>
@endsection
