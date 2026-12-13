@extends('site.layout')
@section('hero')
<h1 class="sr-only">Donghua4All — Chinese Animation</h1>
@if($featured->isNotEmpty())
<section class="featured" id="featured" aria-label="Featured seasons" aria-roledescription="carousel">
<div id="featured-content">
@foreach($featured as $item)
<div class="featured-stage {{ $loop->first?'is-entering':'' }}" @if(!$loop->first) hidden @endif data-slide="{{ $loop->index }}">
<div class="featured-art" aria-hidden="true"><img src="{{ \App\Services\Catalog\Media::renderUrl($item->banner_url) }}" alt="" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif decoding="async"></div>
<div class="featured-copy"><div class="featured-kicker">✦ Spotlight · Featured Season</div>
<h2>{{ $item->title }}</h2><div class="featured-meta"><span>Season {{ $item->number }}</span><span>{{ ucfirst($item->status) }}</span>@if($item->latestPublishedEpisode)<span>Episode {{ $item->latestPublishedEpisode->number }}</span>@endif</div><p class="featured-desc">{{ $item->description }}</p>
<div class="featured-actions">@if($item->latestPublishedEpisode)<a class="btn large" href="{{ \App\Services\Catalog\PublicUrls::episode($item->latestPublishedEpisode->setRelation('season',$item)) }}">▶ &nbsp; Watch Now</a>@endif<a class="btn secondary large" href="{{ \App\Services\Catalog\PublicUrls::season($item) }}">More Details &nbsp; ›</a></div></div></div>
@endforeach</div>
@if($featured->count()>1)<button class="featured-arrow featured-prev" type="button" data-feature-step="-1" aria-label="Previous featured season">‹</button><button class="featured-arrow featured-next" type="button" data-feature-step="1" aria-label="Next featured season">›</button>@endif
<div class="featured-thumbnails" aria-label="Featured seasons">@foreach($featured as $item)<a class="featured-thumb" href="{{ \App\Services\Catalog\PublicUrls::season($item) }}" data-feature-index="{{ $loop->index }}" aria-current="{{ $loop->first?'true':'false' }}" title="{{ $item->title }}">@include('site.poster',['title'=>$item->title,'image'=>$item->poster_url ?: $item->anime->poster_url,'label'=>null,'play'=>false])<span class="featured-thumb-title">{{ $item->title }}</span></a>@endforeach</div>
@if($featured->count()>1)<div class="featured-controls"><span class="featured-counter" id="featured-counter">01 / {{ str_pad($featured->count(),2,'0',STR_PAD_LEFT) }}</span><button type="button" class="featured-toggle" data-feature-toggle aria-label="Pause automatic slides">Ⅱ</button></div><div class="featured-progress" aria-hidden="true"><span></span></div>@endif
</section>
@endif
@endsection
@section('content')
@include('site.advertisement',['placement'=>'home_below_hero'])
@if($popular->isNotEmpty())<section class="panel"><div class="section-head"><h2>Popular This Week</h2></div><div class="grid popular-grid home-grid">@foreach($popular as $item)@include('site.anime-card',['item'=>$item,'watchDirect'=>true])@endforeach</div></section>@endif
@if($featured->isEmpty())<div class="home-heading" aria-hidden="true">Discover Chinese Animation</div>@endif
<section class="panel"><div class="section-head"><h2>Latest Releases</h2><a class="small-link" href="/donghua">View All</a></div>@if($latest->isEmpty())<div class="no-content">New episodes will appear here when published.</div>@else<div class="grid home-grid">@foreach($latest as $item)@include('site.episode-card',['item'=>$item,'homeCard'=>true])@endforeach</div>@endif</section>
<section class="panel"><div class="section-head"><h2>Explore Donghua</h2></div>@if($recent->isEmpty())<div class="no-content">The catalog is being prepared. Check back for new series.</div>@else<div class="grid home-grid">@foreach($recent as $item)@include('site.anime-card',['item'=>$item,'watchDirect'=>true])@endforeach</div>@endif</section>
@endsection