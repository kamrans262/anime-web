@extends('admin.layout')
@section('title','Authorized source discovery')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>{{ $catalog->title }}</h1><p class="muted">Authorized source candidate discovery</p></div><a class="btn secondary" href="{{ route('admin.importer.review',$catalog) }}">Review catalog & sources</a></div>
@if(session('success'))
<div class="success">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="error"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
<div class="card">
<p>Only explicit supported official embed URLs in approved episode-page markup are considered. Hidden player data, scripts, direct downloads and access restrictions are not processed. Subtitle and quality are unknown until verified.</p>
<p>{{ $eligible }} reviewed episode-page paths are eligible. Existing sources are retained, with a maximum of {{ \App\Services\Catalog\VideoProvider::MAX_SOURCES }} candidates per episode.</p>
@if($job)
<div class="grid">
<div><span class="muted">Processed</span><div class="stat">{{ $job->processed }} / {{ $job->total }}</div></div>
<div><span class="muted">Episodes with candidates</span><div class="stat">{{ $job->found }}</div></div>
<div><span class="muted">New candidate links</span><div class="stat">{{ $job->added }}</div></div>
</div>
<p><strong>{{ ucfirst($job->status) }}</strong> · {{ $job->empty }} without candidates · {{ $job->truncated }} over capacity · {{ $job->message }}</p>
@endif
@if($job && $job->status==='pending')
<form method="post" action="{{ route('admin.importer.website.media.cancel',$catalog) }}">
@csrf
<button class="btn secondary">Cancel remaining scan</button>
</form>
@elseif($enabled && $eligible)
<form method="post" action="{{ route('admin.importer.website.media.start',$catalog) }}">
@csrf
<div class="form-grid">
<div class="field"><label>Source season (optional)</label><select name="season"><option value="">All reviewed seasons</option>
@foreach($catalog->payload['seasons'] as $season)
<option value="{{ $season['number'] }}">Season {{ $season['number'] }}</option>
@endforeach
</select></div>
<div class="field"><label>From episode (optional)</label><input type="number" name="from" min="1" max="100000"></div>
<div class="field"><label>Through episode (optional)</label><input type="number" name="to" min="1" max="100000"></div>
</div>
<label class="check"><input type="checkbox" name="confirmed" value="1" required> I have verified permission for automated access to these episode pages and discovery of reusable official media sources.</label>
<button class="btn">Queue authorized source discovery</button>
</form>
@else
<p class="help">Media discovery is disabled or there are no reviewed episode-page paths. Reinspect and confirm the series to save paths. A server operator must establish separate media discovery permission.</p>
@endif
<p class="help">The scheduler checks every five seconds, with one page request at a time per provider and a 5–10 second default cooldown. Source policies and backoff may require longer waits. Failures and repeated empty results stop the job. Nothing is published or attached to the public catalog automatically. Review and explicitly authorize the discovered sources in the existing import workflow.</p>
</div></main>
@endsection
