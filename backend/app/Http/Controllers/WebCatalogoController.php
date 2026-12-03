<?php

namespace App\Http\Controllers;

use App\Catalogo\CadastroCatalogo;
use App\Catalogo\PermissoesCatalogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebCatalogoController
{
    public function __construct(private CadastroCatalogo $cadastro, private PermissoesCatalogo $permissoes) {}

    public function servicos(Request $request): View|RedirectResponse
    {
        return $this->lista($request, CadastroCatalogo::SERVICOS);
    }

    public function categorias(Request $request): View|RedirectResponse
    {
        return $this->lista($request, CadastroCatalogo::CATEGORIAS);
    }

    public function formularioServico(Request $request, ?int $id = null): View|RedirectResponse
    {
        return $this->formulario($request, CadastroCatalogo::SERVICOS, $id);
    }

    public function formularioCategoria(Request $request, ?int $id = null): View|RedirectResponse
    {
        return $this->formulario($request, CadastroCatalogo::CATEGORIAS, $id);
    }

    public function salvarServico(Request $request, ?int $id = null): RedirectResponse
    {
        return $this->salvar($request, CadastroCatalogo::SERVICOS, $id);
    }

    public function salvarCategoria(Request $request, ?int $id = null): RedirectResponse
    {
        return $this->salvar($request, CadastroCatalogo::CATEGORIAS, $id);
    }

    public function status(Request $request, int $id): RedirectResponse
    {
        $filtros = $this->cadastro->filtros($request->query(), CadastroCatalogo::SERVICOS);
        $this->cadastro->mudarStatus($request->user(), $id, $request->all());

        return to_route('painel.servicos', $filtros)
            ->with('status', $request->boolean('ativo') ? 'Serviço reativado.' : 'Serviço desativado.');
    }

    private function lista(Request $request, string $recurso): View|RedirectResponse
    {
        $usuario = $request->user();
        $servicos = $recurso === CadastroCatalogo::SERVICOS;
        $rota = $servicos ? 'painel.servicos' : 'painel.servicos.categorias';
        try {
            $filtros = $this->cadastro->filtros($request->query(), $recurso);
        } catch (ValidationException $exception) {
            return to_route($rota)->withErrors($exception->errors());
        }

        return view('catalogo/lista', [
            'rota' => $rota, 'servicos' => $servicos, 'filtros' => $filtros,
            'registros' => $servicos ? $this->cadastro->listarServicos($usuario, $filtros)
                : $this->cadastro->listarCategorias($usuario, $filtros['busca'] ?? ''),
            'permissoes' => $this->permissoes->acoes($usuario, $recurso),
            'outraListaDisponivel' => $this->permissoes->acoes($usuario, $servicos ? CadastroCatalogo::CATEGORIAS : CadastroCatalogo::SERVICOS)['consultar'],
        ]);
    }

    private function formulario(Request $request, string $recurso, ?int $id): View|RedirectResponse
    {
        $usuario = $request->user();
        $servicos = $recurso === CadastroCatalogo::SERVICOS;
        $rota = $servicos ? 'painel.servicos' : 'painel.servicos.categorias';
        $this->cadastro->autorizar($usuario, $recurso, $id === null ? 'criar' : 'editar');
        try {
            $filtros = $this->cadastro->filtros($request->query(), $recurso);
        } catch (ValidationException $exception) {
            return to_route($rota)->withErrors($exception->errors());
        }

        $registro = null;
        if ($id !== null) {
            $registro = $servicos ? $this->cadastro->servicoParaEditar($usuario, $id)
                : $this->cadastro->categoriaParaEditar($usuario, $id);
        }

        return view('catalogo/formulario', [
            'rota' => $rota, 'servicos' => $servicos, 'filtros' => $filtros, 'registro' => $registro,
            'categorias' => $servicos ? $this->cadastro->listarCategorias($usuario) : collect(),
        ]);
    }

    private function salvar(Request $request, string $recurso, ?int $id): RedirectResponse
    {
        $servicos = $recurso === CadastroCatalogo::SERVICOS;
        $rota = $servicos ? 'painel.servicos' : 'painel.servicos.categorias';
        $filtros = $this->cadastro->filtros($request->query(), $recurso);
        try {
            if ($servicos) {
                $this->cadastro->salvarServico($request->user(), $request->all(), $id);
            } else {
                $this->cadastro->salvarCategoria($request->user(), $request->all(), $id);
            }
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($id === null
                ? route($rota.'.novo', $filtros)
                : route($rota.'.editar', ['id' => $id] + $filtros));
        }

        return to_route($rota, $filtros)->with('status', $servicos ? 'Serviço salvo.' : 'Categoria salva.');
    }
}
