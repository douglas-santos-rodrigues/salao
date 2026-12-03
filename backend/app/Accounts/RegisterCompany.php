<?php

namespace App\Accounts;

use App\Catalogo\PermissoesCatalogo;
use App\Clientes\PermissoesClientes;
use App\Jobs\SendAccountLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterCompany
{
    public function __construct(private Identity $identity) {}

    public function start(array $data): void
    {
        $token = bin2hex(random_bytes(32));
        DB::transaction(function () use ($data, $token): void {
            $this->identity->lockAvailableEmail($data['email']);
            DB::table('cadastros_empresa')->upsert([[
                'email' => $data['email'],
                'nome' => $data['nome'],
                'empresa_nome' => $data['empresa_nome'],
                'token_hash' => hash('sha256', $token),
                'expira_em' => now()->addHours(48),
            ]], ['email']);
        });
        SendAccountLink::dispatch('cadastro', $data['email'], $token);
    }

    public function pending(string $token): object
    {
        $pending = DB::table('cadastros_empresa')->where('token_hash', hash('sha256', $token))
            ->where('expira_em', '>', now())->first();
        abort_unless($pending, 410, 'Confirmação inválida, vencida ou já concluída.');

        return $pending;
    }

    public function complete(string $token, string $password): void
    {
        $hash = hash('sha256', $token);
        DB::transaction(function () use ($hash, $password): void {
            $candidate = DB::table('cadastros_empresa')->where('token_hash', $hash)->value('email');
            abort_unless($candidate, 410, 'Confirmação inválida ou já concluída.');
            $this->identity->lockAvailableEmail($candidate);
            $pending = DB::table('cadastros_empresa')->where('token_hash', $hash)
                ->where('expira_em', '>', now())->lockForUpdate()->first();
            abort_unless($pending, 410, 'Confirmação inválida ou vencida.');

            $empresa = DB::table('empresas')->insertGetId([
                'nome' => $pending->empresa_nome,
                'slug' => (Str::slug($pending->empresa_nome) ?: 'barbearia').'-'.Str::lower(Str::random(12)),
            ]);
            DB::table('configuracoes')->insert(['empresa_id' => $empresa]);
            $admin = DB::table('perfis')->insertGetId(['empresa_id' => $empresa, 'nome' => 'gestor']);
            PermissoesClientes::conceder($empresa, $admin);
            PermissoesCatalogo::conceder($empresa, $admin, 'gestor');
            foreach (['profissional' => 'proprio', 'recepcionista' => 'todos'] as $perfil => $alcance) {
                $id = DB::table('perfis')->insertGetId(['empresa_id' => $empresa, 'nome' => $perfil]);
                PermissoesClientes::conceder($empresa, $id);
                PermissoesCatalogo::conceder($empresa, $id, $perfil);
                DB::table('permissoes_perfil')->insert([
                    'empresa_id' => $empresa, 'perfil_id' => $id,
                    'recurso' => 'agenda', 'acao' => 'consultar', 'alcance' => $alcance,
                ]);
            }

            DB::table('usuarios')->insert([
                'empresa_id' => $empresa, 'perfil_id' => $admin, 'nome' => $pending->nome,
                'email' => $pending->email, 'email_verificado_em' => now(), 'senha_hash' => Hash::make($password),
            ]);
            DB::table('cadastros_empresa')->where('token_hash', $hash)->delete();
        });
    }
}
