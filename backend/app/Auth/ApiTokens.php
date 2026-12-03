<?php

namespace App\Auth;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class ApiTokens
{
    public function issue(User $user, CarbonInterface $expiresAt): string
    {
        $token = bin2hex(random_bytes(32));

        DB::table('api_tokens')->insert([
            'token_hash' => hash('sha256', $token),
            'empresa_id' => $user->empresa_id,
            'usuario_id' => $user->id,
            'expira_em' => $expiresAt->toIso8601String(),
        ]);

        return $token;
    }

    public function authenticate(?string $token): ?User
    {
        if ($token === null || ! preg_match('/\A[0-9a-f]{64}\z/', $token)) {
            return null;
        }

        return User::query()
            ->select('usuarios.*')
            ->join('api_tokens', function (JoinClause $join): void {
                $join->on('usuarios.empresa_id', '=', 'api_tokens.empresa_id')
                    ->on('usuarios.id', '=', 'api_tokens.usuario_id');
            })
            ->join('empresas', 'empresas.id', '=', 'usuarios.empresa_id')
            ->where('api_tokens.token_hash', hash('sha256', $token))
            ->where('api_tokens.expira_em', '>', now()->toIso8601String())
            ->where('usuarios.ativo', true)
            ->where('empresas.ativo', true)
            ->first();
    }

    public function revoke(User $user, string $token): void
    {
        DB::table('api_tokens')
            ->where('empresa_id', $user->empresa_id)
            ->where('usuario_id', $user->id)
            ->where('token_hash', hash('sha256', $token))
            ->delete();
    }
}
