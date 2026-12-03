@php
$areaId=auth()->user()?->customer?->service_area_id;
$activeAdvisories=\App\Models\Advisory::visible()->forArea($areaId)->latest()->limit(5)->get();
@endphp
@foreach($activeAdvisories as $advisory)
<div role="status" class="rc-alert mb-3 {{ $advisory->severity==='critical'?'!border-red-500':'' }}"><strong>{{ $advisory->title }}</strong><p class="whitespace-pre-line">{{ $advisory->message }}</p><small>Start: {{ $advisory->starts_at->format('M d, Y H:i') }} {{ config('app.timezone') }}</small> @if($advisory->ends_at)<small>Expected end: {{ $advisory->ends_at->format('M d, Y H:i') }} {{ config('app.timezone') }}</small>@endif</div>
@endforeach
