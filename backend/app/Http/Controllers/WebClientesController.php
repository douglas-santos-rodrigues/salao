<?php

namespace App\Http\Controllers;

use App\Clientes\CadastroClientes;
use App\Clientes\PermissoesClientes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebClientesController
{
    public function __construct(private CadastroClientes $cadastro, private PermissoesClientes $permissoes) {}

    public function index(Request $request): View|RedirectResponse
    {
        $usuario = $request->user();
        try {
            $filtros = $this->cadastro->filtros($request->query());
        } catch (ValidationException $exception) {
            return to_route('painel.clientes')->withErrors($exception->errors());
        }

        return view('clientes', [
            'filtros' => $filtros,
            'clientes' => $this->cadastro->listar($usuario, $filtros),
            'podeCriar' => $this->permissoes->permite($usuario, 'criar'),
            'podeEditar' => $this->permissoes->permite($usuario, 'editar'),
            'podeMudarStatus' => $this->permissoes->permite($usuario, 'desativar'),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        abort_unless($this->permissoes->permite($request->user(), 'consultar')
            && $this->permissoes->permite($request->user(), 'criar'), 403);

        return $this->formulario($request, null);
    }

    public function edit(Request $request, int $id): View|RedirectResponse
    {
        abort_unless($this->permissoes->permite($request->user(), 'consultar'), 403);

        return $this->formulario($request, $this->cadastro->paraEdicao($request->user(), $id));
    }

    public function store(Request $request): RedirectResponse
    {
        $filtros = $this->cadastro->filtros($request->query());
        try {
            $this->cadastro->salvar($request->user(), $request->all());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('painel.clientes.novo', $filtros));
        }

        return to_route('painel.clientes')->with('status', 'Cliente cadastrado.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $filtros = $this->cadastro->filtros($request->query());
        try {
            $this->cadastro->salvar($request->user(), $request->all(), $id);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('painel.clientes.editar', ['id' => $id] + $filtros));
        }

        return to_route('painel.clientes', $filtros)->with('status', 'Cliente atualizado.');
    }

    public function status(Request $request, int $id): RedirectResponse
    {
        $filtros = $this->cadastro->filtros($request->query());
        $this->cadastro->mudarStatus($request->user(), $id, $request->all());

        return to_route('painel.clientes', $filtros)
            ->with('status', $request->boolean('ativo') ? 'Cliente reativado.' : 'Cliente desativado.');
    }

    private function formulario(Request $request, ?object $cliente): View|RedirectResponse
    {
        try {
            $filtros = $this->cadastro->filtros($request->query());
        } catch (ValidationException $exception) {
            return to_route('painel.clientes')->withErrors($exception->errors());
        }

        return view('cliente-formulario', ['cliente' => $cliente, 'filtros' => $filtros]);
    }
}
