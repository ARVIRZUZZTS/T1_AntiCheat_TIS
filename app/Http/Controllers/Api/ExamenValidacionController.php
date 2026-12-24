<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ValidarExamenRequest;
use App\Models\Curso;
use Illuminate\Http\JsonResponse;

class ExamenValidacionController
{
    public function validar(Curso $curso, ValidarExamenRequest $request): JsonResponse
    {
        $request->validated();

        return response()->json(['valido' => true]);
    }
}
