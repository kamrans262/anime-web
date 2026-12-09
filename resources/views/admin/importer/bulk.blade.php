@extends('admin.layout')
@section('title','Bulk anime import')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>Bulk anime import</h1><p class="muted">Review up to five titles and 1,000 full episodes in one operation.</p></div><a class="btn secondary" href="{{ route('admin.importer.index',['provider'=>'all']) }}">Back to catalog</a></div>
@if($errors->any())
<div class="error"><ul>
@foreach($errors->all() as $error)
<li>{{ $error }}</li>
@endforeach
</ul></div>
@endif
<form class="card" method="post" action="{{ route('admin.importer.bulk.queue') }}">
@csrf
<p>Only factual metadata and episode numbers are included in this bulk operation. Use individual review for licensed images, descriptions, video sources, new mappings or episode offsets.</p>
@foreach($catalogs as $catalog)
@php($review=$reviews[$catalog->id])
<div class="source-box">
<h3>{{ $catalog->title }}</h3>
<p class="muted">{{ $catalog->provider }} · {{ $review['full'] }} full episodes · {{ count($catalog->payload['seasons']) }} source seasons</p>
<input type="hidden" name="items[{{ $loop->index }}][id]" value="{{ $catalog->id }}">
<input type="hidden" name="items[{{ $loop->index }}][digest]" value="{{ $review['digest'] }}">
<label for="target-{{ $catalog->id }}">Destination</label>
<select id="target-{{ $catalog->id }}" name="items[{{ $loop->index }}][target]">
<option value="skip">Skip this title</option>
@if(!$review['conflict'])
@if($catalog->anime)
<option value="{{ $catalog->anime->id }}">Sync {{ $catalog->anime->title }} (saved mapping)</option>
@elseif(!$review['matches'])
<option value="new">Create new draft anime (same numbering)</option>
@endif
@endif
</select>
@if($review['matches'])
<p class="help">Potential duplicate: {{ implode(', ',array_column($review['matches'],'title')) }}. Confirm in individual review.</p>
@endif
@if($review['conflict'])
<p class="help">Numbering conflict. Review this title individually.</p>
@endif
<a class="btn secondary" href="{{ route('admin.importer.review',$catalog) }}">Individual review</a>
</div>
@endforeach
<label class="check"><input type="checkbox" name="numbering_confirmed" value="1" required> I confirm the selected anime identities and source-to-destination numbering.</label>
<button class="btn">Queue selected draft imports</button>
</form></main>
@endsection
