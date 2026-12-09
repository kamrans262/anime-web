@extends('admin.layout')
@section('title','Notifications')
@section('content')
<main class="main"><div class="toolbar"><h1>Notifications</h1><span class="pill {{ config('donghua.fcm_enabled')?'live':'' }}">{{ config('donghua.fcm_enabled')?'Firebase enabled':'In-app only · Firebase disabled' }}</span></div>
@include('admin.catalog.feedback')
<section class="card"><h2>Send announcement</h2><p class="muted">New episode notifications are queued automatically for followers. Use this form for occasional updates to members who opted into announcements.</p>
<form method="post" action="{{ route('admin.notifications.store') }}">@csrf
<div class="field"><label for="anime_id">Audience</label><select id="anime_id" name="anime_id"><option value="">All opted-in members</option>@foreach($animes as $anime)<option value="{{ $anime->id }}" @selected((int)old('anime_id')===$anime->id)>Followers of {{ $anime->title }}</option>@endforeach</select></div>
<div class="field"><label for="title">Title</label><input id="title" name="title" maxlength="160" required value="{{ old('title') }}"></div>
<div class="field"><label for="body">Message</label><textarea id="body" name="body" maxlength="500" required>{{ old('body') }}</textarea></div>
<label class="check"><input type="checkbox" name="confirm" value="1" required> Confirm sending this announcement to the selected audience.</label><button class="btn" type="submit">Queue Announcement</button></form></section>
<section class="card next"><h2>Notification history</h2><p class="muted">Recipients are in-app inbox records, not confirmed push deliveries.</p>
@forelse($events as $event)<div class="list-row"><div class="list-copy"><strong>{{ $event->title }}</strong><span class="muted">{{ ucfirst($event->kind) }} · {{ $event->anime?->title ?? 'All opted-in members' }} · {{ $event->created_at->format('M j, Y H:i') }} UTC</span><p>{{ $event->body }}</p></div><span class="pill {{ $event->processed_at?'live':'' }}">{{ $event->processed_at?'Processed':'Queued' }}</span><span class="muted">{{ number_format($event->recipients_count) }} inbox records</span></div>@empty<p class="muted">No notifications queued yet.</p>@endforelse
@include('admin.catalog.pagination',['items'=>$events])</section></main>
@endsection