@extends('admin.layout')
@section('title','Episodes')
@section('content')
<main class="main"><div class="toolbar"><h1>Episodes</h1><a class="btn" href="{{ route('admin.anime.index') }}">Choose Anime to Add Episode</a></div>
@include('admin.catalog.feedback')
<section class="card"><form method="post" action="{{ route('admin.episodes.bulk') }}" data-episode-bulk>@csrf
<input type="hidden" name="page" value="{{ $episodes->currentPage() }}">
@if($episodes->isNotEmpty()) @include('admin.catalog.episode-bulk-toolbar') @endif
@forelse($episodes as $episode)<div class="list-row"><input type="checkbox" data-episode-select name="episodes[]" value="{{ $episode->id }}" aria-label="Select episode {{ $episode->number }} of {{ $episode->season->anime->title }}"><div class="list-copy"><strong>{{ $episode->season->anime->title }} · Season {{ $episode->season->number }} · Episode {{ $episode->number }}</strong><span class="muted">{{ $episode->sources_count }} video sources</span></div><span class="pill">{{ !$episode->is_published ? 'Draft' : ($episode->published_at?->isFuture() ? 'Scheduled' : 'Published') }}</span><a class="btn secondary" href="{{ route('admin.episode.edit',[$episode->season->anime,$episode->season,$episode]) }}">Edit</a></div>@empty<p class="muted">No episodes yet.</p>@endforelse
</form>
@include('admin.catalog.pagination',['items'=>$episodes])</section></main>
@endsection
