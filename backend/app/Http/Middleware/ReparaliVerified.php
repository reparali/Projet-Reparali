<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReparaliVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()?->email_verified_at) {
            return response()->json(['verification_required'=>true,
                'email'=>$request->user()?->email,
                'message'=>'Vérification e-mail obligatoire avant d’accéder à vos données.'],403);
        }
        return $next($request);
    }
}
