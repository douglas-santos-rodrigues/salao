<?php

namespace App\Http\Controllers\Api;

use App\Catalogo\CadastroCatalogo;
use App\Catalogo\PermissoesCatalogo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CatalogoController
{
    public function __construct(private CadastroCatalogo $cadastro, private PermissoesCatalogo $permissoes) {}

    public function servicos(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $filtros = $this->cadastro->filtros($request->query(), CadastroCatalogo::SERVICOS);

        return $this->json([
            'servicos' => $this->cadastro->listarServicos($usuario, $filtros),
            'permissoes' => $this->permissoes->acoes($usuario, CadastroCatalogo::SERVICOS),
        ]);
    }

    public function categorias(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $filtros = $this->cadastro->filtros($request->query(), CadastroCatalogo::CATEGORIAS);

        return $this->json([
            'categorias' => $this->cadastro->listarCategorias($usuario, $filtros['busca'] ?? ''),
            'permissoes' => $this->permissoes->acoes($usuario, CadastroCatalogo::CATEGORIAS),
        ]);
    }

    public function salvarServico(Request $request, ?int $id = null): JsonResponse
    {
        return $this->json($this->cadastro->salvarServico($request->user(), $request->all(), $id), $id === null ? 201 : 200);
    }

    public function salvarCategoria(Request $request, ?int $id = null): JsonResponse
    {
        return $this->json($this->cadastro->salvarCategoria($request->user(), $request->all(), $id), $id === null ? 201 : 200);
    }

    public function status(Request $request, int $id): Response
    {
        $this->cadastro->mudarStatus($request->user(), $id, $request->all());

        return response()->noContent();
    }

    private function json(array|object $dados, int $status = 200): JsonResponse
    {
        return response()->json($dados, $status)->header('Cache-Control', 'no-store');
    }
}
