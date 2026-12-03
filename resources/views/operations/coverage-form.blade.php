@extends('layouts.app')
@section('page-title','Coverage area')
@section('content')
@include('operations.nav')
<form class="rc-panel rc-form max-w-3xl" method="post" action="{{ $area->exists?route('admin.coverage.update',$area):route('admin.coverage.store') }}">@csrf @if($area->exists)@method('PATCH')@endif
<h1>{{ $area->exists?'Edit':'Add' }} coverage area</h1>
<div class="grid gap-4 sm:grid-cols-2">@foreach(['province'=>'Province','city_municipality'=>'City or municipality','barangay'=>'Barangay','postal_code'=>'Postal code','latitude'=>'Latitude','longitude'=>'Longitude'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" value="{{ old($field,$area->$field) }}" @if(in_array($field,['province','city_municipality','barangay'])) required maxlength="255" @endif @if(in_array($field,['latitude','longitude'])) type="number" step="any" @endif></label>@endforeach
<label>Availability<select name="is_serviceable"><option value="1" @selected(old('is_serviceable',$area->is_serviceable??true)==1)>Serviceable</option><option value="0" @selected(old('is_serviceable',$area->is_serviceable??true)==0)>Unavailable</option></select></label></div>
<label>Internal notes<textarea name="notes" rows="3" maxlength="2000">{{ old('notes',$area->notes) }}</textarea></label><p>Coordinates place the area on the existing coverage map. Availability is checked by province, city and barangay.</p>
<div class="rc-toolbar"><button class="rc-button">Save coverage area</button><a href="{{ route('admin.coverage.index') }}">Cancel</a></div></form>
@endsection
