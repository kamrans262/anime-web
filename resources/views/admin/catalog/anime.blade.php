@extends('admin.layout')
@section('title',$anime ? 'Edit Anime' : 'Add Anime')
@section('content')
<main class="main"><div class="toolbar"><h1>{{ $anime ? 'Edit Anime' : 'Add Anime' }}</h1><a class="btn secondary" href="{{ $anime ? route('admin.anime.show',$anime) : route('admin.anime.index') }}">Back</a></div>
@include('admin.catalog.feedback')
<form class="card" method="post" enctype="multipart/form-data" action="{{ $anime ? route('admin.anime.update',$anime) : route('admin.anime.store') }}">@csrf @if($anime)@method('PUT')@endif
<div class="form-grid">
<div class="field"><label for="title">Anime title *</label><input id="title" name="title" required maxlength="200" value="{{ old('title',$anime?->title) }}"></div>
<div class="field"><label for="original_title">Original title</label><input id="original_title" name="original_title" value="{{ old('original_title',$anime?->original_title) }}"></div>
<div class="field span-two"><label for="aliases">Alternative names</label><input id="aliases" name="aliases" value="{{ old('aliases',$anime?->aliases) }}" placeholder="Other English names or Chinese title"></div>
<div class="field span-two"><label for="description">Synopsis</label><textarea id="description" name="description">{{ old('description',$anime?->description) }}</textarea><span class="help">Write an original, accurate description. Required to publish.</span></div>
<div class="field"><label for="type">Type</label><select id="type" name="type">@foreach(['series'=>'Series','movie'=>'Movie'] as $value=>$label)<option value="{{ $value }}" @selected(old('type',$anime?->type ?? 'series')===$value)>{{ $label }}</option>@endforeach</select></div>
<div class="field"><label for="status">Release status</label><select id="status" name="status">@foreach(['upcoming','ongoing','completed'] as $status)<option value="{{ $status }}" @selected(old('status',$anime?->status ?? 'ongoing')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
<div class="field"><label for="release_year">Release year</label><input id="release_year" type="number" name="release_year" min="1900" max="2100" value="{{ old('release_year',$anime?->release_year) }}"></div>
<div class="field"><label for="studio">Studio</label><input id="studio" name="studio" list="studios" value="{{ old('studio',$anime?->studio?->name) }}"><datalist id="studios">@foreach($studios as $name)<option value="{{ $name }}">@endforeach</datalist></div>
<div class="field span-two"><label for="genres">Genres</label><input id="genres" name="genres" value="{{ old('genres',$anime?->genres->pluck('name')->implode(', ')) }}" placeholder="Action, Fantasy, Cultivation"><span class="help">Separate by commas. Existing: {{ $genres->implode(', ') ?: 'None yet' }}</span></div>
@include('admin.catalog.media',['field'=>'poster_url','label'=>'Poster','record'=>$anime])
</div>
@include('admin.catalog.seo',['record'=>$anime])
<input type="hidden" name="is_published" value="0"><label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published',$anime?->is_published))> Publish anime</label>
<div class="form-actions"><button class="btn" type="submit">Save Anime</button></div>
</form></main>
@endsection
