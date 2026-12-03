<?php

namespace App\Http\Controllers\Api;

use App\Clientes\CadastroClientes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ClientesController
{
    public function __construct(private CadastroClientes $cadastro) {}

    public function index(Request $request): JsonResponse
    {
        $filtros = $this->cadastro->filtros($request->query());

        return response()->json(['clientes' => $this->cadastro->listar($request->user(), $filtros)])
            ->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->cadastro->salvar($request->user(), $request->all()), 201)
            ->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return response()->json($this->cadastro->salvar($request->user(), $request->all(), $id))
            ->header('Cache-Control', 'no-store');
    }

    public function status(Request $request, int $id): Response
    {
        $this->cadastro->mudarStatus($request->user(), $id, $request->all());

        return response()->noContent();
    }
}
