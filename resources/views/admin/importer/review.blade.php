@extends('admin.layout')
@section('title','Review catalog')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>{{ $catalog->title }}</h1><p class="muted">Review factual episode data and confirm the destination.</p></div><a class="btn secondary" href="{{ route('admin.importer.index',['provider'=>$catalog->provider]) }}">Back to catalog</a></div>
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
@if(str_starts_with($catalog->external_key,'web:'))
<div class="card" style="margin-bottom:18px">
<h2>Video servers</h2>
<p class="muted">Official source candidates, not verified playback. Existing links are retained.</p>
@if($mediaJob)
<p id="media-progress" role="status" aria-live="polite">{{ ucfirst($mediaJob->status) }} · {{ $mediaJob->processed }} / {{ $mediaJob->total }} pages checked · {{ $mediaJob->found }} with candidates · {{ $mediaJob->added }} new links</p>
<progress id="media-progress-bar" value="{{ $mediaJob->processed }}" max="{{ max(1,$mediaJob->total) }}" style="width:100%"></progress>
@if($mediaJob->message)
<p class="help">{{ $mediaJob->message }}</p>
@endif
@if($mediaJob->truncated)
<p class="help">{{ $mediaJob->truncated }} candidate links exceeded the source limit.</p>
@endif
@endif
@if($mediaJob && $mediaJob->status==='pending')
<form method="post" action="{{ route('admin.importer.website.media.cancel',$catalog) }}">
@csrf
<input type="hidden" name="return_to" value="review">
<button class="btn secondary">Cancel remaining scan</button>
</form>
<div style="margin-top:14px">
@foreach($rows as $row)
<div class="list-row"><strong>Episode {{ $row['number'] }}</strong><span class="muted" data-media-key="{{ $row['season'] }}:{{ $row['number'] }}">{{ count($row['sources']) }} video sources · {{ $mediaStates[$row['season'].':'.$row['number']]??'Not selected' }}</span></div>
@endforeach
</div>
<script>
(()=>{
const url={{ \Illuminate\Support\Js::from(route('admin.importer.website.media.status',$catalog,false)) }};
const progress=document.getElementById('media-progress'),bar=document.getElementById('media-progress-bar');
async function poll(){
try{
const response=await fetch(url,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store'});
if(response.status===401||response.status===403){progress.textContent='Session expired. Reload the page.';return;}
if(!response.ok)throw Error();
const data=await response.json();
if(data.status!=='pending'){location.reload();return;}
progress.textContent=data.processed+' / '+data.total+' pages checked · '+data.found+' with candidates · '+data.added+' new links';
bar.value=data.processed;bar.max=Math.max(1,data.total);
document.querySelectorAll('[data-media-key]').forEach(row=>{const key=row.dataset.mediaKey;row.textContent=(data.counts[key]??0)+' video sources · '+(data.states[key]??'Not selected')});
}catch{progress.textContent='Status temporarily unavailable. Retrying.';}
setTimeout(poll,5000);
}
setTimeout(poll,5000);
})();
</script>
@elseif($mediaEnabled && $mediaEligible)
<form method="post" action="{{ route('admin.importer.website.media.start',$catalog) }}">
@csrf
<input type="hidden" name="return_to" value="review">
<label class="check"><input type="checkbox" name="confirmed" value="1" required> I have permission to discover and reuse official video sources.</label>
<button class="btn secondary">Scan video sources</button>
</form>
@else
<p class="help">Video source discovery is not configured or no reviewed episode paths are available.</p>
@endif
</div>
@endif
@if(!$mediaJob || $mediaJob->status!=='pending')
<div class="card" style="margin-bottom:18px">
<h2>Destination anime</h2>
@if($catalog->anime)
<p>Saved mapping: <strong>{{ $catalog->anime->title }}</strong></p>
@endif
<form method="get" action="{{ route('admin.importer.review',$catalog) }}">
@if(!$catalog->anime)
<label for="anime_id">Existing anime (optional)</label><select id="anime_id" name="anime_id" aria-label="Existing anime"><option value="">Select an existing anime to compare</option>
@foreach($animes as $anime)
<option value="{{ $anime->id }}" @selected($target?->id===$anime->id)>{{ $anime->title }}</option>
@endforeach
</select>
<p class="help">If no existing title is selected, you can create a new draft anime.</p>
@if($suggestions)
<div class="source-box"><strong>Possible existing anime matches</strong>
@foreach($suggestions as $match)
<p>{{ $match['title'] }} · {{ $match['year']??'Unknown year' }} @if($match['year_conflict']) (year differs; verify) @endif <a class="btn secondary" href="{{ route('admin.importer.review',['catalog'=>$catalog->id,'anime_id'=>$match['id']]) }}">Compare</a></p>
@endforeach
<p class="help">Matches are suggestions only; confirm identity and numbering.</p></div>
@endif
@endif
<details><summary>Advanced: season and episode numbering</summary>
<p class="help">Destination episode = source episode + offset. For example, source episode 101 with offset -100 becomes episode 1. Saved mappings cannot be changed after import.</p>
@foreach($catalog->payload['seasons'] as $season)
@php($sourceNumber=$season['number'])
<div class="form-grid" style="margin:10px 0">
<div class="field"><label>Source season {{ $sourceNumber }} → destination season</label><input type="number" min="1" max="999" name="mapping[{{ $sourceNumber }}][season]" value="{{ $mapping[$sourceNumber]['season'] }}" required></div>
<div class="field"><label>Episode offset</label><input type="number" min="-99999" max="99999" name="mapping[{{ $sourceNumber }}][offset]" value="{{ $mapping[$sourceNumber]['offset'] }}" required></div>
</div>
@endforeach
<button class="btn secondary">Apply mapping & compare</button></details>
</form>
<div class="grid">
<div><div class="muted">Missing (mapped numbering)</div><div class="stat">{{ $summary['missing']??0 }}</div></div>
<div><div class="muted">Existing episodes</div><div class="stat">{{ ($summary['exists']??0)+($summary['draft']??0) }}</div></div>
<div><div class="muted">Excluded previews / uncertain</div><div class="stat">{{ $summary['excluded']??0 }}</div></div>
</div>
</div>
<form class="card" method="post" action="{{ route('admin.importer.queue',$catalog) }}">
@csrf
<input type="hidden" name="digest" value="{{ $digest }}">
@foreach($catalog->payload['seasons'] as $season)
<input type="hidden" name="mapping[{{ $season['number'] }}][season]" value="{{ $mapping[$season['number']]['season'] }}">
<input type="hidden" name="mapping[{{ $season['number'] }}][offset]" value="{{ $mapping[$season['number']]['offset'] }}">
@endforeach
@if($target)
<input type="hidden" name="target" value="{{ $target->id }}">
<h2>Import into {{ $target->title }}</h2>
@else
<input type="hidden" name="target" value="new">
<h2>Create new draft anime</h2>
@endif
<p class="muted">New records are drafts. Existing records are skipped unless you explicitly authorize appending additional video sources. Existing URLs and metadata never change.</p>
@if(!$target)
<label class="check"><input type="checkbox" name="metadata_only" value="1"> Create anime and seasons only (ignore episode selection)</label>
@endif
<details><summary>Optional licensed metadata</summary>
<p class="help">For newly created records only. Review the submitted text and asset URLs before authorizing. Images remain public URLs; no images are downloaded.</p>
<p>Studio: {{ $catalog->payload['studio']??'Not supplied' }} · Genres: {{ implode(', ',$catalog->payload['genres']??[]) }}</p>
<p style="overflow-wrap:anywhere;white-space:pre-wrap">{{ $catalog->payload['description']??'No anime synopsis supplied' }}</p>
<p style="overflow-wrap:anywhere">{{ $catalog->payload['poster_url']??'' }}</p>
@foreach($catalog->payload['seasons'] as $season)
<div class="source-box"><strong>Season {{ $season['number'] }} · {{ $season['title']??'' }}</strong><p style="white-space:pre-wrap">{{ $season['description']??'' }}</p><p style="overflow-wrap:anywhere">{{ $season['poster_url']??'' }} {{ $season['banner_url']??'' }}</p></div>
@endforeach
<label class="check"><input type="checkbox" name="metadata_authorized" value="1"> I have permission to use the supplied descriptions, images and metadata.</label>
</details>
<details><summary>Advanced: import by range or release date</summary><div class="form-grid" style="margin:16px 0">
<div class="field"><label for="selection_mode">Episode selection</label><select name="selection_mode" id="selection_mode"><option value="manual">All or individual episodes</option><option value="range">Episode range</option><option value="latest">Latest dated full episode</option></select></div>
<div class="field"><label>Source season (for range/latest)</label><select name="range_season">
@foreach($catalog->payload['seasons'] as $season)
<option value="{{ $season['number'] }}">Season {{ $season['number'] }}</option>
@endforeach
</select></div>
<div class="field"><label>From episode (range)</label><input name="range_from" type="number" min="1" max="100000"></div>
<div class="field"><label>Through episode (range)</label><input name="range_to" type="number" min="1" max="100000"></div>
</div>
<p class="help">For range/latest, leave the all and individual checkboxes unchecked. Latest uses a supplied release date, not the highest episode number.</p></details>
<label class="check"><input type="checkbox" name="all" value="1"> Import all full episodes (otherwise select individual rows)</label>
@foreach($rows as $row)
<div class="list-row">
<div class="list-copy">
<label class="check">
@if(in_array($row['status'],['missing','unmapped'],true) || ($row['kind']==='full' && $row['sources']))
<input type="checkbox" name="episodes[]" value="{{ $row['season'] }}:{{ $row['number'] }}">
@endif
S{{ $row['season'] }} E{{ $row['number'] }} → S{{ $row['destination_season'] }} E{{ $row['destination_number'] }} <span class="pill" style="margin-left:8px">{{ $row['status'] }}</span>
</label>
<small class="muted">{{ $row['kind'] }} · {{ count($row['sources']) }} video sources @if(str_starts_with($catalog->external_key,'web:')) · {{ $mediaStates[$row['season'].':'.$row['number']]??'Not checked' }} @endif · {{ $row['title']??'No title supplied' }} · Listed release: {{ $row['release_date']??'Unknown' }}</small>
@if($row['description'] || $row['thumbnail_url'])
<details><summary>Review optional licensed episode metadata</summary><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $row['description'] }}</p><p style="overflow-wrap:anywhere">{{ $row['thumbnail_url'] }}</p></details>
@endif
@if($row['sources'])
<details><summary>Review candidate sources</summary>
@foreach($row['sources'] as $source)
<p style="overflow-wrap:anywhere;font-size:12px">{{ $source['url'] }} · {{ $source['language'] }} · {{ $source['quality'] }}</p>
@endforeach
</details>
@endif
</div></div>
@endforeach
<div class="field"><label class="check"><input type="checkbox" name="numbering_confirmed" value="1" required> I confirm the season and episode numbering matches the destination.</label><label class="check"><input type="checkbox" name="authorize_sources" value="1"> I have verified permission for every selected video source and want to attach them. Leave unchecked to import episode metadata only.</label><label class="check"><input type="checkbox" name="append_sources" value="1"> Append newly authorized sources to existing selected episodes (maximum {{ \App\Services\Catalog\VideoProvider::MAX_SOURCES }} total; do not replace existing sources).</label></div>
<button type="submit" class="btn">Queue draft import</button>
</form>
@endif
</main>
@endsection
