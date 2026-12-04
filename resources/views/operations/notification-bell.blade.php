@php
$unreadQuery=\App\Models\MessageDelivery::where('user_id',auth()->id())->where('channel','in_app')->whereNull('dismissed_at')->whereNull('read_at');
$unreadCount=(clone $unreadQuery)->count();
$recentNotifications=(clone $unreadQuery)->latest('id')->limit(5)->get();
@endphp
<details class="rc-notification-menu" data-notification-menu data-summary-url="{{ route('notifications.summary') }}">
 <summary aria-label="Notifications, {{ $unreadCount }} unread" data-notification-label class="rc-bell-button">
  <i data-lucide="bell" aria-hidden="true"></i><span class="rc-unread-badge" data-notification-count @if(!$unreadCount) hidden @endif>{{ $unreadCount>99?'99+':$unreadCount }}</span>
 </summary>
 <section class="rc-notification-dropdown" aria-label="Recent notifications">
  <div class="rc-section-heading"><h2>Notifications</h2><form method="post" action="{{ route('notifications.read-all') }}">@csrf<button class="rc-text-button" type="submit">Mark all read</button></form></div>
  <div data-notification-preview>
  @forelse($recentNotifications as $notice)<a class="rc-notification-preview" href="{{ route('notifications.index') }}"><strong>{{ $notice->title }}</strong><small>{{ $notice->created_at->diffForHumans() }}</small></a>@empty<p class="rc-empty">No unread notifications.</p>@endforelse
  </div>
  <a class="rc-action-link" href="{{ route('notifications.index') }}">View notification center <span aria-hidden="true">→</span></a>
 </section>
</details>
