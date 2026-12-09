@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<main class="main">
<h1>Dashboard</h1>
<p class="muted">Welcome, {{ auth()->user()->name }}. Manage your website from one place.</p>
<div class="grid">
<section class="card"><h2>Your access</h2><div class="stat">{{ auth()->user()->isAdmin() ? 'Administrator' : 'Editor' }}</div><span class="muted">Signed in securely</span></section>
@if ($memberCount !== null)<section class="card"><h2>Members</h2><div class="stat">{{ number_format($memberCount) }}</div><span class="muted">Registered member accounts</span></section>@endif
<section class="card"><h2>Search indexing</h2><div class="stat">Protected</div><span class="muted">Demo website excluded from indexing</span></section>
</div>
<section class="card next"><h2>Website management</h2><p class="muted">Anime, seasons and episodes will be available in the next development module.</p><a href="/" class="btn">View website</a></section>
</main>
@endsection
