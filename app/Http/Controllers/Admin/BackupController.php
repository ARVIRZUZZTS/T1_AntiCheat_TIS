<?php

/**
 * @file    BackupController.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Descarga de un archivo de respaldo desde el panel del administrador. Valida
 * el nombre del archivo (el servicio evita salir del directorio de respaldos),
 * registra la descarga en la bitácora y envía el archivo. Solo administradores
 * (lo garantiza el middleware `administrador` de la ruta).
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: descarga de respaldos.
 *
 * @see  App\Services\Backup\GestionarRespaldosService
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Services\Backup\GestionarRespaldosService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function descargar(string $archivo, GestionarRespaldosService $respaldos): BinaryFileResponse
    {
        $ruta = $respaldos->rutaDescarga($archivo);

        abort_if($ruta === null, 404);

        $actor = auth()->user();
        if ($actor instanceof Usuario) {
            $respaldos->registrarDescarga($actor, basename($ruta));
        }

        return response()->download($ruta);
    }
}
