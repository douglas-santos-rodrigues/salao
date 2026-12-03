<?php

namespace App\Accounts;

use App\Jobs\SendAccountLink;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class Team
{
    public function __construct(private Identity $identity) {}

    public function list(User $admin): array
    {
        $this->identity->requireAdmin($admin);
        $empresa = $admin->empresa_id;

        return [
            'contas' => DB::table('usuarios as u')->join('perfis as p', 'p.id', '=', 'u.perfil_id')
                ->where('u.empresa_id', $empresa)->orderBy('u.nome')
                ->get(['u.id', 'u.nome', 'u.email', 'p.nome as perfil']),
            'profissionais' => DB::table('profissionais')->where('empresa_id', $empresa)
                ->where('ativo', true)->whereNull('usuario_id')->orderBy('nome')->get(['id', 'nome']),
            'convites' => $this->invites($empresa)->orderByDesc('id')->get([
                'id', 'nome', 'email', 'perfil', 'canal', 'expira_em', 'usado_em', 'revogado_em', 'envio',
            ])->map(function (object $invite): object {
                $invite->expira_em = CarbonImmutable::parse($invite->expira_em)->toIso8601String();

                return $invite;
            }),
        ];
    }

    public function createAccount(User $admin, array $data): void
    {
        $this->asAdmin($admin, function () use ($admin, $data): void {
            $this->createUser($admin->empresa_id, $data, $data['senha'], true);
        });
    }

    public function invite(User $admin, array $data): array
    {
        $token = $this->asAdmin($admin, function () use ($admin, $data): string {
            $this->identity->lockAvailableEmail($data['email']);
            $this->profileId($admin->empresa_id, $data['perfil']);
            $this->lockProfessional($admin->empresa_id, $data['profissional_id'] ?? null);
            $this->invites($admin->empresa_id)->where('email', $data['email'])
                ->whereNull('usado_em')->whereNull('revogado_em')->update(['revogado_em' => now()]);

            $token = bin2hex(random_bytes(32));
            $this->invites($admin->empresa_id)->insert(Arr::only($data, [
                'email', 'nome', 'perfil', 'profissional_id', 'canal',
            ]) + $this->linkFields($token, $data['canal']) + ['empresa_id' => $admin->empresa_id]);

            return $token;
        });

        return $this->deliver($data['canal'], $data['email'], $token);
    }

    public function resend(User $admin, int $id): array
    {
        [$invite, $token] = $this->asAdmin($admin, function () use ($admin, $id): array {
            $invite = $this->invites($admin->empresa_id)->where('id', $id)->lockForUpdate()->first();
            abort_unless($invite, 404);
            abort_if($invite->usado_em || $invite->revogado_em, 409, 'Este convite já foi encerrado.');
            $this->identity->lockAvailableEmail($invite->email);
            $this->profileId($admin->empresa_id, $invite->perfil);
            $this->lockProfessional($admin->empresa_id, $invite->profissional_id);

            $token = bin2hex(random_bytes(32));
            $this->invites($admin->empresa_id)->where('id', $id)->update($this->linkFields($token, $invite->canal));

            return [$invite, $token];
        });

        return $this->deliver($invite->canal, $invite->email, $token);
    }

    public function revoke(User $admin, int $id): void
    {
        $this->asAdmin($admin, function () use ($admin, $id): void {
            $query = $this->invites($admin->empresa_id)->where('id', $id);
            $invite = $query->lockForUpdate()->first();
            abort_unless($invite, 404);
            abort_if($invite->usado_em, 409, 'Este convite já foi usado.');
            if (! $invite->revogado_em) {
                $query->update(['revogado_em' => now()]);
            }
        });
    }

    public function activeInvite(string $token, bool $lock = false): object
    {
        $query = DB::table('convites_equipe')->where('token_hash', hash('sha256', $token))
            ->whereNull('revogado_em')->whereNull('usado_em')->where('expira_em', '>', now());
        $invite = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($invite, 410, 'Convite inválido, vencido ou encerrado.');

        return $invite;
    }

    public function accept(string $token, array $data): void
    {
        $candidate = $this->activeInvite($token);
        DB::transaction(function () use ($candidate, $token, $data): void {
            $this->lockCompany($candidate->empresa_id);
            $invite = $this->activeInvite($token, lock: true);
            if ($data['email'] !== $invite->email) {
                throw ValidationException::withMessages(['email' => 'Informe o mesmo e-mail indicado no convite.']);
            }
            $this->createUser($invite->empresa_id, (array) $invite, $data['senha'], false);
            $this->invites($invite->empresa_id)->where('id', $invite->id)->update(['usado_em' => now()]);
        });
    }

    private function asAdmin(User $admin, callable $action): mixed
    {
        $this->identity->requireAdmin($admin);

        return DB::transaction(function () use ($admin, $action): mixed {
            $this->lockCompany($admin->empresa_id);
            $current = User::query()->where('empresa_id', $admin->empresa_id)
                ->where('ativo', true)->lockForUpdate()->find($admin->id);
            abort_unless($current && ! $current->troca_senha_obrigatoria, 403);
            $this->identity->requireAdmin($current);

            return $action();
        });
    }

    private function lockCompany(int $empresa): void
    {
        abort_unless(DB::table('empresas')->where('id', $empresa)->where('ativo', true)->lockForUpdate()->first(), 403);
    }

    private function createUser(int $empresa, array $data, string $password, bool $temporary): void
    {
        $this->identity->lockAvailableEmail($data['email']);
        $perfil = $this->profileId($empresa, $data['perfil']);
        $professional = $this->lockProfessional($empresa, $data['profissional_id'] ?? null);
        $user = DB::table('usuarios')->insertGetId([
            'empresa_id' => $empresa, 'perfil_id' => $perfil, 'nome' => $data['nome'], 'email' => $data['email'],
            'senha_hash' => Hash::make($password), 'troca_senha_obrigatoria' => $temporary,
            'email_verificado_em' => ! $temporary && $data['canal'] === 'email' ? now() : null,
        ]);
        if ($data['perfil'] === 'profissional') {
            if ($professional) {
                DB::table('profissionais')->where('empresa_id', $empresa)->where('id', $professional)
                    ->update(['usuario_id' => $user]);
            } else {
                DB::table('profissionais')->insert(['empresa_id' => $empresa, 'usuario_id' => $user, 'nome' => $data['nome']]);
            }
        }
    }

    private function profileId(int $empresa, string $role): int
    {
        abort_unless(in_array($role, ['profissional', 'recepcionista'], true), 422, 'Perfil inválido.');
        $profile = DB::table('perfis')->where('empresa_id', $empresa)->where('nome', $role)->value('id');
        abort_unless($profile, 422, 'Perfil indisponível nesta barbearia.');

        return $profile;
    }

    private function lockProfessional(int $empresa, ?int $id): ?int
    {
        if ($id !== null && ! DB::table('profissionais')->where('empresa_id', $empresa)->where('id', $id)
            ->where('ativo', true)->whereNull('usuario_id')->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['profissional_id' => 'Profissional indisponível nesta barbearia.']);
        }

        return $id;
    }

    private function invites(int $empresa): Builder
    {
        return DB::table('convites_equipe')->where('empresa_id', $empresa);
    }

    private function linkFields(string $token, string $channel): array
    {
        return [
            'token_hash' => hash('sha256', $token), 'expira_em' => now()->addHours(48),
            'envio' => $channel === 'email' ? 'pendente' : null,
        ];
    }

    private function deliver(string $channel, string $email, string $token): array
    {
        if ($channel === 'whatsapp') {
            return ['link' => rtrim(config('app.url'), '/').route('convite', $token, false)];
        }

        try {
            SendAccountLink::dispatch('convite', $email, $token);
        } catch (\Throwable $error) {
            DB::table('convites_equipe')->where('token_hash', hash('sha256', $token))->update(['envio' => 'falhou']);
            report($error);

            return ['link' => null, 'envio' => 'falhou'];
        }

        return ['link' => null, 'envio' => 'pendente'];
    }
}
