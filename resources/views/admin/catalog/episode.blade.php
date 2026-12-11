@extends('admin.layout')
@section('title',$episode ? 'Edit Episode' : 'Add Episode')
@section('content')
<main class="main"><div class="toolbar"><div><a class="muted" href="{{ route('admin.season.show',[$anime,$season]) }}">{{ $anime->title }} · Season {{ $season->number }}</a><h1>{{ $episode ? 'Edit Episode' : 'Add Episode' }}</h1></div><a class="btn secondary" href="{{ route('admin.season.show',[$anime,$season]) }}">Back</a></div>
@include('admin.catalog.feedback')
<form class="card" method="post" enctype="multipart/form-data" action="{{ $episode ? route('admin.episode.update',[$anime,$season,$episode]) : route('admin.episode.store',[$anime,$season]) }}">@csrf @if($episode)@method('PUT')@endif
<div class="form-grid">
<div class="field"><label for="number">Episode number *</label><input id="number" type="number" min="1" max="100000" name="number" required value="{{ old('number',$episode?->number ?? $next) }}" @readonly($episode)></div>
<div class="field"><label for="title">Episode title (optional)</label><input id="title" name="title" value="{{ old('title',$episode?->title) }}"></div>
<div class="field span-two"><label for="description">Episode description (optional)</label><textarea id="description" name="description">{{ old('description',$episode?->description) }}</textarea></div>
@include('admin.catalog.media',['field'=>'thumbnail_url','label'=>'Episode thumbnail (optional)','record'=>$episode])
</div>
<h2 style="margin-top:24px">Video sources</h2><p class="muted">Paste an authorized Dailymotion, YouTube or Rumble link. Provider is detected automatically. Official player URLs remain visible during playback.</p>
@php($oldSources=old('sources',$episode?->sources->map(fn($s)=>['url'=>$s->source_url,'language'=>$s->language,'quality'=>$s->quality,'rights'=>$s->rights_confirmed,'uploaded_on'=>$s->uploaded_on])->all() ?? []))
@for($i=0;$i<\App\Services\Catalog\VideoProvider::MAX_SOURCES;$i++)
@php($source=$oldSources[$i]??[])
<details class="source-box" data-source-row="{{ $i }}" @if($i===0 || !empty($source['url'])) open @endif><summary>{{ $i===0 ? 'Main video source' : 'Backup source '.$i.' (optional)' }}</summary>
<div class="field"><label for="source-{{ $i }}">Video URL</label><input id="source-{{ $i }}" type="url" name="sources[{{ $i }}][url]" value="{{ $source['url']??'' }}" placeholder="https://..."></div>
<div class="form-grid"><div class="field"><label for="language-{{ $i }}">Subtitle language</label><select id="language-{{ $i }}" name="sources[{{ $i }}][language]">@foreach(['en'=>'English','id'=>'Indonesian','zh'=>'Chinese','other'=>'Other'] as $value=>$label)<option value="{{ $value }}" @selected(($source['language']??'en')===$value)>{{ $label }}</option>@endforeach</select></div>
<div class="field"><label for="quality-{{ $i }}">Quality</label><select id="quality-{{ $i }}" name="sources[{{ $i }}][quality]">@foreach(['auto','480p','720p','1080p','4k'] as $quality)<option value="{{ $quality }}" @selected(($source['quality']??'auto')===$quality)>{{ $quality }}</option>@endforeach</select></div></div>
<div class="field"><label for="uploaded-{{ $i }}">Original video upload date (optional)</label><input id="uploaded-{{ $i }}" type="date" name="sources[{{ $i }}][uploaded_on]" value="{{ $source['uploaded_on']??'' }}"><span class="help">Enter only the verified upload date of this exact video, for video search metadata.</span></div>
<input type="hidden" name="sources[{{ $i }}][rights]" value="0"><label class="check"><input type="checkbox" name="sources[{{ $i }}][rights]" value="1" @checked($source['rights']??false)> I have permission to use this video.</label></details>
@endfor
<button type="button" id="add-server" class="btn secondary" hidden>Add another server</button>
<script>
(()=>{
 const rows=Array.from(document.querySelectorAll('[data-source-row]')),add=document.getElementById('add-server');
 const last=rows.reduce((n,row,i)=>row.querySelector('input[type=url]').value.trim()?i:n,-1);
 let shown=Math.min(rows.length,Math.max(3,last+1));
 const update=()=>{rows.forEach((row,i)=>{row.hidden=i>=shown;row.querySelectorAll('input,select').forEach(el=>el.disabled=i>=shown)});add.hidden=shown>=rows.length;};
 add.addEventListener('click',()=>{if(shown>=rows.length)return;shown++;update();const row=rows[shown-1];row.open=true;row.querySelector('input[type=url]').focus();});
 update();
})();
</script>
<details @if(old('published_at',$episode?->published_at)) open @endif><summary>Schedule publishing (optional)</summary><div class="field"><label for="published_at">Release date and time (UTC)</label><input type="datetime-local" id="published_at" name="published_at" value="{{ old('published_at',$episode?->published_at?->format('Y-m-dTH:i')) }}"><span class="help">Leave blank to publish now. A future date delays public availability automatically.</span></div></details>
@include('admin.catalog.seo',['record'=>$episode])
<input type="hidden" name="is_published" value="0"><label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published',$episode?->is_published))> Publish episode (or schedule for the selected date)</label>
<button class="btn" type="submit">Save Episode</button>
</form></main>
@endsection
