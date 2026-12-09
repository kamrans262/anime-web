@php
$active = request()->routeIs(...$entry['patterns']);
@endphp
<a class="side-link {{ $active?'active':'' }}" href="{{ route($entry['route']) }}" title="{{ $entry['label'] }}" aria-label="{{ $entry['label'] }}" @if($active) aria-current="page" @endif>
@include('admin.icon',['name'=>$entry['icon']])
<span class="nav-text">{{ $entry['label'] }}</span><span class="nav-chevron">@include('admin.icon',['name'=>'chevron','size'=>15])</span></a>