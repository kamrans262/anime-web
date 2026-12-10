@extends('admin.layout')
@section('title','Catalog discovery jobs')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>Catalog discovery jobs</h1><p class="muted">Find titles across permitted catalog pages, without importing unreviewed releases.</p></div><a class="btn secondary" href="{{ route('admin.importer.website',['provider'=>$provider]) }}">Website discovery</a></div>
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
<div class="card" style="margin-bottom:18px">
<div class="form-actions">
@foreach($providers as $id=>$name)
<a class="btn {{ $provider===$id?'':'secondary' }}" href="{{ route('admin.importer.website.catalog',['provider'=>$id]) }}">{{ $name }}</a>
@endforeach
</div>
@if($job)
<p style="margin-top:16px"><strong>{{ ucfirst($job->status) }}</strong> · {{ $job->pages_scanned }} / {{ $job->page_limit }} requested pages · {{ $job->message }}</p>
@endif
@if($job && $job->status==='pending')
<form method="post" action="{{ route('admin.importer.website.catalog.cancel') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}"><button class="btn secondary">Cancel scan</button>
</form>
@elseif($available)
<form method="post" action="{{ route('admin.importer.website.catalog.start') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<div class="field"><label>Maximum pages to inspect</label><input type="number" name="pages" min="1" max="{{ config('importer.websites.'.$provider.'.pagination')?100:1 }}" value="{{ config('importer.websites.'.$provider.'.pagination')?10:1 }}" required></div>
<button class="btn">Queue catalog discovery</button>
</form>
@else
<p class="help">No verified permitted catalog index is configured.</p>
@endif
<p class="help">At most one page per scheduler run. Repeated pages, errors and denied requests stop the job. Existing candidates are retained; reaching a page limit does not certify complete coverage.</p>
</div>
<div class="card">
<h2>Discovered titles · {{ $candidates->total() }}</h2>
<form method="get" class="inline-search"><input type="hidden" name="provider" value="{{ $provider }}"><input name="q" value="{{ $q }}" placeholder="Search discovered titles"><button class="btn secondary">Search</button></form>
@forelse($candidates as $row)
@php($catalog=$catalogs->get('web:'.$row->slug))
<div class="list-row"><div class="list-copy"><strong>{{ $row->title }}</strong><small class="muted">{{ $row->slug }} · Last observed {{ $row->seen_at }} UTC</small>
<p class="help">{{ $catalog?($catalog->anime?'Mapped to '.$catalog->anime->title:'Staged, not mapped'):'Unreviewed title; identity not matched' }} @if($row->listed_episode) · Listed episode {{ $row->listed_episode }} (unverified) @endif</p></div>
<form method="post" action="{{ route('admin.importer.website.series') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}"><input type="hidden" name="slug" value="{{ $row->slug }}"><button class="btn secondary">Find episodes</button></form>
</div>
@empty
<div class="empty-state">No catalog candidates discovered.</div>
@endforelse
<div class="pagination-simple">
@if($candidates->previousPageUrl())
<a class="btn secondary" href="{{ $candidates->previousPageUrl() }}">Previous</a>
@endif
@if($candidates->nextPageUrl())
<a class="btn secondary" href="{{ $candidates->nextPageUrl() }}">Next</a>
@endif
</div>
</div></main>
@endsection
