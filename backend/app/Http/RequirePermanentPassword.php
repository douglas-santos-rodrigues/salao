<?php

namespace App\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePermanentPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->troca_senha_obrigatoria) {
            if ($request->is('api/*')) {
                abort(403, 'Troque a senha temporária antes de continuar.');
            }

            return redirect()->route('senha');
        }

        return $next($request);
    }
}
