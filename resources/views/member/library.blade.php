@extends('member.layout')
@section('title',match($kind){'bookmarks'=>'My Bookmarks','follows'=>'Following',default=>'Watch History'})
@section('content')
<h1>{{ match($kind){'bookmarks'=>'My Bookmarks','follows'=>'Following',default=>'Watch History'} }}</h1>@include('member.nav')
@if($kind==='bookmarks')<section class="panel" id="import-panel" hidden><h2>Import device bookmarks</h2><p class="muted">You have bookmarks saved in this browser. Import them into your account if you want to sync them.</p><button id="import-button" type="button">Import Bookmarks</button><p id="import-result" role="status"></p></section>@endif
<section class="panel">
@forelse($items as $item)
@if($kind==='history')
<div class="list-row">@if($image=$item->thumbnail_url ?: $item->season->poster_url ?: $item->season->anime->poster_url)<img src="{{ $image }}" alt="" loading="lazy">@endif
<div class="list-copy"><a href="{{ \App\Services\Catalog\PublicUrls::episode($item) }}"><strong>{{ $item->season->anime->title }} · Season {{ $item->season->number }} · Episode {{ $item->number }}</strong></a><span class="muted">{{ $item->completed?'Watched':'Saved at '.gmdate('H:i:s',$item->position_seconds) }}</span></div><a class="btn" href="{{ \App\Services\Catalog\PublicUrls::episode($item) }}">Watch</a><form method="post" action="{{ route('member.history.remove',$item->id) }}">@csrf @method('DELETE')<button class="secondary">Remove</button></form></div>
@else
<div class="list-row">@if($item->poster_url)<img src="{{ $item->poster_url }}" alt="" loading="lazy">@endif<div class="list-copy"><a href="{{ \App\Services\Catalog\PublicUrls::anime($item) }}"><strong>{{ $item->title }}</strong></a><span class="muted">{{ ucfirst($item->status) }}</span></div><a class="btn" href="{{ \App\Services\Catalog\PublicUrls::anime($item) }}">View</a><form method="post" action="{{ route($kind==='bookmarks'?'member.bookmark':'member.follow',$item->id) }}">@csrf<input type="hidden" name="enabled" value="0"><button class="secondary">{{ $kind==='bookmarks'?'Remove':'Unfollow' }}</button></form></div>
@endif
@empty<p class="muted">Nothing here yet. Explore the catalog to get started.</p><a class="btn" href="/donghua">Browse Donghua</a>@endforelse
@if($items->hasPages())<nav class="pager" aria-label="Pagination">@if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">← Previous</a>@endif<span>Page {{ $items->currentPage() }} / {{ $items->lastPage() }}</span>@if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Next →</a>@endif</nav>@endif
</section>
@if($kind==='bookmarks')<script>
(()=>{let slugs=[];try{const list=JSON.parse(localStorage.getItem('dh-bookmarks')||'[]');if(Array.isArray(list))slugs=[...new Set(list.filter(s=>typeof s==='string'&&/^[a-z0-9-]{1,200}$/.test(s)))].slice(0,100)}catch{}if(!slugs.length)return;const panel=document.getElementById('import-panel'),button=document.getElementById('import-button'),result=document.getElementById('import-result');panel.hidden=false;button.addEventListener('click',async()=>{button.disabled=true;try{const r=await fetch('/account/bookmarks/import',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify({slugs})});if(!r.ok)throw Error();location.reload()}catch{result.textContent='Import failed. Please try again.';button.disabled=false}})})();
</script>@endif
@endsection