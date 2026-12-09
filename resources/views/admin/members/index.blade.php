@extends('admin.layout')
@section('title','Users')
@section('content')
<main class="main"><div class="toolbar"><h1>Users</h1><span class="muted">{{ $members->total() }} member accounts</span></div>
@include('admin.catalog.feedback')
<section class="card"><form class="inline-search" method="get"><input name="q" value="{{ $q }}" aria-label="Search users" placeholder="Search name or email"><button class="btn secondary">Search</button></form>
@forelse($members as $member)<div class="list-row"><div class="list-copy"><strong>{{ $member->name }}</strong><span class="muted">{{ $member->email }} · Joined {{ $member->created_at->format('M j, Y') }}</span></div><span class="pill {{ $member->is_active?'live':'' }}">{{ $member->is_active?'Active':'Suspended' }}</span><form method="post" action="{{ route('admin.users.status',$member) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $member->is_active?0:1 }}"><button type="submit" class="btn secondary">{{ $member->is_active?'Suspend':'Activate' }}</button></form></div>@empty<p class="muted">No members found.</p>@endforelse
@include('admin.catalog.pagination',['items'=>$members])
</section></main>
@endsection