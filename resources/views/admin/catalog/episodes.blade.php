@extends('admin.layout')
@section('title','Episodes')
@section('content')
<main class="main"><div class="toolbar"><h1>Episodes</h1><a class="btn" href="{{ route('admin.anime.index') }}">Choose Anime to Add Episode</a></div>
@include('admin.catalog.feedback')
<section class="card" style="margin-bottom:16px">
<div class="toolbar" style="flex-wrap:wrap;gap:12px">
<form method="get" action="{{ route('admin.episodes.index') }}" class="inline-search" style="flex-wrap:wrap">
<label for="episode-anime-filter">Filter by anime</label>
<select id="episode-anime-filter" name="anime_id" onchange="this.form.submit()">
<option value="">All anime</option>
@foreach($animes as $anime)<option value="{{ $anime->id }}" @selected($selectedAnime?->id===$anime->id)>{{ $anime->title }}</option>@endforeach
</select><button type="submit" class="btn secondary">Filter</button>
</form>
@if($selectedAnime && $episodes->total()>0)
<form method="post" action="{{ route('admin.episodes.bulk') }}" data-publish-anime data-anime-title="{{ $selectedAnime->title }}" data-total="{{ $episodes->total() }}">@csrf
<input type="hidden" name="anime_id" value="{{ $selectedAnime->id }}"><input type="hidden" name="scope" value="anime">
<button class="btn" type="submit" name="action" value="publish" @disabled(!$selectedAnime->is_published)>Publish all episodes ({{ $episodes->total() }})</button>
</form>
@endif
</div>
@if($selectedAnime)
<p class="help">{{ $episodes->total() }} episodes across all seasons and pages of {{ $selectedAnime->title }}. @if(!$selectedAnime->is_published) Publish the anime first. @else Scheduled release dates are preserved; episodes without an authorized supported video source are skipped. @endif</p>
@endif
</section>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const form=document.querySelector('[data-publish-anime]');if(!form)return;
 form.addEventListener('submit',event=>{
  if(!window.confirm('Publish all eligible episodes ('+form.dataset.total+' total) of '+form.dataset.animeTitle+' across all seasons and pages?'))event.preventDefault();
 });
});
</script>
<section class="card"><form method="post" action="{{ route('admin.episodes.bulk') }}" data-episode-bulk>@csrf
<input type="hidden" name="page" value="{{ $episodes->currentPage() }}">
@if($selectedAnime)<input type="hidden" name="anime_id" value="{{ $selectedAnime->id }}">@endif
@if($episodes->isNotEmpty()) @include('admin.catalog.episode-bulk-toolbar') @endif
@forelse($episodes as $episode)<div class="list-row"><input type="checkbox" data-episode-select name="episodes[]" value="{{ $episode->id }}" aria-label="Select episode {{ $episode->number }} of {{ $episode->season->anime->title }}"><div class="list-copy"><strong>{{ $episode->season->anime->title }} · Season {{ $episode->season->number }} · Episode {{ $episode->number }}</strong><span class="muted">{{ $episode->sources_count }} video sources</span></div><span class="pill">{{ !$episode->is_published ? 'Draft' : ($episode->published_at?->isFuture() ? 'Scheduled' : 'Published') }}</span><a class="btn secondary" href="{{ route('admin.episode.edit',[$episode->season->anime,$episode->season,$episode]) }}">Edit</a></div>@empty<p class="muted">No episodes yet.</p>@endforelse
</form>
@include('admin.catalog.pagination',['items'=>$episodes])</section></main>
@endsection
