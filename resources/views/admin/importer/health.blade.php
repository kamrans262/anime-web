@extends('admin.layout')
@section('title','Source health')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>Source health</h1><p class="muted">Review existing authorized embeds without modifying publication status.</p></div><a class="btn secondary" href="{{ route('admin.importer.index') }}">Back to importer</a></div>
@if(session('success'))
<div class="success">{{ session('success') }}</div>
@endif
<div class="card">
<p class="muted">YouTube and Dailymotion checks use official oEmbed metadata endpoints. A successful response is not proof of playback availability or rights. Rumble requires manual review. No source is deleted automatically.</p>
@forelse($sources as $source)
@php($check=$checks->get($source->id))
@php($valid=$check && hash_equals($check->fingerprint,\App\Services\Importer\SourceHealth::fingerprint($source)))
<div class="list-row"><div class="list-copy"><strong>{{ $source->episode->season->anime->title }} · S{{ $source->episode->season->number }} E{{ $source->episode->number }}</strong><span class="muted">{{ ucfirst($source->provider) }} · {{ $valid?str_replace('_',' ',$check->status):'Not checked' }} @if($valid) · {{ $check->checked_at }} UTC @endif</span></div>
<form method="post" action="{{ route('admin.importer.health.check',$source) }}">
@csrf
<button class="btn secondary">Check metadata</button>
</form>
<a class="btn secondary" href="{{ route('admin.episode.edit',[$source->episode->season->anime,$source->episode->season,$source->episode]) }}">Review episode</a>
</div>
@empty
<div class="empty-state">No authorized video sources yet.</div>
@endforelse
<div class="pagination-simple">
@if($sources->previousPageUrl())
<a class="btn secondary" href="{{ $sources->previousPageUrl() }}">Previous</a>
@endif
@if($sources->nextPageUrl())
<a class="btn secondary" href="{{ $sources->nextPageUrl() }}">Next</a>
@endif
</div>
</div></main>
@endsection
