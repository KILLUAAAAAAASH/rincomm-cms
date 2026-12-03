@extends('layouts.app')
@section('page-title',request('view')==='analytics'?'Analytics':'Reports and analytics')
@section('content')
@include('operations.nav')
<div class="rc-dashboard">
 <div class="rc-dashboard-heading"><div><h1>Financial and Operational Reports</h1><p>Collections, invoice balances and service performance.</p></div></div>
 <form method="get" class="rc-surface rc-toolbar mb-3"><input type="hidden" name="view" value="{{ request('view','reports') }}"><label>From <input type="date" name="from" required value="{{ $from }}"></label><label>Through <input type="date" name="to" required value="{{ $to }}"></label><button type="submit" class="rc-button">Apply dates</button><button type="submit" name="export" value="csv" class="rc-action-link">Export CSV</button></form>
 <div class="rc-kpi-grid mb-3">
 @foreach(['Billed'=>'PHP '.number_format($billed,2),'Collected'=>'PHP '.number_format($collected,2),'Outstanding'=>'PHP '.number_format($outstanding/100,2),'Avg. Resolution'=>$resolutionHours!==null?$resolutionHours.' hours':'Not recorded'] as $label=>$value)<section class="rc-kpi"><div><span class="rc-kpi-label">{{ $label }}</span><strong class="rc-kpi-value" style="overflow-wrap:anywhere">{{ $value }}</strong></div></section>@endforeach
 </div>
 <div class="rc-dashboard-columns">
  <section class="rc-surface"><div class="rc-section-heading"><h2>Billed vs Collected</h2><small>Monthly · PHP</small></div>
   <div class="rc-chart-legend"><span>■ Billed</span><span style="color:#557590">■ Collected</span></div>
   @php($maxAmount=max(1,collect($monthlyTrend)->flatMap(fn($p)=>[$p['billed'],$p['collected']])->max()??0))
   @if(collect($monthlyTrend)->sum('billed')+collect($monthlyTrend)->sum('collected')>0)
    <div class="rc-report-months" role="group" aria-label="Billed and collected amounts by month">
    @foreach($monthlyTrend as $month)<div class="rc-month"><div class="rc-month-columns" role="img" aria-label="{{ $month['label'] }}: billed PHP {{ number_format($month['billed'],2) }}, collected PHP {{ number_format($month['collected'],2) }}"><div class="rc-month-billed" style="height:{{ $month['billed']/$maxAmount*100 }}%"></div><div class="rc-month-collected" style="height:{{ $month['collected']/$maxAmount*100 }}%"></div></div><div class="rc-month-label">{{ $month['label'] }}</div><div class="rc-month-values">{{ number_format($month['billed'],0) }} / {{ number_format($month['collected'],0) }}</div></div>@endforeach
    </div>
   @else<p class="rc-empty">No issued invoices or completed payments in this period.</p>@endif
   <p class="rc-dashboard-footnote">Trend shows up to the last 12 months within the selected range. Totals cover the entire selected range.</p>
  </section>
  <section class="rc-surface"><x-distribution-chart :values="$tickets" title="Tickets Created in Period"/></section>
 </div>
 <div class="rc-dashboard-columns"><section class="rc-surface"><x-distribution-chart :values="$methods" title="Collections by Payment Method" :money="true"/></section><section class="rc-surface"><x-distribution-chart :values="$jobs" title="Job Orders Created in Period"/></section></div>
 <div class="rc-dashboard-columns"><section class="rc-surface"><x-distribution-chart :values="$subscribers" title="Subscriber Status Now"/></section><section class="rc-surface"><h2>Report Definitions</h2><p class="rc-dashboard-footnote">Billed uses invoice billing dates and excludes drafts/cancellations. Collected uses completed payment dates. Outstanding is the current unpaid balance of invoices billed during this period.</p><p class="rc-dashboard-footnote">Tickets resolved in period: <strong>{{ $resolvedCount }}</strong>. Historical tickets without a recorded resolution timestamp are excluded.</p></section></div>
</div>
@endsection
