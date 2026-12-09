<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireMember
{
    public function handle(Request $request,Closure $next): Response
    {
        $user=$request->user();
        if(!$user)return $request->expectsJson()?response()->json(['message'=>'Unauthenticated.'],401):redirect()->guest(route('member.login'));
        if(!$user->isMemberActive()){
            if($user->role==='member'){
                Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();
                return $request->expectsJson()?response()->json(['message'=>'Account is unavailable.'],401):redirect()->route('member.login')->withErrors(['email'=>'Account is unavailable.']);
            }
            abort(403);
        }
        return $next($request);
    }
}
