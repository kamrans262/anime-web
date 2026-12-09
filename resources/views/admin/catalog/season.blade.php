@extends('admin.layout')
@section('title',$season ? 'Edit Season' : 'Add Season')
@section('content')
<main class="main"><div class="toolbar"><div><a class="muted" href="{{ route('admin.anime.show',$anime) }}">{{ $anime->title }}</a><h1>{{ $season ? 'Edit Season' : 'Add Season' }}</h1></div><a class="btn secondary" href="{{ route('admin.anime.show',$anime) }}">Back</a></div>
@include('admin.catalog.feedback')
<form class="card" method="post" enctype="multipart/form-data" action="{{ $season ? route('admin.season.update',[$anime,$season]) : route('admin.season.store',$anime) }}">@csrf @if($season)@method('PUT')@endif
<div class="form-grid">
<div class="field"><label for="number">Season number *</label><input id="number" type="number" min="1" max="999" name="number" required value="{{ old('number',$season?->number ?? ($anime->seasons()->max('number')+1)) }}" @readonly($season)></div>
<div class="field"><label for="title">Season title *</label><input id="title" name="title" required value="{{ old('title',$season?->title ?? $anime->title) }}"></div>
<div class="field span-two"><label for="description">Season synopsis</label><textarea id="description" name="description">{{ old('description',$season?->description) }}</textarea></div>
<div class="field"><label for="status">Release status</label><select id="status" name="status">@foreach(['upcoming','ongoing','completed'] as $status)<option value="{{ $status }}" @selected(old('status',$season?->status ?? 'ongoing')===$status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
@include('admin.catalog.media',['field'=>'poster_url','label'=>'Season poster (optional)','record'=>$season])
@include('admin.catalog.media',['field'=>'banner_url','label'=>'Wide hero banner','record'=>$season])
</div>
<details @if(old('release_day',$season?->release_day)) open @endif><summary>Weekly release schedule (optional)</summary><div class="form-grid" style="margin-top:12px">
<div class="field"><label for="release_day">Day</label><select id="release_day" name="release_day"><option value="">Not scheduled</option>@foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $i=>$day)<option value="{{ $i+1 }}" @selected((int)old('release_day',$season?->release_day)===$i+1)>{{ $day }}</option>@endforeach</select></div>
<div class="field"><label for="release_time">Time</label><input id="release_time" type="time" name="release_time" value="{{ old('release_time',$season?->release_time) }}"></div>
<div class="field"><label for="release_timezone">Timezone</label><input id="release_timezone" name="release_timezone" value="{{ old('release_timezone',$season?->release_timezone ?? 'Asia/Shanghai') }}"><span class="help">Example: Asia/Shanghai, UTC or Asia/Karachi.</span></div></div></details>
<input type="hidden" name="is_published" value="0"><label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published',$season?->is_published))> Publish season</label>
<input type="hidden" name="is_featured" value="0"><label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured',$season?->is_featured))> Feature this season in hero slider</label>
<div class="field"><label for="featured_order">Featured order (lower appears first)</label><input id="featured_order" type="number" min="0" max="9999" name="featured_order" value="{{ old('featured_order',$season?->featured_order ?? 0) }}"></div>
@include('admin.catalog.seo',['record'=>$season])
<button class="btn" type="submit">Save Season</button></form></main>
@endsection
