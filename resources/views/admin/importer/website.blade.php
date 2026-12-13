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
<p class="muted" style="margin-top:16px">Website browsing is disabled in server settings. Set IMPORTER_{{ strtoupper($provider) }}_WEB_AUTHORIZED=true to enable public listing discovery.</p>
@else
<p class="help">New requests use a 5–10 second default cooldown; source crawl limits and rate-limit responses can require longer waits. Previously observed catalog pages are cached for 15 minutes and series results for five minutes. During extended source cooldowns, last observed results (up to 24 hours old) remain available. Robots restrictions are checked on new requests.</p>
@if($cooldownInfo['blocked'])
<div class="error"><strong>Source temporarily unavailable</strong><p>{{ $cooldownInfo['message'] }}</p><p>Cached results may still be reviewed. Other websites remain available.</p></div>
@endif
<p id="discovery-cooldown" class="muted" role="status" aria-live="off"></p>
@if($notice)
<p class="help">{{ $notice }}</p>
@endif
@if($job && $job->status==='pending')
<div class="source-box" id="discovery-pending" role="status">
<strong>Request queued</strong>
<p>{{ $job->kind==='series'?'Inspect series: '.$job->target:'Browse catalog page '.$job->target }}</p>
<p id="discovery-job-message" aria-live="polite">The scheduler will process this request when the provider is available. You can leave the screen; your request is saved.</p>
<form method="post" action="{{ route('admin.importer.website.request-cancel') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<input type="hidden" name="request" value="{{ $job->request_key }}">
<button class="btn secondary">Cancel request</button>
</form>
<noscript><p><a href="{{ route('admin.importer.website',['provider'=>$provider,'request'=>$job->request_key]) }}">Refresh request status</a></p></noscript>
</div>
@elseif($job && $job->status==='failed')
<div class="error">{{ $job->message }}</div>
@elseif($job && $job->status==='completed' && request()->query('request')===$job->request_key)
<div class="success">Request completed. Review the results below.</div>
@endif
<form method="post" data-discovery-request action="{{ route('admin.importer.website.series') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<div class="field"><label for="slug">Series URL or identifier</label><input id="slug" name="slug" value="{{ $slug }}" placeholder="{{ 'https://'.config('importer.websites.'.$provider.'.host').config('importer.websites.'.$provider.'.series_prefix').'example-title' }}" required maxlength="220"></div>
<button class="btn">Find episodes</button>
</form>
<p class="help">Find episodes checks only the specified series. Browse catalog is a separate optional action.</p>
<details @if(!$direct) open @endif><summary>Browse entire catalog (optional)</summary>
@if(config('importer.websites.'.$provider.'.catalog'))
<form method="post" data-discovery-request action="{{ route('admin.importer.website.browse') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
@if(config('importer.websites.'.$provider.'.pagination'))
<div class="field"><label for="page">Catalog page</label><input id="page" type="number" name="page" min="1" max="100" value="{{ $page }}" required></div>
@else
<input type="hidden" name="page" value="1">
@endif
<button class="btn">Browse catalog</button>
</form>
@else
<p class="muted">The catalog index is not verified for this website. Only the observed series path is available for testing.</p>
@endif
</details>

@endif
</div>
@if($titles)
<div class="card" style="margin-bottom:18px">
<div class="toolbar"><div><h2>Catalog candidates · {{ count($titles) }}</h2><small class="muted">Page {{ $page }} @if($catalogStale) · Cached fallback (not a fresh scan) @endif · Observed {{ \Illuminate\Support\Carbon::createFromTimestamp($catalogObserved)->diffForHumans() }}</small></div></div>
<div class="field"><label for="discovery-search">Search this catalog page</label><input id="discovery-search" type="search" placeholder="Find an anime" autocomplete="off"></div>
<p class="muted" id="discovery-filter-empty" hidden>No titles match your search.</p>
@foreach($titles as $title)
<div class="list-row" data-catalog-title="{{ $title['title'] }} {{ $title['slug'] }}"><div class="list-copy"><strong>{{ $title['title'] }}</strong><small class="muted">{{ $title['slug'] }} @if($title['latest_candidate']) · Listed episode {{ $title['latest_candidate'] }} (unverified) @endif</small></div>
<form method="post" data-discovery-request action="{{ route('admin.importer.website.series') }}">
@csrf
<input type="hidden" name="provider" value="{{ $provider }}">
<input type="hidden" name="slug" value="{{ $title['slug'] }}">
<button class="btn secondary">Find episodes</button></form></div>
@endforeach
</div>
@endif
@if($series)
<form class="card" method="post" action="{{ route('admin.importer.website.stage') }}">
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<h2>{{ $series['title'] }}</h2>
<p class="help">@if($seriesStale) Cached fallback — not a fresh scan. @endif Episode listing observed {{ \Illuminate\Support\Carbon::createFromTimestamp($seriesObserved)->diffForHumans() }}. Cached results are factual candidates, not verified releases.</p>
@if(isset($series['source_season']))
<p class="help">Rendered source season: {{ $series['source_season'] }}. Only this visible season was inspected; numbered buttons are not proof of release or playback availability.</p>
@endif
<p class="muted">{{ count($series['episodes']) }} conservative number candidates. {{ collect($comparison)->where('status','missing')->count() }} mapped missing candidates (unmapped titles are not compared). {{ $series['conflicts'] }} duplicate-number conflicts excluded. Missing or dynamic listings are not inferred.</p>
<div class="form-grid">
<div class="field"><label>Source season number</label><input type="number" name="season" value="{{ $sourceSeason??1 }}" min="1" max="999" required></div>
<div class="field"><label>Type</label><select name="type"><option value="series">Series</option><option value="movie">Movie</option></select></div>
<div class="field"><label>Status</label><select name="status"><option value="ongoing">Ongoing</option><option value="completed">Completed</option><option value="upcoming">Upcoming</option></select></div>
</div>
<label class="check"><input type="checkbox" name="all" value="1"> Select all full episodes after checking the listing</label>
<p class="help">Selecting none creates a title-only snapshot. For large lists use select-all or smaller selections to avoid PHP input limits.</p>
<label class="check"><input type="checkbox" name="confirmed" value="1" required> I have checked the selected numbers against the series and confirmed that these are full episodes and factual metadata may be reused.</label>
@if(\App\Services\Importer\WebsiteDiscovery::mediaPermitted($provider))
<label class="check"><input type="checkbox" name="media_confirmed" value="1"> I have permission to discover and reuse official video sources for these episodes.</label>
<div class="form-actions"><button class="btn" name="action" value="media">Find video sources & review</button><button class="btn secondary" name="action" value="metadata">Review episode information only</button></div>
@else
<p class="help">Public episode listing is ready. Authorized video source discovery is not configured for this provider. You can review episode information or add authorized sources manually.</p>
<button class="btn" name="action" value="metadata">Review episodes</button>
@endif

@foreach($series['episodes'] as $episode)
<div class="list-row"><label class="check"><input type="checkbox" name="episodes[]" value="{{ $episode['number'] }}"> Episode {{ $episode['number'] }}</label>
@if(isset($comparison[$episode['number']]))
<span class="pill">{{ $comparison[$episode['number']]['status']==='missing'?'Missing candidate':'Already recorded' }} · S{{ $comparison[$episode['number']]['destination_season'] }} E{{ $comparison[$episode['number']]['destination_number'] }}</span>
@endif
<small class="muted">Episode page found · Select and scan to discover video sources</small></div>
@endforeach
</form>
@endif
</main>
<script>
(function(){
    const provider={{ \Illuminate\Support\Js::from($provider) }};
    const enabled={{ \Illuminate\Support\Js::from($enabled) }};
    let remaining={{ (int)$cooldown }};
    let blocked={{ \Illuminate\Support\Js::from($cooldownInfo['blocked']) }};
    function duration(n){const m=Math.floor(n/60),s=n%60;return m?m+' min '+s+' sec':s+' sec';}
    const pending={{ \Illuminate\Support\Js::from($enabled && $job && $job->status==='pending') }};
    const cooldown=document.getElementById('discovery-cooldown');
    const message=document.getElementById('discovery-job-message');
    let deadline=Date.now()+remaining*1000;
    function tick(){
        remaining=Math.max(0,Math.ceil((deadline-Date.now())/1000));
        if(cooldown) cooldown.textContent=remaining?(blocked?'Source requests paused for ':'Next request in ')+duration(remaining)+'. Cached results remain available.':'Website request slot available (subject to other jobs).';
        if(message) message.textContent=remaining?'Queued — waiting for the provider cooldown ('+remaining+' seconds).':'Queued — waiting for the next scheduler run.';
    }
    if(enabled){tick();setInterval(tick,1000);}
    const search=document.getElementById('discovery-search');
    if(search){
        const key='donghua-discovery-filter:'+provider;
        try{search.value=sessionStorage.getItem(key)||'';}catch(e){}
        function filter(){
            const q=search.value.trim().toLocaleLowerCase();let found=0;
            document.querySelectorAll('[data-catalog-title]').forEach(row=>{
                const visible=row.dataset.catalogTitle.toLocaleLowerCase().includes(q);
                row.style.display=visible?'':'none';if(visible) found++;
            });
            document.getElementById('discovery-filter-empty').hidden=found!==0;
            try{sessionStorage.setItem(key,search.value);}catch(e){}
        }
        search.addEventListener('input',filter);filter();
    }
    document.querySelectorAll('[data-discovery-request]').forEach(form=>{
        form.addEventListener('submit',()=>{
            const button=form.querySelector('button[type="submit"],button:not([type])');
            if(button){button.disabled=true;button.textContent=pending?'Opening queued request…':'Loading or queuing…';}
            form.setAttribute('aria-busy','true');
        });
    });
    @if($enabled && $job && $job->status==='pending')
    const statusUrl={{ \Illuminate\Support\Js::from(route('admin.importer.website.request-status',['provider'=>$provider,'request'=>$job->request_key],false)) }};
    const resultUrl={{ \Illuminate\Support\Js::from(route('admin.importer.website',['provider'=>$provider,'request'=>$job->request_key]+($job->kind==='series'?['slug'=>$job->target,'mode'=>'series']:[]),false)) }};
    async function poll(){
        try{
            const response=await fetch(statusUrl,{credentials:'same-origin',headers:{Accept:'application/json'},cache:'no-store'});
            if(response.status===404){location.replace(resultUrl);return;}
            if(response.status===401||response.status===403){if(message)message.textContent='Session expired or browsing disabled. Reload the screen.';return;}
            if(!response.ok) throw new Error('Request status unavailable');
            const result=await response.json();
            if(result.status!=='pending'){location.replace(resultUrl);return;}
            blocked=!!result.reason?.blocked;
            deadline=Date.now()+Math.max(0,result.cooldown)*1000;
            tick();
        }catch(e){if(message)message.textContent='Status connection interrupted. Retrying automatically.';}
        setTimeout(poll,5000);
    }
    setTimeout(poll,5000);
    @endif
})();
</script>
@endsection
