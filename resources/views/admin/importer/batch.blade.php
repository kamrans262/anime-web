@extends('admin.layout')
@section('title','Import job')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>{{ $batch->anime->title }}</h1><p class="muted">Import job #{{ $batch->id }} · {{ str_replace('_',' ',$batch->status) }}</p></div><a class="btn secondary" href="{{ route('admin.importer.index',['provider'=>$batch->catalog->provider]) }}">Back to importer</a></div>
@if(session('success'))
<div class="success">{{ session('success') }}</div>
@endif
<div class="card" style="margin-bottom:18px">
<h2>Import progress</h2>
<progress max="{{ max(1,$batch->total) }}" value="{{ $batch->total?$batch->processed:1 }}" style="width:100%;accent-color:var(--red)"></progress>
<p>{{ $batch->processed }} / {{ $batch->total }} processed</p>
<div class="grid">
<div><span class="muted">Created</span><div class="stat">{{ $batch->created }}</div></div>
<div><span class="muted">Sources updated</span><div class="stat">{{ $batch->updated }}</div></div>
<div><span class="muted">Skipped</span><div class="stat">{{ $batch->skipped }}</div></div>
<div><span class="muted">Failed</span><div class="stat">{{ $batch->failed }}</div></div>
</div>
<div class="form-actions">
<a class="btn secondary" href="{{ route('admin.importer.batch',$batch) }}">Refresh progress</a>
<a class="btn secondary" href="{{ route('admin.anime.show',$batch->anime) }}">Open anime</a>
<form method="post" action="{{ route('admin.importer.status',$batch) }}">
@csrf
@if(in_array($batch->status,['pending','running'],true))
<button class="btn secondary" name="action" value="cancel">Cancel remaining</button>
@elseif($batch->status==='cancelled')
<button class="btn secondary" name="action" value="resume">Resume</button>
@endif
@if($batch->failed>0 && in_array($batch->status,['cancelled','completed_with_errors'],true))
<button class="btn secondary" name="action" value="retry">Retry failed</button>
@endif
</form></div>
<p class="help">Cancellation leaves already created drafts unchanged. Publishing is handled by the existing anime, season and episode forms.</p>
</div>
<div class="card"><h2>Episode results</h2>
@foreach($items as $item)
<div class="list-row"><div class="list-copy"><strong>Episode {{ $item->number }} · Season ID {{ $item->season_id }}</strong><span class="muted">{{ $item->error }}</span></div><span class="pill">{{ $item->status }}</span></div>
@endforeach
<div class="pagination-simple">
@if($items->previousPageUrl())
<a class="btn secondary" href="{{ $items->previousPageUrl() }}">Previous</a>
@endif
@if($items->nextPageUrl())
<a class="btn secondary" href="{{ $items->nextPageUrl() }}">Next</a>
@endif
</div></div></main>
@endsection
