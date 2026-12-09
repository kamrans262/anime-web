@extends('admin.layout')
@section('title','Content')
@section('content')
<main class="main"><div class="toolbar"><h1>Content</h1><a class="btn" href="{{ route('admin.content.create',['anime_id'=>request()->integer('anime_id') ?: null]) }}">+ Add Content</a></div>
<p class="muted">Create original character profiles, cultivation guides, recaps and articles. Link them to the appropriate anime.</p>
@include('admin.catalog.feedback')
<section class="card"><form class="form-grid" method="get"><div class="field"><label for="anime_id">Anime</label><select id="anime_id" name="anime_id"><option value="">All anime</option>@foreach($animes as $anime)<option value="{{ $anime->id }}" @selected(request()->integer('anime_id')===$anime->id)>{{ $anime->title }}</option>@endforeach</select></div><div class="field"><label for="kind">Content type</label><select id="kind" name="kind"><option value="">All types</option>@foreach($kinds as $kind=>$label)<option value="{{ $kind }}" @selected(request()->query('kind')===$kind)>{{ $label }}</option>@endforeach</select></div><div class="field"><button class="btn secondary">Filter</button></div></form>
@forelse($items as $item)<div class="list-row"><div class="list-copy"><strong>{{ $item->title }}</strong><span class="muted">{{ $item->anime->title }} · {{ $kinds[$item->kind] }}</span></div><span class="pill {{ $item->is_published?'live':'' }}">{{ $item->is_published?'Published':'Draft' }}</span><a class="btn secondary" href="{{ route('admin.content.edit',$item) }}">Edit</a></div>@empty<p class="muted">No content yet.</p>@endforelse
@include('admin.catalog.pagination',['items'=>$items])</section></main>
@endsection