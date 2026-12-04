@extends(auth()->user()->role==='customer'?'layouts.customer':'layouts.app')
@section('page-title','Notifications')
@section('content')
@include('operations.nav')
<section class="rin-card rc-panel"><h1>{{ $management?'Notification delivery log':($deleted?'Deleted notifications':'My notifications') }}</h1>@if($management)<p>Accepted means the provider accepted the message. Unknown means delivery needs review before retrying.</p>@endif
@unless($management)
<nav class="rc-toolbar" aria-label="Notification folders">
    <a href="{{ route('notifications.index') }}">Inbox</a>
    <a href="{{ route('notifications.index', ['deleted' => 1]) }}">Deleted</a>
</nav>
@endunless
@if(session('dismissed_notification'))<form role="status" method="post" action="{{ route('notifications.restore', session('dismissed_notification')) }}">@csrf Notification deleted. <button>Undo</button></form>@endif
@if($management)
<div class="rin-delivery mt-4">
<table>
    <thead><tr><th scope="col">Notice</th><th scope="col">Channel</th><th scope="col">Status</th><th scope="col">Last update</th><th scope="col">Action</th></tr></thead>
    <tbody>
        @forelse($messages as $m)
            <tr>
                <td><strong>{{ $m->title }}</strong><br>{{ $m->user?->name ?? 'Subscriber contact' }}</td>
                <td>{{ strtoupper($m->channel) }}</td>
                <td>
                    <span class="rin-status" data-status="{{ $m->status }}">{{ $m->status === 'accepted' ? 'Provider accepted' : ucfirst(str_replace('_', ' ', $m->status)) }}</span>
                    <small class="block">Attempts: {{ $m->attempts }}</small>
                    @if($m->error_code)<small class="block">{{ $m->error_code }}</small>@endif
                    @if($m->status === 'queued' && $m->attempts && $m->available_at)
                        <small class="block">Next attempt {{ $m->available_at->format('M j, g:i A') }}</small>
                    @endif
                </td>
                <td>{{ $m->updated_at?->format('M j, Y g:i A') }}</td>
                <td>
                    @if(auth()->user()->role === 'admin' && in_array($m->status, ['failed', 'unknown'], true))
                        <form method="post" action="{{ route('notifications.retry', $m) }}">
                            @csrf
                            <label><input type="checkbox" name="confirm" value="1" required> I checked the provider log</label>
                            <button type="submit" class="rin-primary">{{ $m->status === 'unknown' ? 'Retry reviewed delivery' : 'Retry failed delivery' }}</button>
                        </form>
                    @else
                        —
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5">No delivery records found.</td></tr>
        @endforelse
    </tbody>
</table>
</div>
@else
@forelse($messages as $m)<article class="my-3 rounded border p-4 {{ !$management && !$m->read_at?'border-teal-600':'border-neutral-300 dark:border-neutral-700' }}"><div class="flex flex-wrap justify-between gap-2"><h2>{{ $m->title }}</h2><time>{{ $m->created_at->format('M d, Y H:i') }}</time></div><p class="whitespace-pre-line">{{ $m->body }}</p>
@if(!$deleted && !$m->read_at)<form class="mt-2" method="post" action="{{ route('notifications.read',$m) }}">@csrf<button>Mark as read</button></form>@endif
@unless($management)<form method="post" action="{{ route($deleted ? 'notifications.restore' : 'notifications.dismiss', $m) }}">@csrf<button>{{ $deleted ? 'Restore notification' : 'Delete notification' }}</button></form>@endunless</article>@empty<p class="py-8">{{ $deleted ? 'No deleted notifications.' : 'You’re all caught up.' }}</p>@endforelse
@endif
{{ $messages->links() }}</section>
@endsection
