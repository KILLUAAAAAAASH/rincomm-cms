@extends('layouts.app')
@section('page-title','System settings')
@section('content')
@include('operations.nav')
<form method="post" action="{{ route('admin.settings.update') }}" class="rc-panel rc-form max-w-3xl">@csrf @method('PATCH')<h1>Company and billing settings</h1>
@foreach(['company_name'=>'Company name','company_address'=>'Company address','company_phone'=>'Contact phone','company_email'=>'Contact email','soa_footer'=>'SOA footer'] as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" value="{{ old($key,$settings[$key]??($key==='company_name'?'Rincomm':'')) }}" @required($key==='company_name')></label>@endforeach
<div class="grid gap-4 sm:grid-cols-2"><label>Billing cycle (months)<input type="number" min="1" max="12" required name="billing_cycle_months" value="{{ old('billing_cycle_months',$policy?->billing_cycle_months??1) }}"></label><p>Payment is due 2 days after billing. An unpaid invoice receives a notice 2 days after its due date. Service disconnection is scheduled 2 days after the notice.</p></div>
<label>Confirm your current password<input type="password" required name="current_password" autocomplete="current-password"></label><button class="rc-button justify-self-start">Save settings</button></form>
<section class="rc-panel mt-5 max-w-3xl"><h2>Database backup and restore</h2><p>Backups are encrypted with this installation’s application key. Keep that key securely with your recovery records. Uploaded documents and proof files require a separate storage backup.</p><form method="post" action="{{ route('admin.backups.store') }}" class="rc-form">@csrf<label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label><button class="justify-self-start">Download encrypted backup</button></form><p>Restore is available through the server maintenance command, with a schema check and an automatic backup before replacement. Queue workers must be paused during restoration.</p></section>
@endsection
