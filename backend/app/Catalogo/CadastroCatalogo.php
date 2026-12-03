<?php

namespace App\Catalogo;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CadastroCatalogo
{
    public const SERVICOS = 'servicos';
    public const CATEGORIAS = 'categorias-servicos';

    private const CAMPOS_SERVICO = [
        's.id', 's.nome', 's.categoria_id', 'c.nome as categoria_nome', 's.duracao_minutos',
        's.observacoes', 's.ativo',
    ];

    public function __construct(private PermissoesCatalogo $permissoes) {}

    public function autorizar(User $usuario, string $recurso, string $acao): void
    {
        $permissoes = $this->permissoes->acoes($usuario, $recurso);
        abort_unless($permissoes['consultar'] && $permissoes[$acao], 403);
    }

    public function filtros(array $entrada, string $recurso): array
    {
        $regras = ['busca' => ['nullable', 'string', 'max:255']];
        if ($recurso === self::SERVICOS) {
            $regras['status'] = ['nullable', 'in:ativos,inativos'];
        }

        return Validator::make($entrada, $regras, [
            'busca.string' => 'Informe um texto para buscar.',
            'busca.max' => 'A busca pode ter até 255 caracteres.',
            'status.in' => 'Escolha serviços ativos ou inativos.',
        ])->validate();
    }

    public function listarServicos(User $usuario, array $filtros): Collection
    {
        $this->autorizar($usuario, self::SERVICOS, 'consultar');
        $busca = $filtros['busca'] ?? '';
        $query = $this->consultaServicos($usuario)->where('s.ativo', ($filtros['status'] ?? '') !== 'inativos');
        if ($busca !== '') {
            $query->where(function (Builder $query) use ($busca): void {
                $query->whereRaw('strpos(lower(s.nome), lower(?)) > 0', [$busca])
                    ->orWhereRaw('strpos(lower(c.nome), lower(?)) > 0', [$busca]);
            });
        }

        return $query->orderByRaw('lower(s.nome)')->orderBy('s.id')->get();
    }

    public function listarCategorias(User $usuario, string $busca = ''): Collection
    {
        $this->autorizar($usuario, self::CATEGORIAS, 'consultar');

        return $this->categorias($usuario)
            ->when($busca !== '', fn (Builder $query) => $query->whereRaw('strpos(lower(nome), lower(?)) > 0', [$busca]))
            ->orderByRaw('lower(nome)')->orderBy('id')->get(['id', 'nome']);
    }

    public function servicoParaEditar(User $usuario, int $id): object
    {
        $this->autorizar($usuario, self::SERVICOS, 'editar');

        return $this->encontrarServico($usuario, $id);
    }

    public function categoriaParaEditar(User $usuario, int $id): object
    {
        $this->autorizar($usuario, self::CATEGORIAS, 'editar');

        return $this->categorias($usuario)->where('id', $id)->first(['id', 'nome']) ?? abort(404);
    }

    public function salvarServico(User $usuario, array $entrada, ?int $id = null): object
    {
        $this->autorizar($usuario, self::SERVICOS, $id === null ? 'criar' : 'editar');
        if ($id !== null) {
            $this->encontrarServico($usuario, $id);
        }

        // JSON fracionário seria convertido para float antes da validação. O contrato usa texto.
        $preco = $entrada['preco_base'] ?? null;
        $entrada['preco_base'] = is_int($preco) ? (string) $preco : $preco;
        $categoria = $entrada['categoria_id'] ?? null;
        $entrada['categoria_id'] = is_int($categoria) || is_string($categoria) ? (string) $categoria : null;
        $duracao = $entrada['duracao_minutos'] ?? null;
        $entrada['duracao_minutos'] = is_int($duracao) || is_string($duracao) ? (string) $duracao : null;

        $dados = Validator::make($entrada, [
            'nome' => ['required', 'string', 'max:255'],
            'categoria_id' => ['required', 'regex:/\A[0-9]+\z/', 'integer', 'min:1'],
            'duracao_minutos' => ['required', 'regex:/\A[0-9]+\z/', 'integer', 'between:1,2147483647'],
            'preco_base' => ['required', 'string', 'regex:/\A[0-9]{1,12}(?:[.,][0-9]{1,2})?\z/'],
            'observacoes' => ['nullable', 'string', 'max:5000'],
        ], [
            'nome.required' => 'Informe o nome.',
            'categoria_id.*' => 'Escolha uma categoria de serviços.',
            'duracao_minutos.*' => 'Informe uma duração inteira entre 1 e 2147483647 minutos.',
            'preco_base.*' => 'Informe um preço não negativo com até 12 dígitos inteiros e duas casas decimais.',
        ])->validate();

        if (! $this->categorias($usuario)->where('id', $dados['categoria_id'])->exists()) {
            throw ValidationException::withMessages(['categoria_id' => 'Escolha uma categoria de serviços desta empresa.']);
        }
        $dados['preco_base'] = str_replace(',', '.', $dados['preco_base']);
        $dados['observacoes'] ??= null;

        return DB::transaction(function () use ($usuario, $id, $dados): object {
            if ($id === null) {
                $id = $this->servicos($usuario)->insertGetId($dados + ['empresa_id' => $usuario->empresa_id]);
            } else {
                abort_unless($this->servicos($usuario)->where('id', $id)->update($dados), 404);
            }

            return $this->encontrarServico($usuario, $id);
        });
    }

    public function mudarStatus(User $usuario, int $id, array $entrada): void
    {
        $this->autorizar($usuario, self::SERVICOS, 'desativar');
        $dados = Validator::make($entrada, ['ativo' => ['required', 'boolean']], [
            'ativo.*' => 'Informe um status válido para o serviço.',
        ])->validate();

        abort_unless($this->servicos($usuario)->where('id', $id)->update(['ativo' => (bool) $dados['ativo']]), 404);
    }

    public function salvarCategoria(User $usuario, array $entrada, ?int $id = null): object
    {
        $this->autorizar($usuario, self::CATEGORIAS, $id === null ? 'criar' : 'editar');
        if ($id !== null) {
            $this->categoriaParaEditar($usuario, $id);
        }
        $dados = Validator::make($entrada, ['nome' => ['required', 'string', 'max:255']], [
            'nome.required' => 'Informe o nome da categoria.',
        ])->validate();

        return DB::transaction(function () use ($usuario, $id, $dados): object {
            // Serializa a criação e a renomeação para impedir duplicatas por diferenças de caixa.
            DB::table('empresas')->where('id', $usuario->empresa_id)->lockForUpdate()->first(['id']);
            $categorias = $this->categorias($usuario);
            $duplicada = (clone $categorias)->whereRaw('lower(nome) = lower(?)', [$dados['nome']])
                ->when($id !== null, fn (Builder $query) => $query->where('id', '<>', $id))->exists();
            if ($duplicada) {
                throw ValidationException::withMessages(['nome' => 'Já existe uma categoria de serviços com esse nome.']);
            }

            if ($id === null) {
                $id = $categorias->insertGetId($dados + ['empresa_id' => $usuario->empresa_id, 'tipo' => 'servico']);
            } else {
                abort_unless($categorias->where('id', $id)->update($dados), 404);
            }

            return (object) ['id' => $id, 'nome' => $dados['nome']];
        });
    }

    private function categorias(User $usuario): Builder
    {
        return DB::table('categorias')->where('empresa_id', $usuario->empresa_id)->where('tipo', 'servico');
    }

    private function servicos(User $usuario): Builder
    {
        return DB::table('servicos')->where('empresa_id', $usuario->empresa_id);
    }

    private function consultaServicos(User $usuario): Builder
    {
        return DB::table('servicos as s')->where('s.empresa_id', $usuario->empresa_id)
            ->leftJoin('categorias as c', function (JoinClause $join): void {
                $join->on('c.empresa_id', '=', 's.empresa_id')->on('c.id', '=', 's.categoria_id')->where('c.tipo', 'servico');
            })->select(self::CAMPOS_SERVICO)->selectRaw('s.preco_base::text as preco_base');
    }

    private function encontrarServico(User $usuario, int $id): object
    {
        return $this->consultaServicos($usuario)->where('s.id', $id)->first() ?? abort(404);
    }
}
