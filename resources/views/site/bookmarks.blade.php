@extends('site.layout')
@section('content')
<section class="panel"><div class="section-head"><h1 style="font-size:21px">My Bookmarks</h1></div><div class="article-list" id="bookmark-list"><p class="muted">Your saved donghua are stored on this device.</p></div><div class="content-pad"><a class="btn" href="{{ route('member.login') }}">Sign in to sync bookmarks</a></div><noscript><p class="content-pad">Enable JavaScript to view device bookmarks.</p></noscript></section>
@endsection