@extends('member.layout')
@section('title','Notifications')
@section('content')
<h1>Notifications</h1>@include('member.nav')
<section class="panel"><h2>{{ $unread }} unread</h2>@if($unread)<form method="post" action="{{ route('member.notifications.all') }}">@csrf<button class="secondary">Mark All as Read</button></form>@endif
@forelse($items as $item)@php($data=\App\Services\Notifications\Inbox::data($item))
<div class="list-row"><div class="list-copy"><strong>{{ $item->read_at?'':'● ' }}{{ $data['title'] }}</strong><p>{{ $data['body'] }}</p><small class="muted">{{ $item->created_at->format('M j, Y H:i') }} UTC</small></div><a class="btn secondary" href="{{ $data['web_url'] }}">Open</a>@if(!$item->read_at)<form method="post" action="{{ route('member.notifications.read',$item->id) }}">@csrf<button class="secondary">Mark Read</button></form>@endif</div>
@empty<p class="muted">No notifications yet. Follow anime to receive episode updates.</p>@endforelse
@if($items->hasPages())<nav class="pager">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">← Previous</a>@endif<span>{{ $items->currentPage() }} / {{ $items->lastPage() }}</span>@if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Next →</a>@endif</nav>@endif
</section><section class="panel"><h2>Notification preferences</h2><form method="post" action="{{ route('member.notifications.preferences') }}">@csrf @method('PUT')
@foreach(['episode_notifications'=>'New episodes from followed anime','announcement_notifications'=>'Announcements and updates','push_notifications'=>'Push notifications on registered mobile devices'] as $key=>$label)
<input type="hidden" name="{{ $key }}" value="0"><label style="display:flex;align-items:center;gap:8px;margin:14px 0"><input style="width:auto;accent-color:#dc2626" type="checkbox" name="{{ $key }}" value="1" @checked($preferences[$key])>{{ $label }}</label>@endforeach
<button>Save Preferences</button></form><p class="muted">Mobile push requires the app and device permission. Website inbox works independently.</p></section>
@endsection