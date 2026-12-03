<?php

namespace App\Accounts;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class Identity
{
    private const DUMMY_HASH = '$2y$12$u8h9xr1.uDCa73pzA9s1R.uWoIWeOTzTGtpM6Do3VZz.wKFPCOJne';

    public static function normalize(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
    }

    public static function emailRules(): array
    {
        return ['required', 'string', 'max:254', 'email:rfc', 'regex:/\A[!-~]+\z/'];
    }

    public static function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'min:8', function ($attribute, $value, $fail): void {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('Use uma senha de até 72 bytes, sem caracteres nulos.');
            }
        }];
    }

    public function authenticate(array $credentials, bool $lock = false): ?User
    {
        $query = User::query()->select('usuarios.*')->join('empresas', 'empresas.id', '=', 'usuarios.empresa_id')
            ->where('usuarios.email', $credentials['email'])->where('usuarios.ativo', true)
            ->where('empresas.ativo', true);
        $user = ($lock ? $query->lock('for update of usuarios') : $query)->first();
        $senha = $credentials['senha'];

        if (strlen($senha) > 72 || str_contains($senha, "\0")
            || ! password_verify($senha, $user?->getAuthPassword() ?? self::DUMMY_HASH)) {
            return null;
        }

        return $user;
    }

    public function profile(User $user): ?string
    {
        return DB::table('perfis')->where('empresa_id', $user->empresa_id)
            ->where('id', $user->perfil_id)->value('nome');
    }

    public function requireAdmin(User $user): void
    {
        abort_unless($this->profile($user) === 'gestor', 403, 'Apenas o Admin pode gerenciar a equipe.');
    }

    public function lockAvailableEmail(string $email): void
    {
        DB::select('select pg_advisory_xact_lock(hashtextextended(?, 0))', [$email]);
        if (DB::table('usuarios')->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Este e-mail já está vinculado a uma conta.']);
        }
    }

    public function changeTemporaryPassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($current->troca_senha_obrigatoria, 409, 'A troca de primeiro acesso já foi concluída.');
            if (password_verify($password, $current->getAuthPassword())) {
                throw ValidationException::withMessages(['senha' => 'Escolha uma senha diferente da temporária.']);
            }
            $current->forceFill(['senha_hash' => Hash::make($password), 'troca_senha_obrigatoria' => false])->save();
            DB::table('api_tokens')->where('usuario_id', $current->id)->delete();
        });
    }

    public function requestDeletion(User $user): void
    {
        DB::table('usuarios')->where('id', $user->id)->where('empresa_id', $user->empresa_id)
            ->whereNull('exclusao_solicitada_em')->update(['exclusao_solicitada_em' => now()]);
    }
}
