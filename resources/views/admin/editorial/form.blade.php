@extends('admin.layout')
@section('title',$article?'Edit Content':'Add Content')
@section('content')
<main class="main"><div class="toolbar"><h1>{{ $article?'Edit Content':'Add Content' }}</h1><a class="btn secondary" href="{{ route('admin.content.index') }}">Back</a></div>
@include('admin.catalog.feedback')
<form class="card" method="post" enctype="multipart/form-data" action="{{ $article?route('admin.content.update',$article):route('admin.content.store') }}">@csrf @if($article)@method('PUT')@endif
<div class="form-grid">
<div class="field"><label for="anime_id">Anime *</label><select name="anime_id" id="anime_id" required @disabled($article)><option value="">Choose anime</option>@foreach($animes as $anime)<option value="{{ $anime->id }}" @selected((int)old('anime_id',$selectedAnime)===$anime->id)>{{ $anime->title }}</option>@endforeach</select>@if($article)<input type="hidden" name="anime_id" value="{{ $article->anime_id }}">@endif</div>
<div class="field"><label for="kind">Content type *</label><select name="kind" id="kind" required @disabled($article)>@foreach($kinds as $kind=>$label)<option value="{{ $kind }}" @selected(old('kind',$article?->kind ?? 'guides')===$kind)>{{ $label }}</option>@endforeach</select>@if($article)<input type="hidden" name="kind" value="{{ $article->kind }}">@endif</div>
<div class="field span-two"><label for="title">Title *</label><input name="title" id="title" maxlength="200" required value="{{ old('title',$article?->title) }}"></div>
<div class="field span-two"><label for="summary">Short summary *</label><textarea name="summary" id="summary" maxlength="1000" required>{{ old('summary',$article?->summary) }}</textarea></div>
<div class="field span-two"><label for="body">Content *</label><textarea name="body" id="body" required maxlength="60000" style="min-height:280px">{{ old('body',$article?->body) }}</textarea><span class="help">Write useful, original and verified content. Separate paragraphs with a blank line. Add references where appropriate. HTML is displayed as plain text.</span></div>
@include('admin.catalog.media',['field'=>'image_url','label'=>'Cover image (optional)','record'=>$article])
</div>
@include('admin.catalog.seo',['record'=>$article])
<input type="hidden" name="is_published" value="0"><label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published',$article?->is_published))> Publish content</label>
<button class="btn" type="submit">Save Content</button></form></main>
@endsection