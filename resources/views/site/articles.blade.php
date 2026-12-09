@extends('site.layout')
@section('content')
<section class="panel"><div class="section-head"><h1 style="font-size:21px">{{ $heading }}</h1></div>@include('site.article-list',['items'=>$items])@include('site.pagination',['items'=>$items])</section>
@endsection