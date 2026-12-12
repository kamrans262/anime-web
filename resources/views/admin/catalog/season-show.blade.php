@extends('admin.layout')
@section('title',$season->title)
@section('content')
<main class="main"><div class="toolbar"><div><a class="muted" href="{{ route('admin.anime.show',$anime) }}">← {{ $anime->title }}</a><h1>{{ $season->title }} · Season {{ $season->number }}</h1><span class="muted">{{ $season->is_published ? 'Published' : 'Draft' }} @if($season->is_featured) · Featured @endif</span></div><a class="btn secondary" href="{{ route('admin.season.edit',[$anime,$season]) }}">Edit Season</a></div>
@include('admin.catalog.feedback')
<section class="card"><div class="toolbar"><h2>Episodes</h2><a class="btn" href="{{ route('admin.episode.create',[$anime,$season]) }}">+ Add Episode</a></div>
<form method="post" action="{{ route('admin.episodes.bulk') }}" data-episode-bulk>@csrf
<input type="hidden" name="season_id" value="{{ $season->id }}"><input type="hidden" name="page" value="{{ $episodes->currentPage() }}">
@if($episodes->isNotEmpty()) @include('admin.catalog.episode-bulk-toolbar') @endif
@forelse($episodes as $episode)<div class="list-row"><input type="checkbox" data-episode-select name="episodes[]" value="{{ $episode->id }}" aria-label="Select episode {{ $episode->number }}"><div class="list-copy"><strong>Episode {{ $episode->number }} {{ $episode->title ? '— '.$episode->title : '' }}</strong><span class="muted">{{ $episode->sources_count }} sources @if($episode->published_at) · {{ $episode->published_at->format('Y-m-d H:i') }} UTC @endif</span></div><span class="pill {{ $episode->is_published && $episode->published_at?->isPast() ? 'live' : '' }}">{{ !$episode->is_published ? 'Draft' : ($episode->published_at?->isFuture() ? 'Scheduled' : 'Published') }}</span><a class="btn secondary" href="{{ route('admin.episode.edit',[$anime,$season,$episode]) }}">Edit</a></div>
@empty<p class="muted">No episodes yet. Add your first episode.</p>@endforelse
</form>
@include('admin.catalog.pagination',['items'=>$episodes])</section></main>
@endsection
