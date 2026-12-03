@props(['values','title','money'=>false])
@php($maximum=max(1,collect($values)->max()??0))
<figure class="rc-report-figure" aria-label="{{ $title }}">
 <figcaption><h2>{{ $title }}</h2></figcaption>
 <div class="rc-report-bars">
 @forelse($values as $label=>$value)
 <div><div class="rc-report-bar-label"><span>{{ str($label)->replace('_',' ')->title() }}</span><strong>{{ $money?'PHP '.number_format($value,2):number_format($value) }}</strong></div><div class="rc-report-track" role="img" aria-label="{{ str($label)->replace('_',' ') }}: {{ $money?'PHP ':'' }}{{ $value }}"><div class="rc-report-fill" style="width:{{ max(0,min(100,(float)$value/$maximum*100)) }}%"></div></div></div>
 @empty<p class="rc-empty">No records for this period.</p>@endforelse
 </div>
</figure>
