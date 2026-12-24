<?php

namespace App\Http\Controllers\Reporte;

use App\Http\Controllers\Controller;
use App\Services\Reporte\ExportarReporteIngresosIlegalesService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportarReporteIngresosIlegalesController extends Controller
{
    public function __construct(
        private readonly ExportarReporteIngresosIlegalesService $servicio,
    ) {}

    public function __invoke(Request $request, int $examen): StreamedResponse
    {
        $curso = $request->filled('curso') ? (int) $request->query('curso') : null;
        $resultado = $this->servicio->ejecutar($examen, $curso);

        return response()->streamDownload(function () use ($resultado): void {
            echo $resultado['contenido'];
        }, $resultado['nombre'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
