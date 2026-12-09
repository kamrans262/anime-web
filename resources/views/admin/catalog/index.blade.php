@extends('admin.layout')
@section('title','Anime')
@section('content')
<main class="main"><div class="toolbar"><h1>Anime</h1><a class="btn" href="{{ route('admin.anime.create') }}">+ Add Anime</a></div>
@include('admin.catalog.feedback')
<section class="card"><form class="inline-search" method="get"><input name="q" value="{{ $q }}" placeholder="Search anime" aria-label="Search anime"><button class="btn secondary">Search</button></form>
@forelse($animes as $anime)
<div class="list-row">@if($anime->poster_url)<img class="mini-poster" src="{{ $anime->poster_url }}" alt="">@endif
<div class="list-copy"><strong>{{ $anime->title }}</strong><span class="muted">{{ $anime->seasons_count }} seasons · {{ ucfirst($anime->status) }}</span></div>
<span class="pill {{ $anime->is_published ? 'live' : '' }}">{{ $anime->is_published ? 'Published' : 'Draft' }}</span><a class="btn secondary" href="{{ route('admin.anime.show',$anime) }}">Manage</a></div>
@empty<p class="muted">No anime found. Add your first anime to get started.</p>@endforelse
@include('admin.catalog.pagination',['items'=>$animes])
</section></main>
@endsection
