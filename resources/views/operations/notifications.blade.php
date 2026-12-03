@extends(auth()->user()->role==='customer'?'layouts.customer':'layouts.app')
@section('page-title','Notifications')
@section('content')
@include('operations.nav')
<section class="rc-panel"><h1>{{ $management?'Notification delivery log':'My notifications' }}</h1>@if($management)<p>Accepted means the provider accepted the message. Unknown means delivery needs review before retrying.</p>@endif
@forelse($messages as $m)<article class="my-3 rounded border p-4 {{ !$management && !$m->read_at?'border-teal-600':'border-neutral-300 dark:border-neutral-700' }}"><div class="flex flex-wrap justify-between gap-2"><h2>{{ $m->title }}</h2><time>{{ $m->created_at->format('M d, Y H:i') }}</time></div><p class="whitespace-pre-line">{{ $m->body }}</p>
@if($management)<p>{{ $m->user?->name ?? 'Subscriber contact' }} · {{ strtoupper($m->channel) }} · {{ str_replace('_',' ',$m->status) }} · Attempts: {{ $m->attempts }}</p>@if($m->error_code)<p>Reason: {{ $m->error_code }}</p>@endif
@if(auth()->user()->role==='admin' && in_array($m->status,['failed','unknown']))<form method="post" action="{{ route('notifications.retry',$m) }}" class="mt-3">@csrf<label class="flex items-center gap-2"><input type="checkbox" name="confirm" value="1" required>I checked the provider log. Retrying may send a duplicate message.</label><button class="mt-2">Retry delivery</button></form>@endif
@elseif(!$m->read_at)<form class="mt-2" method="post" action="{{ route('notifications.read',$m) }}">@csrf<button>Mark as read</button></form>@endif</article>@empty<p class="py-8">You’re all caught up. Notifications will appear here when there’s an update.</p>@endforelse
{{ $messages->links() }}</section>
@endsection
