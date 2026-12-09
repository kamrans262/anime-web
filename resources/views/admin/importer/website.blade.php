@extends('admin.layout')
@section('title','Website discovery')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>Website discovery</h1><p class="muted">Factual catalog and episode-number candidates, separate from licensed playback feeds.</p></div><a class="btn secondary" href="{{ route('admin.importer.index',['provider'=>$provider]) }}">Back to importer</a></div>
@if($errors->any())
<div class="error"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
<div class="card" style="margin-bottom:18px">
<div class="toolbar"><h2>Website</h2><a class="btn secondary" href="{{ route('admin.importer.website.catalog',['provider'=>$provider]) }}">Catalog discovery jobs</a></div>
<div class="form-actions">
@foreach($providers as $id=>$name)
<a class="btn {{ $provider===$id?'':'secondary' }}" href="{{ route('admin.importer.website',['provider'=>$id]) }}">{{ $name }}</a>
@endforeach
</div>
@if(!$enabled)
<p class="muted" style="margin-top:16px">Website browsing is disabled. A server operator must establish permission and configure this provider. Live page compatibility has not been certified.</p>
@else
<p class="help">Requests are limited to one document per minute per provider. Robots restrictions are checked. No video players or media URLs are retrieved.</p>
@if(config('importer.websites.'.$provider.'.catalog'))
<form method="post" action="{{ route('admin.importer.website.browse') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<div class="field"><label for="page">Catalog page</label><input id="page" type="number" name="page" min="1" max="{{ config('importer.websites.'.$provider.'.pagination')?100:1 }}" value="{{ $page }}" required></div>
<button class="btn">Browse catalog</button>
</form>
@else
<p class="muted">The catalog index is not verified for this website. Only the observed series path is available for testing.</p>
@endif
<form method="post" action="{{ route('admin.importer.website.series') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<div class="field"><label for="slug">Series identifier from its public series page</label><input id="slug" name="slug" value="{{ $slug }}" placeholder="example-title" required maxlength="151" pattern="[a-z0-9][a-z0-9-]*"></div>
<button class="btn secondary">Inspect series</button>
</form>
@endif
</div>
@if($titles)
<div class="card" style="margin-bottom:18px">
<h2>Catalog candidates</h2>
@foreach($titles as $title)
<div class="list-row"><div class="list-copy"><strong>{{ $title['title'] }}</strong><small class="muted">{{ $title['slug'] }} @if($title['latest_candidate']) · Listed episode {{ $title['latest_candidate'] }} (unverified) @endif</small></div>
<form method="post" action="{{ route('admin.importer.website.series') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<input type="hidden" name="slug" value="{{ $title['slug'] }}">
<button class="btn secondary">Inspect series</button></form></div>
@endforeach
</div>
@endif
@if($series)
<form class="card" method="post" action="{{ route('admin.importer.website.stage') }}">
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<h2>{{ $series['title'] }}</h2>
@if(isset($series['source_season']))
<p class="help">Rendered source season: {{ $series['source_season'] }}. Only this visible season was inspected; numbered buttons are not proof of release or playback availability.</p>
@endif
<p class="muted">{{ count($series['episodes']) }} conservative number candidates. {{ collect($comparison)->where('status','missing')->count() }} mapped missing candidates (unmapped titles are not compared). {{ $series['conflicts'] }} duplicate-number conflicts excluded. Missing or dynamic listings are not inferred.</p>
<div class="form-grid">
<div class="field"><label>Source season number</label><input type="number" name="season" value="{{ $sourceSeason??1 }}" min="1" max="999" required></div>
<div class="field"><label>Type</label><select name="type"><option value="series">Series</option><option value="movie">Movie</option></select></div>
<div class="field"><label>Status</label><select name="status"><option value="ongoing">Ongoing</option><option value="completed">Completed</option><option value="upcoming">Upcoming</option></select></div>
</div>
<label class="check"><input type="checkbox" name="all" value="1"> Select all verified full episodes in the listing</label>
@foreach($series['episodes'] as $episode)
<div class="list-row"><label class="check"><input type="checkbox" name="episodes[]" value="{{ $episode['number'] }}"> Episode {{ $episode['number'] }}</label>
@if(isset($comparison[$episode['number']]))
<span class="pill">{{ $comparison[$episode['number']]['status']==='missing'?'Missing candidate':'Already recorded' }} · S{{ $comparison[$episode['number']]['destination_season'] }} E{{ $comparison[$episode['number']]['destination_number'] }}</span>
@endif
<small class="muted" style="overflow-wrap:anywhere">{{ $episode['path'] }}</small></div>
@endforeach
<p class="help">Selecting none creates a title-only snapshot. For large lists use select-all or smaller selections to avoid PHP input limits.</p>
<label class="check"><input type="checkbox" name="confirmed" value="1" required> I have checked the selected numbers against the series and confirmed that these are full episodes and factual metadata may be reused.</label>
<button class="btn">Stage reviewed catalog</button>
</form>
@endif
</main>
@endsection
