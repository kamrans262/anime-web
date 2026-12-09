@extends('admin.layout')
@section('title','Review catalog')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>{{ $catalog->title }}</h1><p class="muted">Review factual episode data and confirm the destination.</p></div><a class="btn secondary" href="{{ route('admin.importer.index',['provider'=>$catalog->provider]) }}">Back to catalog</a></div>
@if($errors->any())
<div class="error"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
<div class="card" style="margin-bottom:18px">
<h2>Destination anime</h2>
@if($catalog->anime)
<p>Saved mapping: <strong>{{ $catalog->anime->title }}</strong></p>
@else
<form method="get" action="{{ route('admin.importer.review',$catalog) }}" class="form-actions">
<select name="anime_id" aria-label="Existing anime"><option value="">Select an existing anime to compare</option>
@foreach($animes as $anime)
<option value="{{ $anime->id }}" @selected($target?->id===$anime->id)>{{ $anime->title }}</option>
@endforeach
</select><button class="btn secondary">Compare</button></form>
<p class="help">If no existing title is selected, you can create a new draft anime.</p>
@endif
<div class="grid">
<div><div class="muted">Missing (same numbering)</div><div class="stat">{{ $summary['missing']??0 }}</div></div>
<div><div class="muted">Existing episodes</div><div class="stat">{{ ($summary['exists']??0)+($summary['draft']??0) }}</div></div>
<div><div class="muted">Excluded previews / uncertain</div><div class="stat">{{ $summary['excluded']??0 }}</div></div>
</div>
</div>
<form class="card" method="post" action="{{ route('admin.importer.queue',$catalog) }}">
@csrf
<input type="hidden" name="digest" value="{{ $digest }}">
@if($target)
<input type="hidden" name="target" value="{{ $target->id }}">
<h2>Import into {{ $target->title }}</h2>
@else
<input type="hidden" name="target" value="new">
<h2>Create new draft anime</h2>
@endif
<p class="muted">Imports are drafts. Existing records are skipped, never overwritten. The current importer preserves source season and episode numbers; if numbering differs, do not import until corrected.</p>
<label class="check"><input type="checkbox" name="all" value="1"> Import all full episodes (otherwise select individual rows)</label>
@foreach($rows as $row)
<div class="list-row">
<div class="list-copy">
<label class="check">
@if(in_array($row['status'],['missing','unmapped'],true))
<input type="checkbox" name="episodes[]" value="{{ $row['season'] }}:{{ $row['number'] }}">
@endif
Season {{ $row['season'] }} · Episode {{ $row['number'] }} <span class="pill" style="margin-left:8px">{{ $row['status'] }}</span>
</label>
<small class="muted">{{ $row['kind'] }} · {{ count($row['sources']) }} candidate sources · {{ $row['title']??'No title supplied' }} · Listed release: {{ $row['release_date']??'Unknown' }}</small>
@if($row['sources'])
<details><summary>Review candidate sources</summary>
@foreach($row['sources'] as $source)
<p style="overflow-wrap:anywhere;font-size:12px">{{ $source['url'] }} · {{ $source['language'] }} · {{ $source['quality'] }}</p>
@endforeach
</details>
@endif
</div></div>
@endforeach
<div class="field"><label class="check"><input type="checkbox" name="numbering_confirmed" value="1" required> I confirm the season and episode numbering matches the destination.</label><label class="check"><input type="checkbox" name="authorize_sources" value="1"> I have verified permission for every selected video source and want to attach them. Leave unchecked to import episode metadata only.</label></div>
<button type="submit" class="btn">Queue draft import</button>
</form></main>
@endsection
