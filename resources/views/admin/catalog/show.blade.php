@extends('admin.layout')
@section('title',$anime->title)
@section('content')
<main class="main"><div class="toolbar"><div><a class="muted" href="{{ route('admin.anime.index') }}">← Anime</a><h1>{{ $anime->title }}</h1><span class="muted">{{ $anime->is_published ? 'Published' : 'Draft' }} · {{ $anime->slug }}</span></div><a class="btn secondary" href="{{ route('admin.anime.edit',$anime) }}">Edit Anime</a></div>
@include('admin.catalog.feedback')
@if($anime->catalog_details)
<section class="card" style="margin-bottom:18px"><h2>Anime metadata</h2><div class="form-grid">
@foreach(['scope'=>'Scope','season_number'=>'Source season','format'=>'Format','release_date'=>'Release date','country'=>'Country','language'=>'Language','subtitles'=>'Subtitles','network'=>'Network / producer','duration_minutes'=>'Duration (minutes)','episode_count'=>'Reported episode count'] as $key=>$label)
@if(filled($anime->catalog_details[$key]??null))<div><span class="muted">{{ $label }}</span><p>{{ $anime->catalog_details[$key] }}</p></div>@endif
@endforeach
</div></section>
@endif
<section class="card"><div class="toolbar"><h2>Seasons</h2><a class="btn" href="{{ route('admin.season.create',$anime) }}">+ Add Season</a></div>
@forelse($anime->seasons as $season)<div class="list-row"><div class="list-copy"><strong>Season {{ $season->number }} — {{ $season->title }}</strong><span class="muted">{{ $season->episodes_count }} episodes · {{ $season->is_published ? 'Published' : 'Draft' }}</span></div>@if($season->is_featured)<span class="pill live">Featured</span>@endif<a class="btn secondary" href="{{ route('admin.season.show',[$anime,$season]) }}">Manage Episodes</a><a class="btn secondary" href="{{ route('admin.season.edit',[$anime,$season]) }}">Edit</a></div>
@empty<p class="muted">Add a season before adding episodes.</p>@endforelse</section><section class="card next"><div class="toolbar"><h2>Articles, Characters &amp; Guides</h2><a class="btn secondary" href="{{ route('admin.content.index',['anime_id'=>$anime->id]) }}">Manage Content</a><a class="btn" href="{{ route('admin.content.create',['anime_id'=>$anime->id]) }}">+ Add Content</a></div></section></main>
@endsection
