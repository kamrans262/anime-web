@extends('admin.layout')
@section('title','Importer alerts')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>Importer alerts</h1><p class="muted">Missing episodes from authorized feeds and unverified website listing candidates. Historical alerts may already have been resolved.</p></div><a class="btn secondary" href="{{ route('admin.importer.index') }}">Back to importer</a></div>
@if(session('success'))
<div class="success">{{ session('success') }}</div>
@endif
<div class="card">
<form method="post" action="{{ route('admin.importer.alerts.read') }}">
@csrf
<button class="btn secondary">Mark all as read</button> <a class="btn secondary" href="{{ route('admin.importer.push') }}">Browser notifications</a>
</form>
@forelse($alerts as $alert)
<div class="list-row"><div class="list-copy"><strong>{{ $alert->title }} · S{{ $alert->source_season }} E{{ $alert->source_episode }}</strong><span class="muted">{{ $alert->provider }} · {{ $alert->kind==='website_candidate'?'Unverified website listing':'Confirmed feed listing' }} · {{ $alert->created_at }} · {{ $alert->read_at?'Read':'Unread' }}</span></div>@if($alert->kind==='website_candidate')
<a class="btn secondary" href="{{ route('admin.importer.website',['provider'=>$alert->provider,'slug'=>substr($alert->external_key,4)]) }}">Inspect current listing</a>
@else
<a class="btn secondary" href="{{ route('admin.importer.review',$alert->catalog_id) }}">Review current catalog</a>
@endif</div>
@empty
<div class="empty-state">No missing episode alerts yet.</div>
@endforelse
<div class="pagination-simple">
@if($alerts->previousPageUrl())
<a class="btn secondary" href="{{ $alerts->previousPageUrl() }}">Previous</a>
@endif
@if($alerts->nextPageUrl())
<a class="btn secondary" href="{{ $alerts->nextPageUrl() }}">Next</a>
@endif
</div></div></main>
@endsection
