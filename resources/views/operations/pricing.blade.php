@extends('layouts.app')
@section('page-title','Add-on service pricing')
@section('content')
@include('operations.nav')
<section class="rc-panel"><h1>Add-on service pricing</h1><p>Changes apply to new charges. Historical invoice amounts stay recorded.</p>
<form method="post" action="{{ route('admin.pricing.store') }}" class="rc-toolbar my-4">@csrf<label>Service name<input required name="name" maxlength="120"></label><label>Price (PHP)<input required type="number" name="price" min="0" max="99999999.99" step="0.01"></label><button class="rc-button">Add service</button></form>
@forelse($addons as $addon)<form method="post" action="{{ route('admin.pricing.update',$addon) }}" class="rc-toolbar border-t py-4">@csrf @method('PATCH')<label>Service<input name="name" required maxlength="120" value="{{ $addon->name }}"></label><label>Price (PHP)<input name="price" type="number" min="0" max="99999999.99" step="0.01" required value="{{ $addon->price }}"></label><label>Status<select name="is_active"><option value="1" @selected($addon->is_active)>Active</option><option value="0" @selected(!$addon->is_active)>Inactive</option></select></label><button>Save</button></form>@empty<p>No add-on services configured.</p>@endforelse</section>
@endsection
