@extends('site.layout')
@section('content')
<h1 class="page-heading">Weekly Release Schedule</h1>
@foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $i=>$day)
<section class="panel"><div class="section-head"><h2>{{ $day }}</h2></div><div class="schedule-list">@forelse($seasons->get($i+1,collect()) as $item)<a class="schedule-entry" href="{{ \App\Services\Catalog\PublicUrls::season($item) }}">@include('site.poster',['title'=>$item->title,'image'=>$item->poster_url ?: $item->anime->poster_url,'label'=>null,'play'=>false])<div><strong>{{ $item->title }} · Season {{ $item->number }}</strong><small>{{ $item->release_time }} {{ $item->release_timezone }}</small></div></a>@empty<p class="card-sub">No announced releases.</p>@endforelse</div></section>
@endforeach
@endsection