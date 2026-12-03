@props(['points','title'=>'Collections overview'])
@php
$maximum=max(1,collect($points)->max('amount')??0); $hasPayments=collect($points)->sum('amount')>0;
@endphp
<div class="rc-chart-legend"><span>Completed payments</span><small>PHP · {{ count($points) }} days</small></div>
<svg class="rc-collection-chart" viewBox="0 0 500 150" role="img" aria-label="{{ $title }}">
 <title>{{ $title }}</title><desc>@foreach($points as $point){{ $point['date'] }}: PHP {{ number_format($point['amount'],2) }}. @endforeach</desc>
 @foreach([0,1,2] as $line)<line x1="58" x2="487" y1="{{ 22+$line*44 }}" y2="{{ 22+$line*44 }}" class="rc-chart-grid"/>@endforeach
 <text x="4" y="25">{{ $hasPayments?number_format($maximum,0):'PHP' }}</text><text x="36" y="114">0</text>
 @foreach($points as $i=>$point)
 @php($height=$hasPayments?($point['amount']/$maximum*88):0)
 <rect x="{{ 70+$i*60 }}" y="{{ 110-$height }}" width="24" height="{{ $height }}" class="rc-chart-bar"><title>{{ $point['date'] }}: PHP {{ number_format($point['amount'],2) }}</title></rect>
 <text x="{{ 82+$i*60 }}" y="136" text-anchor="middle">{{ $point['label'] }}</text>
 @endforeach
 @unless($hasPayments)<text x="270" y="64" text-anchor="middle">No completed payments in this period</text>@endunless
</svg>
