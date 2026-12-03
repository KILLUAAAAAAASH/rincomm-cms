@if(session('success'))<div role="status" class="rc-alert mb-4">{{ session('success') }}</div>@endif
@if($errors->any())<div role="alert" class="mb-4 border border-red-400 p-4"><strong>Please correct the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
