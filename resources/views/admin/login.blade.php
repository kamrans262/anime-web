@extends('admin.layout')
@section('title', 'Sign in')
@section('content')
<main class="login">
<section class="card">
<div class="login-icon">@include('admin.icon',['name'=>'lock','size'=>25])</div>
<h1>Welcome back</h1>
<p class="muted">Sign in to manage Donghua4All.</p>
@if ($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('admin.login.store') }}">
@csrf
<div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required maxlength="254"></div>
<div class="field"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required></div>
<button class="btn full" type="submit">Sign in</button>
</form>
</section>
</main>
@endsection
