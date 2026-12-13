@php($direct=$watchDirect??false)
@php($latestEpisode=$direct?$item->seasons->first()?->latestPublishedEpisode:null)
<a class="card {{ $direct?'home-watch-card':'' }}" href="{{ $direct?\App\Services\Catalog\PublicUrls::homeWatch($item):\App\Services\Catalog\PublicUrls::anime($item) }}">
@include('site.poster',['title'=>$item->title,'image'=>$item->poster_url,'posterAlt'=>$item->catalog_details['poster_alt']??null,'label'=>$latestEpisode?'EP '.$latestEpisode->number:null,'play'=>true])
<div class="{{ $direct?'home-card-copy':'' }}"><div class="card-title">{{ $item->title }}</div><div class="card-sub">{{ ucfirst($item->status) }} · {{ ucfirst($item->type) }} @if($item->release_year) · {{ $item->release_year }} @endif</div>
@if($direct)<span class="home-card-action">{{ $latestEpisode?'Watch latest episode':'Series details' }} <span aria-hidden="true">›</span></span>@endif</div></a>
