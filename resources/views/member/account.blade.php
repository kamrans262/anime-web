@extends('member.layout')
@section('title','My Account')
@section('content')
<h1>My Account</h1>@include('member.nav')
<section class="panel"><h2>Profile</h2><form method="post" action="{{ route('member.update') }}">@csrf @method('PATCH')<div class="field"><label for="name">Name</label><input id="name" name="name" required maxlength="100" value="{{ old('name',$member->name) }}"></div><p class="muted">{{ $member->email }}</p><button>Save Profile</button></form></section>
@if(\App\Services\Members\AccountMail::enabled() && !$member->email_verified_at)<section class="panel"><h2>Verify your email</h2><p>Confirm your email address so you can recover your account.</p><form method="post" action="{{ route('verification.send') }}">@csrf<button class="secondary">Resend Verification Email</button></form></section>@endif
<section class="panel"><h2>Change Password</h2><form method="post" action="{{ route('member.password') }}">@csrf @method('PUT')
<div class="field"><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required maxlength="72"></div>
<div class="field"><label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="12" maxlength="72"></div><div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="12" maxlength="72"></div><small class="help">Changing your password signs you out on other devices.</small><button>Change Password</button></form></section>
@endsection