<?php
namespace App\Http\Middleware;

use App\Models\MobileToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MemberToken
{
    public function handle(Request $request,Closure $next): Response
    {
        $plain=$request->bearerToken();
        $token=is_string($plain) && preg_match('/^[a-f0-9]{64}$/D',$plain)
            ? MobileToken::with('user')->where('token_hash',hash('sha256',$plain))->where('expires_at','>',now())->first() : null;
        if(!$token || !$token->user?->isMemberActive())return response()->json(['message'=>'Unauthenticated.'],401)->header('Cache-Control','private, no-store');
        $request->setUserResolver(fn($guard=null)=>$token->user);
        $request->attributes->set('member_token',$token);
        $response=$next($request);$response->headers->set('Cache-Control','private, no-store');return $response;
    }
}
