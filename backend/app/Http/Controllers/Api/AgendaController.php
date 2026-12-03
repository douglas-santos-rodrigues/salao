<?php

namespace App\Http\Controllers\Api;

use App\Agenda\ConsultaDiaria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgendaController
{
    public function __invoke(Request $request, ConsultaDiaria $consulta): JsonResponse
    {
        $filtros = $request->validate([
            'data' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:0001-01-01'],
            'profissional_id' => ['sometimes', 'required', 'integer', 'min:1'],
        ]);

        $profissionalId = isset($filtros['profissional_id']) ? (int) $filtros['profissional_id'] : null;

        return response()->json($consulta->executar($request->user(), $filtros['data'] ?? null, $profissionalId))
            ->header('Cache-Control', 'no-store');
    }
}
