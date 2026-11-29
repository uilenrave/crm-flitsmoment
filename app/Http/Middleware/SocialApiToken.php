<?php

namespace App\Http\Middleware;

use App\Models\SocialApiToken as TokenModel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bearer-auth voor de read-only Sociana-API. Zoekt het (gehashte) token op; zet het account
 * op de request zodat controllers erop kunnen filteren.
 */
class SocialApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();

        if (! $plain) {
            return response()->json(['error' => 'Geen bearer-token.'], 401);
        }

        $token = TokenModel::where('token', TokenModel::hashToken($plain))
            ->whereNull('revoked_at')
            ->first();

        if (! $token) {
            return response()->json(['error' => 'Ongeldig of ingetrokken token.'], 401);
        }

        $token->forceFill(['last_used_at' => now()])->saveQuietly();

        $request->attributes->set('social_account_id', $token->account_id);
        $request->attributes->set('social_token', $token);

        return $next($request);
    }
}
