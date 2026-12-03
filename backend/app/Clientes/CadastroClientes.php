<?php

namespace App\Clientes;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CadastroClientes
{
    private const CAMPOS = ['id', 'nome', 'telefone', 'email', 'aniversario_dia', 'aniversario_mes', 'observacoes', 'ativo'];

    public function __construct(private PermissoesClientes $permissoes) {}

    public function filtros(array $entrada): array
    {
        return Validator::make($entrada, [
            'busca' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:ativos,inativos'],
        ], [
            'busca.max' => 'A busca pode ter até 255 caracteres.',
            'busca.string' => 'Informe um texto para buscar.',
            'status.in' => 'Escolha clientes ativos ou inativos.',
        ])->validate() + ['busca' => null, 'status' => null];
    }

    public function listar(User $usuario, array $filtros): Collection
    {
        $this->autorizar($usuario, 'consultar');
        $clientes = $this->clientes($usuario)->where('ativo', $filtros['status'] !== 'inativos');
        $busca = trim($filtros['busca'] ?? '');
        if ($busca !== '') {
            $texto = '%'.strtr($busca, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $digitos = preg_match('/^[+0-9().\s-]+$/D', $busca) ? preg_replace('/\D/', '', $busca) : '';
            $clientes->where(function (Builder $query) use ($texto, $digitos): void {
                $query->whereRaw("nome ILIKE ? ESCAPE '!'", [$texto])
                    ->orWhereRaw("email ILIKE ? ESCAPE '!'", [$texto]);
                if ($digitos !== '') {
                    $query->orWhere('telefone', 'like', '%'.$digitos.'%');
                }
            });
        }

        return $clientes->orderByRaw('lower(nome)')->orderBy('id')->get(self::CAMPOS);
    }

    public function paraEdicao(User $usuario, int $id): object
    {
        $this->autorizar($usuario, 'editar');

        return $this->encontrar($usuario, $id);
    }

    public function salvar(User $usuario, array $entrada, ?int $id = null): object
    {
        $this->autorizar($usuario, $id === null ? 'criar' : 'editar');
        if ($id !== null) {
            $this->encontrar($usuario, $id);
        }
        $dados = $this->validar($entrada);

        return DB::transaction(function () use ($usuario, $dados, $id): object {
            // Serializa a consulta e a gravação do telefone na mesma empresa.
            abort_unless(DB::table('empresas')->where('id', $usuario->empresa_id)
                ->where('ativo', true)->lockForUpdate()->first(['id']), 403);
            $clientes = $this->clientes($usuario);
            if ($dados['telefone'] !== null
                && ! DB::table('configuracoes')->where('empresa_id', $usuario->empresa_id)->value('celular_repetido')
                && (clone $clientes)->where('telefone', $dados['telefone'])
                    ->when($id !== null, fn (Builder $query) => $query->where('id', '<>', $id))->exists()) {
                throw ValidationException::withMessages(['telefone' => 'Já existe um cliente com esse telefone nesta empresa.']);
            }

            if ($id === null) {
                $id = $clientes->insertGetId($dados + ['empresa_id' => $usuario->empresa_id]);
            } else {
                abort_unless($clientes->where('id', $id)->update($dados), 404);
            }

            return $this->encontrar($usuario, $id);
        });
    }

    public function mudarStatus(User $usuario, int $id, array $entrada): void
    {
        $this->autorizar($usuario, 'desativar');
        $this->encontrar($usuario, $id);
        $dados = Validator::make($entrada, ['ativo' => ['required', 'boolean']], [
            'ativo.required' => 'Informe o status do cliente.',
            'ativo.boolean' => 'Informe um status válido para o cliente.',
        ])->validate();

        abort_unless($this->clientes($usuario)->where('id', $id)->update(['ativo' => (bool) $dados['ativo']]), 404);
    }

    private function clientes(User $usuario): Builder
    {
        return DB::table('clientes')->where('empresa_id', $usuario->empresa_id);
    }

    private function encontrar(User $usuario, int $id): object
    {
        return $this->clientes($usuario)->where('id', $id)->first(self::CAMPOS) ?? abort(404);
    }

    private function autorizar(User $usuario, string $acao): void
    {
        abort_unless($this->permissoes->permite($usuario, $acao), 403, 'Você não tem permissão para esta ação.');
    }

    private function validar(array $entrada): array
    {
        foreach (['aniversario_dia', 'aniversario_mes'] as $campo) {
            if (is_string($entrada[$campo] ?? null) && preg_match('/^[0-9]{1,2}$/D', $entrada[$campo])) {
                $entrada[$campo] = (int) $entrada[$campo];
            }
        }

        $dados = Validator::make($entrada, [
            'nome' => ['required', 'string', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9().\s-]+$/D'],
            'email' => ['nullable', 'string', 'max:254', 'email'],
            'aniversario_dia' => ['nullable', 'required_with:aniversario_mes', 'integer:strict', 'between:1,31'],
            'aniversario_mes' => ['nullable', 'required_with:aniversario_dia', 'integer:strict', 'between:1,12'],
            'observacoes' => ['nullable', 'string', 'max:5000'],
        ], [
            'nome.required' => 'Informe o nome do cliente.',
            'email.email' => 'Informe um e-mail válido.',
            'aniversario_dia.required_with' => 'Informe também o dia do aniversário.',
            'aniversario_mes.required_with' => 'Informe também o mês do aniversário.',
            'aniversario_dia.integer' => 'Informe o dia do aniversário em números.',
            'aniversario_mes.integer' => 'Informe o mês do aniversário em números.',
            'aniversario_dia.between' => 'Informe um dia entre 1 e 31.',
            'aniversario_mes.between' => 'Informe um mês entre 1 e 12.',
            'telefone.regex' => 'Informe um telefone válido com DDD.',
            '*.string' => 'Informe um texto válido.',
            '*.max' => 'Use até :max caracteres neste campo.',
        ])->validate() + array_fill_keys(['telefone', 'email', 'aniversario_dia', 'aniversario_mes', 'observacoes'], null);

        if ($dados['aniversario_dia'] !== null
            && ! checkdate((int) $dados['aniversario_mes'], (int) $dados['aniversario_dia'], 2000)) {
            throw ValidationException::withMessages(['aniversario_dia' => 'Informe um dia válido para o mês do aniversário.']);
        }
        if ($dados['telefone'] !== null) {
            $dados['telefone'] = $this->normalizarTelefone($dados['telefone']);
        }

        return $dados;
    }

    private function normalizarTelefone(string $telefone): string
    {
        $digitos = preg_replace('/\D/', '', $telefone);
        if (! str_starts_with($telefone, '+') && in_array(strlen($digitos), [10, 11], true)) {
            $digitos = '55'.$digitos;
        }
        $valido = str_starts_with($digitos, '55')
            ? preg_match('/^55[1-9][0-9]{9,10}$/D', $digitos)
            : str_starts_with($telefone, '+') && preg_match('/^[1-9][0-9]{7,14}$/D', $digitos);
        if (! $valido) {
            throw ValidationException::withMessages(['telefone' => 'Informe o telefone com DDD ou com o código do país precedido de +.']);
        }

        return '+'.$digitos;
    }
}
