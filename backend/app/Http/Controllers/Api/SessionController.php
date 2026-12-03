<?php

namespace App\Http\Controllers\Api;

use App\Accounts\AccountInput;
use App\Accounts\Identity;
use App\Auth\ApiTokens;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class SessionController
{
    public function store(Request $request, ApiTokens $tokens, Identity $identity): JsonResponse
    {
        $credentials = AccountInput::credentials($request);
        $session = DB::transaction(function () use ($credentials, $tokens, $identity): array {
            $usuario = $identity->authenticate($credentials, lock: true);
            abort_unless($usuario, 401, 'E-mail ou senha inválidos.');

            $empresa = DB::table('empresas')->where('id', $usuario->empresa_id)->first(['slug', 'nome', 'fuso']);
            $expires = now()->addHours(12);

            return [
                'token_type' => 'Bearer',
                'access_token' => $tokens->issue($usuario, $expires),
                'expira_em' => $expires->toIso8601String(),
                'empresa' => $empresa,
                'usuario' => ['id' => $usuario->id, 'nome' => $usuario->nome, 'perfil' => $identity->profile($usuario)],
                'troca_senha_obrigatoria' => $usuario->troca_senha_obrigatoria,
            ];
        });

        return response()->json($session)->header('Cache-Control', 'no-store');
    }

    public function changePassword(Request $request, Identity $identity): Response
    {
        $data = AccountInput::confirmation($request, invite: false);
        $identity->changeTemporaryPassword($request->user(), $data['senha']);

        return response()->noContent();
    }

    public function destroy(Request $request, ApiTokens $tokens): Response
    {
        $tokens->revoke($request->user(), $request->bearerToken());

        return response()->noContent();
    }
}
