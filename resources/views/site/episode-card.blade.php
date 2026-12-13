<a class="card {{ ($homeCard??false)?'home-watch-card':'' }}" href="{{ \App\Services\Catalog\PublicUrls::episode($item) }}">
@include('site.poster',['title'=>$item->season->anime->title,'image'=>$item->thumbnail_url ?: $item->season->poster_url ?: $item->season->anime->poster_url,'label'=>'Episode '.$item->number,'play'=>true])
<div class="{{ ($homeCard??false)?'home-card-copy':'' }}"><div class="card-title">{{ $item->season->anime->title }}@if(!($homeCard??false)) — Episode {{ $item->number }}@endif</div><div class="card-sub">Season {{ $item->season->number }} · {{ $item->published_at->format('M j, Y') }}</div>
@if($homeCard??false)<span class="home-card-action">Watch episode {{ $item->number }} <span aria-hidden="true">›</span></span>@endif</div></a>
