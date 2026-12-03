<?php

namespace App\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ValidateWebSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user->ativo || ! hash_equals(hash('sha256', $user->getAuthPassword()), (string) $request->session()->get('senha_fingerprint'))
            || ! DB::table('empresas')->where('id', $user->empresa_id)->where('ativo', true)->exists()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
