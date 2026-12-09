@extends('member.layout')
@section('title',$reset?'Reset Password':'Forgot Password')
@section('content')
<section class="panel auth"><h1>{{ $reset?'Choose a new password':'Forgot password?' }}</h1>
<form method="post" action="{{ $reset?route('password.update'):route('password.email') }}">@csrf
@if($reset)<input type="hidden" name="token" value="{{ $token }}">@endif
<div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="username" value="{{ old('email',$email??'') }}"></div>
@if($reset)<div class="field"><label for="password">New password</label><input id="password" type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"></div>
<div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="12" maxlength="72" autocomplete="new-password"></div>@endif
<button class="full">{{ $reset?'Reset Password':'Send Reset Link' }}</button></form><p><a href="{{ route('member.login') }}">Back to sign in</a></p></section>
@endsection