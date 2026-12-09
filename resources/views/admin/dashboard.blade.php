@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<main class="main">
<section class="dashboard-hero"><div><div class="hero-kicker">Website overview</div><h1>Welcome, {{ auth()->user()->name }}</h1><p>Manage your donghua catalog, releases and content from one place.</p></div><div class="hero-actions"><a href="{{ route('admin.anime.create') }}" class="btn">@include('admin.icon',['name'=>'plus','size'=>17]) Add Anime</a><a href="{{ route('admin.episodes.index') }}" class="btn secondary">Manage Episodes</a></div></section>
@php
$metrics=[
['label'=>'Total anime','value'=>$animeCount,'note'=>$publishedAnime.' published','icon'=>'anime','color'=>''],
['label'=>'Seasons','value'=>$seasonCount,'note'=>$featuredCount.' featured in slider','icon'=>'layers','color'=>'violet'],
['label'=>'Episodes','value'=>$episodeCount,'note'=>$publishedEpisodes.' publicly available','icon'=>'episodes','color'=>'blue'],
$memberCount!==null?['label'=>'Members','value'=>$memberCount,'note'=>'Registered accounts','icon'=>'users','color'=>'green']:['label'=>'Editorial content','value'=>$articleCount,'note'=>'Articles and guides','icon'=>'content','color'=>'green'],
];
@endphp
@if($importAlertCount!==null)
<section class="card" style="margin-top:18px"><div class="toolbar"><div><h2>Importer alerts</h2><p class="muted">{{ $importAlertCount }} unread missing episode alerts from authorized catalog scans and website observations.</p></div><a class="btn secondary" href="{{ route('admin.importer.alerts') }}">View alerts</a><a class="btn secondary" href="{{ route('admin.importer.index') }}">Content Importer</a></div></section>
@endif
<div class="metrics">
@foreach($metrics as $metric)
<section class="card metric"><div class="metric-head">{{ $metric['label'] }}<span class="metric-icon {{ $metric['color'] }}">@include('admin.icon',['name'=>$metric['icon']])</span></div><div class="metric-number">{{ number_format($metric['value']) }}</div><div class="metric-note">{{ $metric['note'] }}</div></section>
@endforeach
</div>
<div class="dashboard-columns">
@if($traffic!==null)
<section class="card"><div class="section-title"><h2>Website traffic</h2><a class="section-link" href="{{ route('admin.monetization.index') }}">Full report →</a></div><div class="chart-total">{{ number_format($traffic['total']) }}</div><div class="muted" style="font-size:12px">Recorded page views · Last 7 days (UTC)</div>
@php($maxViews=max(1,max(array_column($traffic['daily'],'views'))))
<div class="chart-bars" aria-label="Page views over the last seven days">
@foreach($traffic['daily'] as $day)
<div class="chart-column"><span class="chart-label">{{ number_format($day['views']) }}</span><div class="chart-track"><div class="chart-fill" style="height:{{ 100*$day['views']/$maxViews }}%" title="{{ $day['day'] }}: {{ $day['views'] }} views"></div></div><span>{{ \Illuminate\Support\Carbon::parse($day['day'])->format('D') }}</span></div>
@endforeach
</div><p class="muted" style="font-size:11px;margin:12px 0 0">Page requests, not unique visitors or video plays.</p></section>
@endif
<section class="card"><div class="section-title"><h2>Quick actions</h2></div><div class="quick-grid"><a class="quick-link" href="{{ route('admin.anime.create') }}">@include('admin.icon',['name'=>'plus']) Add anime</a><a class="quick-link" href="{{ route('admin.anime.index') }}">@include('admin.icon',['name'=>'layers']) Manage seasons</a><a class="quick-link" href="{{ route('admin.episodes.index') }}">@include('admin.icon',['name'=>'episodes']) Episodes</a><a class="quick-link" href="{{ route('admin.content.create') }}">@include('admin.icon',['name'=>'content']) Add content</a>
@if(auth()->user()->isAdmin())
<a class="quick-link" href="{{ route('admin.notifications.index') }}">@include('admin.icon',['name'=>'bell']) Announcements</a><a class="quick-link" href="{{ route('admin.users.index') }}">@include('admin.icon',['name'=>'users']) Manage users</a>
@endif
</div><p class="muted" style="font-size:12px;margin:16px 0 0">Add anime first, then its seasons and episodes.</p></section>
</div>
<div class="dashboard-columns">
<section class="card"><div class="section-title"><h2>Recently added episodes</h2><a href="{{ route('admin.episodes.index') }}" class="section-link">View all →</a></div>
@forelse($recentEpisodes as $episode)
<div class="list-row">
@php($image=$episode->thumbnail_url ?: $episode->season->poster_url ?: $episode->season->anime->poster_url)
@if($image)<img class="mini-poster" src="{{ $image }}" alt="" loading="lazy" width="50" height="70">@endif
<div class="list-copy"><strong>{{ $episode->season->anime->title }}</strong><span class="dashboard-episode-sub">Season {{ $episode->season->number }} · Episode {{ $episode->number }}</span></div><span class="pill {{ $episode->is_published && $episode->published_at?->isPast()?'live':'' }}">{{ !$episode->is_published?'Draft':($episode->published_at?->isFuture()?'Scheduled':'Marked published') }}</span><a class="btn secondary" href="{{ route('admin.episode.edit',[$episode->season->anime,$episode->season,$episode]) }}">Edit</a></div>
@empty
<div class="empty-state">@include('admin.icon',['name'=>'episodes','size'=>28])<strong>No episodes yet</strong><p style="margin:5px 0 12px">Create an anime and season to add your first episode.</p><a href="{{ route('admin.anime.index') }}" class="btn secondary">Manage Anime</a></div>
@endforelse
</section>
<section class="card"><div class="section-title"><h2>Website status</h2></div>
<div class="health-row">@include('admin.icon',['name'=>'shield'])<div class="health-copy"><strong>Search indexing</strong><small>{{ $indexingEnabled?'Production host configured':'Search engine indexing disabled' }}</small></div><span class="health-state {{ !$indexingEnabled?'good':'' }}">{{ $indexingEnabled?'Enabled':'Protected' }}</span></div>
<div class="health-row">@include('admin.icon',['name'=>'layers'])<div class="health-copy"><strong>Featured slider</strong><small>Published seasons with banner</small></div><span class="health-state">{{ $featuredCount }} active</span></div>
<div class="health-row">@include('admin.icon',['name'=>'content'])<div class="health-copy"><strong>Editorial content</strong><small>Characters, guides and articles</small></div><span class="health-state">{{ $articleCount }} items</span></div>
@if(auth()->user()->isAdmin())
<div class="health-row">@include('admin.icon',['name'=>'bell'])<div class="health-copy"><strong>Firebase push</strong><small>Mobile notification setting</small></div><span class="health-state">{{ config('donghua.fcm_enabled')?'Enabled':'Disabled' }}</span></div>
<div class="health-row">@include('admin.icon',['name'=>'chart'])<div class="health-copy"><strong>Advertisements</strong><small>Global display setting</small></div><span class="health-state">{{ config('donghua.ads_enabled')?'Enabled':'Disabled' }}</span></div>
@endif
</section></div>
</main>
@endsection