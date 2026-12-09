@extends('site.layout')
@section('content')
<section class="panel"><div class="section-head"><h1 style="font-size:21px">{{ $heading }}</h1></div>
<form class="filterbar" action="/donghua" method="get">@if(is_string(request()->query('q')) && request()->query('q')!=='')<input type="hidden" name="q" value="{{ request()->query('q') }}">@endif
<select name="genre" aria-label="Genre" class="catalog-select"><option value="">All Genres</option>@foreach($sidebarGenres as $g)<option value="{{ $g->slug }}" @selected($genreFilter===$g->slug)>{{ $g->name }}</option>@endforeach</select>
<select name="status" aria-label="Status" class="catalog-select"><option value="">All Status</option>@foreach(['ongoing','completed','upcoming'] as $s)<option value="{{ $s }}" @selected($status===$s)>{{ ucfirst($s) }}</option>@endforeach</select>
<select name="type" aria-label="Type" class="catalog-select"><option value="">All Types</option>@foreach(['series','movie'] as $t)<option value="{{ $t }}" @selected($type===$t)>{{ ucfirst($t) }}</option>@endforeach</select>
<select name="sort" aria-label="Sort" class="catalog-select"><option value="latest">Latest</option><option value="az" @selected(request()->query('sort')==='az')>A–Z</option></select><button class="btn" type="submit">Filter</button></form>
@if($items->isEmpty())<div class="no-content">No matching donghua found.</div>@else<div class="grid">@foreach($items as $item)@include('site.anime-card',['item'=>$item])@endforeach</div>@endif
@include('site.pagination',['items'=>$items])</section>
@endsection