@extends('member.layout')
@section('title',$register?'Create Account':'Sign In')
@section('content')
<section class="panel auth"><h1>{{ $register?'Create your account':'Welcome back' }}</h1><p class="muted">Save bookmarks, follow donghua and sync your watch history.</p>
<form method="post" action="{{ $register?route('member.register.store'):route('member.login.store') }}">@csrf
@if($register)<div class="field"><label for="name">Name</label><input id="name" name="name" required maxlength="100" autocomplete="name" value="{{ old('name') }}"></div>@endif
<div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" required maxlength="254" autocomplete="username" value="{{ old('email') }}"></div>
<div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required maxlength="72" autocomplete="{{ $register?'new-password':'current-password' }}" @if($register) minlength="12" @endif>@if($register)<small class="help">At least 12 characters.</small>@endif</div>
@if($register)<div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></div>@endif
<button class="full" type="submit">{{ $register?'Create Account':'Sign In' }}</button></form>
@if(!$register && \App\Services\Members\AccountMail::enabled())<p><a href="{{ route('password.request') }}">Forgot password?</a></p>@endif
@if($register || \App\Services\Members\AccountMail::registrationOpen())<p class="muted">{{ $register?'Already have an account?':'New to Donghua4All?' }} <a href="{{ $register?route('member.login'):route('member.register') }}" style="color:#f87171">{{ $register?'Sign in':'Create account' }}</a></p>@endif
</section>
@endsection