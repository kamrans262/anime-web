@extends('site.layout')
@section('content')
<section class="panel watch-player-panel"><h1 class="watch-title">{{ $heading }}</h1>
<div class="player"><iframe id="video-player" src="{{ $sources->first()['embed_url'] }}" title="{{ $heading }}" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
<div class="watch-controls">
@if($prev)<a class="btn secondary" href="{{ \App\Services\Catalog\PublicUrls::episode($prev) }}">‹ Prev</a>@else<span class="btn secondary" aria-disabled="true">‹ Prev</span>@endif
<a class="btn secondary" href="#watch-episodes">All Episodes</a>
@if($next)<a class="btn secondary" href="{{ \App\Services\Catalog\PublicUrls::episode($next) }}">Next ›</a>@else<span class="btn secondary" aria-disabled="true">Next ›</span>@endif
<button class="btn secondary" id="watch-fullscreen" type="button" aria-label="Expand video to fullscreen">⛶ Fullscreen</button>
</div>
<div class="watch-options" id="watch-options"><div class="watch-options-heading"><h2>Watch Options</h2><p>Choose a video server and available subtitle language.</p></div>
<div class="source-switch" data-episode="{{ $episode->id }}" role="group" aria-label="Video servers">
@foreach($sources as $source)
<button class="btn secondary {{ $loop->first?'active':'' }}" type="button" data-source="{{ $source['id'] }}" aria-pressed="{{ $loop->first?'true':'false' }}">Server {{ $loop->iteration }} · {{ ['dailymotion'=>'Dailymotion','youtube'=>'YouTube','rumble'=>'Rumble'][$source['provider']]??$source['provider'] }} · {{ strtoupper($source['language']) }} @if($source['quality']!=='auto') · {{ strtoupper($source['quality']) }} @endif</button>
@endforeach
<button class="btn secondary" type="button" data-server-retry>Reload server</button>
@if($sources->count()>1)
<button class="btn secondary" type="button" data-server-next>Try next server</button>
@endif
<span class="card-sub" id="source-error" role="status"></span>
</div>
</div>
</section>
<section class="panel watch-episodes-panel" id="watch-episodes">
<div class="section-head"><h2>Episodes <span class="watch-count">{{ $nearby->count() }}</span></h2><a class="small-link" href="{{ \App\Services\Catalog\PublicUrls::season($season) }}">Season {{ $season->number }}</a></div>
<div class="episode-search"><label for="watch-episode-search" class="sr-only">Find episode number</label><input id="watch-episode-search" type="search" inputmode="numeric" placeholder="Find episode…" autocomplete="off"><button type="button" class="btn secondary" id="watch-episode-current">Current episode</button></div>
<div class="episode-list watch-episode-grid" id="watch-episode-grid">@foreach($nearby as $item)
<a class="page-btn {{ $item->id===$episode->id?'active':'' }}" data-episode-number="{{ $item->number }}" @if($item->id===$episode->id) aria-current="page" @endif href="{{ \App\Services\Catalog\PublicUrls::episode($item) }}" aria-label="Episode {{ $item->number }}">{{ $item->number }}</a>
@endforeach</div>
<p id="watch-episode-empty" class="content-pad card-sub" hidden>No matching episodes.</p>
</section>

<div class="watch-sponsor">@include('site.advertisement',['placement'=>'episode_below_player'])</div>
@php
    $synopsis=trim($season->description ?: $anime->description ?? '');
    $details=$anime->catalog_details ?? [];
    $scopeMatches=($details['scope']??'series')==='series'||(int)($details['season_number']??0)===$season->number;
    $aliasNames=collect(preg_split('/[,;\n|·]+/u',(string)$anime->aliases))->map(fn($name)=>trim($name))->filter()->reject(fn($name)=>in_array(mb_strtolower($name),[mb_strtolower(trim($anime->title)),mb_strtolower(trim((string)$anime->original_title))],true))->unique(fn($name)=>mb_strtolower($name))->values();
    $recap=trim((string)$episode->description);
@endphp
<section class="panel watch-episode-info"><div class="content-pad watch-episode-meta"><p class="card-sub">Published {{ $episode->published_at->format('M j, Y') }}</p>
@if($episode->title && !in_array(mb_strtolower(trim($episode->title)),[mb_strtolower(trim($heading)),mb_strtolower(trim($anime->title)),mb_strtolower(trim($season->title)),'episode '.$episode->number],true))<h2>{{ $episode->title }}</h2>@endif
@if($recap!=='' && !in_array(mb_strtolower($recap),[mb_strtolower($synopsis),mb_strtolower(trim((string)$anime->description))],true))<p class="copy">{{ $recap }}</p>@endif
</div>@if(auth()->user()?->isMemberActive())<div class="member-panel"><form class="member-inline" method="post" action="{{ route('member.history',$episode->id) }}">@csrf<input type="hidden" name="position_seconds" value="0"><input type="hidden" name="completed" value="1"><button class="btn secondary">✓ Mark as Watched</button><a class="small-link" href="{{ route('member.library',['kind'=>'history']) }}">Watch History</a></form><p class="card-sub">Embedded players may not expose playback progress. Mark the episode after watching.</p></div>@else<div class="member-panel"><a class="small-link" href="{{ route('member.login') }}">Sign in to save watch history</a></div>@endif
</section>
<section class="panel watch-series-panel" aria-labelledby="watch-series-name">
<div class="watch-series-art">
<a href="{{ \App\Services\Catalog\PublicUrls::anime($anime) }}" aria-label="View series details">
@include('site.poster',['title'=>$anime->title,'image'=>$season->poster_url ?: $anime->poster_url,'posterAlt'=>$season->poster_url ? null : ($anime->catalog_details['poster_alt']??null),'label'=>null,'play'=>false])
</a>
<div class="watch-bookmark">
@if($memberState!==null)
<form method="post" action="{{ route('member.bookmark',$anime->id) }}">@csrf<input type="hidden" name="enabled" value="{{ $memberState['bookmarked']?0:1 }}"><button class="btn secondary" type="submit">{{ $memberState['bookmarked']?'♥ Bookmarked':'♡ Bookmark' }}</button></form>
@else
<button class="btn secondary" type="button" data-bookmark="{{ $anime->slug }}" data-title="{{ $anime->title }}">♡ Bookmark</button>
@endif
</div></div>
<div class="watch-series-body">
<h2 id="watch-series-name"><a href="{{ \App\Services\Catalog\PublicUrls::anime($anime) }}">{{ $anime->title }}</a></h2>
@if($anime->original_title && mb_strtolower(trim($anime->original_title))!==mb_strtolower(trim($anime->title)))<p class="watch-native-title">{{ $anime->original_title }}</p>@endif
@if($aliasNames->isNotEmpty())<p class="watch-aliases">{{ $aliasNames->implode(' · ') }}</p>@endif
<div class="watch-series-badges"><span>{{ $details['format']??ucfirst($anime->type) }}</span><span class="watch-status {{ $season->status==='ongoing'?'is-ongoing':'' }}">{{ ucfirst($season->status) }}</span></div>
@if($synopsis!=='')<details class="watch-synopsis" open><summary>Synopsis</summary><p class="copy">{{ $synopsis }}</p></details>@endif
<dl class="watch-series-facts">
@if($anime->genres->isNotEmpty())<div><dt>Genres</dt><dd>@foreach($anime->genres as $g)<a href="{{ route('public.genre',['genre'=>$g->slug],false) }}">{{ $g->name }}</a>@if(!$loop->last), @endif @endforeach</dd></div>@endif
<div><dt>Episodes</dt><dd>{{ $nearby->count() }} available</dd></div>
<div><dt>Rating</dt><dd>{{ $ratingSummary['count']?'★ '.number_format($ratingSummary['average'],1).'/5':'Not rated yet' }}</dd></div>
@if($anime->release_year && $scopeMatches)<div><dt>Year</dt><dd>{{ $anime->release_year }}</dd></div>@endif
@if($anime->studio)<div><dt>Studio</dt><dd>{{ $anime->studio->name }}</dd></div>@endif
@foreach(['network'=>'Network / producer','country'=>'Country','language'=>'Language'] as $key=>$label)
@if(filled($details[$key]??null))<div><dt>{{ $label }}</dt><dd>{{ $details[$key] }}</dd></div>@endif
@endforeach
@if($scopeMatches && !empty($details['duration_minutes']))<div><dt>Duration</dt><dd>{{ $details['duration_minutes'] }} min</dd></div>@endif
</dl>
</div></section>
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const fullscreen=document.getElementById('watch-fullscreen'),player=document.querySelector('.watch-player-panel .player');
 if(fullscreen&&player){
   if(!document.fullscreenEnabled||!player.requestFullscreen){fullscreen.disabled=true;fullscreen.title='Use fullscreen in the embedded video player.';}
   else fullscreen.addEventListener('click',async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await player.requestFullscreen();}catch{document.getElementById('source-error').textContent='Fullscreen is unavailable. Use the embedded player controls.';}});
   document.addEventListener('fullscreenchange',()=>{fullscreen.textContent=document.fullscreenElement?'⛶ Exit fullscreen':'⛶ Fullscreen';});
 }
 const input=document.getElementById('watch-episode-search'),grid=document.getElementById('watch-episode-grid'),empty=document.getElementById('watch-episode-empty'),current=document.getElementById('watch-episode-current');
 if(!input||!grid)return;
 const links=[...grid.querySelectorAll('[data-episode-number]')];
 function filter(){const q=input.value.trim();let visible=0;links.forEach(a=>{a.hidden=!a.dataset.episodeNumber.includes(q);if(!a.hidden)visible++;});empty.hidden=visible!==0;grid.scrollTop=0;}
 input.addEventListener('input',filter);
 current.addEventListener('click',()=>{input.value='';filter();const active=grid.querySelector('[aria-current="page"]');if(active){grid.scrollTop=Math.max(0,active.offsetTop-grid.offsetTop-grid.clientHeight/2);active.focus({preventScroll:true});}});
});
</script>
@endsection