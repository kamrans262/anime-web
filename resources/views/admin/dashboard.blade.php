@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<main class="main">
<h1>Dashboard</h1>
<p class="muted">Welcome, {{ auth()->user()->name }}. Manage your website from one place.</p>
<div class="grid">
<section class="card"><h2>Your access</h2><div class="stat">{{ auth()->user()->isAdmin() ? 'Administrator' : 'Editor' }}</div><span class="muted">Signed in securely</span></section>
@if ($memberCount !== null)<section class="card"><h2>Members</h2><div class="stat">{{ number_format($memberCount) }}</div><span class="muted">Registered member accounts</span></section>@endif
<section class="card"><h2>Search indexing</h2><div class="stat">Protected</div><span class="muted">Temporary domain indexing is disabled</span></section>
</div>
<section class="card next"><h2>Website management</h2><p class="muted">Manage your anime catalog, featured seasons, release schedules and episodes.</p><div class="form-actions"><a href="{{ route('admin.anime.index') }}" class="btn">Manage Anime</a><a href="{{ route('admin.episodes.index') }}" class="btn secondary">Manage Episodes</a><a href="{{ route('admin.content.index') }}" class="btn secondary">Manage Content</a>@if(auth()->user()->isAdmin())<a href="{{ route('admin.notifications.index') }}" class="btn secondary">Notifications</a><a href="{{ route('admin.monetization.index') }}" class="btn secondary">Monetization</a>@endif</div></section>
</main>
@endsection
