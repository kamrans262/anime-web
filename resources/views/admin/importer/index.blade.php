@extends('admin.layout')
@section('title','Content Importer')
@section('content')
<main class="main">
<div class="toolbar"><div><h1>Content Importer</h1><p class="muted">Review external catalogs and import missing episodes into the existing library.</p></div><a class="btn secondary" href="{{ route('admin.importer.health') }}">Source health</a></div>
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
<section class="card" style="margin-bottom:18px">
<div class="toolbar"><div><h2>Quick episode discovery</h2><p class="muted">Paste a series URL from one of the four sources. Review the episode list and import missing records as drafts.</p></div></div>
<form method="post" action="{{ route('admin.importer.website.series') }}">
@csrf
<div class="field"><label for="series-url">Series URL</label><input id="series-url" name="slug" type="url" required maxlength="220" placeholder="Paste a full series URL"></div>
<button class="btn">Find episodes</button></form>
<div class="grid" style="margin-top:16px">
@foreach(array_intersect_key(config('importer.websites',[]),$providers) as $id=>$site)
<div class="source-box"><strong>{{ $providers[$id] }}</strong><p class="muted">{{ $site['host'] }}</p>
<span class="pill {{ $site['authorized']?'live':'' }}">{{ $site['authorized']?'Ready to browse':'Disabled' }}</span>
<span class="pill {{ \App\Services\Importer\WebsiteDiscovery::mediaPermitted($id)?'live':'' }}">{{ \App\Services\Importer\WebsiteDiscovery::mediaPermitted($id)?'Video discovery enabled':'Video discovery disabled' }}</span>
<div class="form-actions" style="margin-top:10px"><a class="btn secondary" href="{{ route('admin.importer.website',['provider'=>$id]) }}">Browse</a><a class="btn secondary" href="{{ route('admin.importer.website.catalog',['provider'=>$id]) }}">Saved titles</a></div></div>
@endforeach
</div>
<p class="help">No automatic publishing. Existing records and SEO URLs remain unchanged. Public listings are checked subject to each website's access policy. Playback sources require separate authorization.</p>
</section>
<details class="card" style="margin-bottom:18px" @if($provider!=='donghuaworld') open @endif>
<summary>Advanced licensed feed and snapshot settings</summary>
<div class="toolbar"><h2>Catalog source</h2><a class="btn secondary" href="{{ route('admin.importer.website',['provider'=>in_array($provider,['licensed','all'],true)?'donghuaworld':$provider]) }}">Browse permitted website</a></div>
<div class="form-actions">
<a class="btn {{ $provider==='all'?'':'secondary' }}" href="{{ route('admin.importer.index',['provider'=>'all']) }}">All sources</a>
@foreach($providers as $key=>$name)
<a class="btn {{ $provider===$key?'':'secondary' }}" href="{{ route('admin.importer.index',['provider'=>$key]) }}">{{ $name }}</a>
@endforeach
</div>
@if($enabledFeeds->isNotEmpty())
<form method="post" action="{{ route('admin.importer.scan-all') }}" style="margin-top:16px">
@csrf
<button class="btn secondary">Scan all configured feeds ({{ $enabledFeeds->count() }})</button>
<small class="help">{{ $queuedScans->count() }} queued. One scan is processed per scheduler run.</small>
</form>
@endif
@if($feedEnabled)
<form method="post" action="{{ route('admin.importer.scan') }}" style="margin-top:16px">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<button class="btn" type="submit">Scan authorized feed</button>
</form>
<p class="help">Configured feed only. Scans stage data; they never publish.</p>
@else
<p class="muted" style="margin-top:16px">Live scanning is not configured for this source. Stage an authorized snapshot or configure a permitted JSON catalog feed on the server.</p>
@endif
@if($provider!=='all')
<details>
<summary>Stage an authorized catalog snapshot</summary>
<form method="post" action="{{ route('admin.importer.stage') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<div class="field"><label for="snapshot">Catalog JSON</label><textarea id="snapshot" name="snapshot" required rows="9" placeholder='{"animes":[{"key":"example","title":"Example","type":"series","status":"ongoing","seasons":[{"number":1,"episodes":[{"number":1,"kind":"full","sources":[]}]}]}]}'></textarea><small class="help">Maximum 2 MB, 50 titles and 3,000 episodes. Only factual metadata and authorized supported embeds; no remote HTML.</small></div>
<label class="check"><input type="checkbox" name="authorized" value="1" required> I have permission to use the submitted data and understand that playback requires separate source authorization.</label>
<button class="btn" type="submit">Stage catalog</button>
</form>
</details>
@endif
</details>
<div class="card" style="margin-bottom:18px">
<div class="toolbar"><h2>{{ $providers[$provider]??'All sources' }} catalog</h2>
<form method="get" class="inline-search" action="{{ route('admin.importer.index') }}"><input type="hidden" name="provider" value="{{ $provider }}"><input name="q" value="{{ $q }}" placeholder="Search catalog" aria-label="Search catalog"><button class="btn secondary">Search</button></form></div>
<form method="get" id="bulk-review" action="{{ route('admin.importer.bulk') }}"><button class="btn secondary" type="submit">Review selected anime (up to 5)</button></form>
@forelse($catalogs as $catalog)
<div class="list-row"><input form="bulk-review" type="checkbox" name="ids[]" value="{{ $catalog->id }}" aria-label="Select {{ $catalog->title }}"><div class="list-copy"><strong>{{ $catalog->title }}</strong><small class="muted">{{ $providers[$catalog->provider]??$catalog->provider }}</small><span class="muted">{{ $catalog->anime?'Mapped to '.$catalog->anime->title:'Not mapped' }} · Updated {{ $catalog->updated_at->diffForHumans() }}</span>
@if($catalog->web_checked_at)
<small class="muted">Website observation: {{ $catalog->web_checked_at->diffForHumans() }} · {{ str_replace('_',' ',$catalog->web_scan_status??'unknown') }}</small>
@endif
<div style="margin-top:5px">
@if($comparisons[$catalog->id]['conflict'])
<span class="pill">Numbering conflict — review required</span>
@elseif($catalog->anime)
<span class="pill">{{ $comparisons[$catalog->id]['counts']['missing']??0 }} missing</span>
<span class="pill">{{ $comparisons[$catalog->id]['counts']['draft']??0 }} existing drafts / unavailable</span>
<span class="pill live">{{ $comparisons[$catalog->id]['counts']['exists']??0 }} published</span>
@else
<span class="pill">{{ $comparisons[$catalog->id]['counts']['unmapped']??0 }} full episodes awaiting mapping</span>
@endif
<span class="pill">{{ $comparisons[$catalog->id]['counts']['excluded']??0 }} excluded</span>
</div>
@if($comparisons[$catalog->id]['examples']->isNotEmpty())
<small class="muted">Missing examples:
@foreach($comparisons[$catalog->id]['examples'] as $example)
S{{ $example['destination_season'] }} E{{ $example['destination_number'] }}@if(!$loop->last), @endif
@endforeach
</small>
@endif
</div><a class="btn secondary" href="{{ route('admin.importer.review',$catalog) }}">Review & import</a></div>
@empty
<div class="empty-state"><strong>No catalog data staged</strong>Submit a permitted snapshot to compare titles and episodes.</div>
@endforelse
<div class="pagination-simple">
@if($catalogs->previousPageUrl())
<a class="btn secondary" href="{{ $catalogs->previousPageUrl() }}">Previous</a>
@endif
@if($catalogs->nextPageUrl())
<a class="btn secondary" href="{{ $catalogs->nextPageUrl() }}">Next</a>
@endif
</div>
</div>
<div class="card" style="margin-bottom:18px"><h2>Recent feed scans</h2>
@forelse($scans as $scan)
<div class="list-row"><div class="list-copy"><strong>{{ $providers[$scan->provider]??$scan->provider }} · {{ ucfirst($scan->status) }} · {{ $scan->titles }} titles · {{ $scan->missing_episodes }} missing episodes · {{ $scan->unmapped_titles }} unmapped titles</strong><span class="muted">{{ $scan->created_at->diffForHumans() }} {{ $scan->message }}</span></div></div>
@empty
<div class="empty-state">No feed scans yet.</div>
@endforelse
</div>
<div class="card"><h2>Recent import jobs</h2>
@forelse($batches as $batch)
<div class="list-row"><div class="list-copy"><strong>{{ $batch->anime->title }}</strong><span class="muted">{{ $batch->processed }} / {{ $batch->total }} processed · {{ str_replace('_',' ',$batch->status) }}</span></div><a class="btn secondary" href="{{ route('admin.importer.batch',$batch) }}">View job</a></div>
@empty
<div class="empty-state">No import jobs yet.</div>
@endforelse
</div></main>
@endsection
