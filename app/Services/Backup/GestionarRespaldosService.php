<?php

/**
 * @file    GestionarRespaldosService.php
 *
 * @author  T1 - Tech One SRL
 *
 * @created 2026-11-30
 *
 * @description
 * Respaldos MANUALES de la base de datos para el panel del administrador. El
 * respaldo dejó de ser automático (ver `routes/console.php`): el administrador
 * lo crea a mano con un botón, reutilizando el mismo `RespaldarBaseDatosService`
 * que usaba el comando automático.
 *
 * Responsabilidades:
 *  - `crear()`: genera un respaldo ahora y lo registra en la bitácora con quién
 *    lo hizo y su tamaño.
 *  - `listar()`: lista los respaldos del directorio (archivo, fecha, tamaño) y
 *    completa quién lo hizo a partir de la bitácora (acción `backup_creado`).
 *  - `rutaDescarga()`: valida el nombre del archivo (evita salir del directorio)
 *    y devuelve su ruta absoluta para descargarlo.
 *
 * @changelog
 * - 2026-11-30  [T1]  feat: creación manual, listado y descarga de respaldos.
 *
 * @see  App\Services\Backup\RespaldarBaseDatosService
 * @see  App\Services\Bitacora\RegistrarBitacoraService
 */

namespace App\Services\Backup;

use App\Models\Bitacora;
use App\Models\Usuario;
use App\Services\Bitacora\RegistrarBitacoraService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use RuntimeException;

class GestionarRespaldosService
{
    /** Igual que en RespaldarBaseDatosService: identifica los archivos de respaldo. */
    private const PREFIJO = 'respaldo_';

    private const EXTENSION = '.sql.gz';

    public function __construct(
        private readonly RespaldarBaseDatosService $respaldo,
        private readonly RegistrarBitacoraService $bitacora,
    ) {}

    /**
     * Crea un respaldo ahora y lo registra en la bitácora.
     *
     * @param  Usuario  $actor  Administrador que lo ejecuta.
     * @return string Nombre del archivo creado (sin ruta).
     *
     * @throws RuntimeException Si el respaldo falla.
     */
    public function crear(Usuario $actor): string
    {
        $ruta = $this->respaldo->ejecutar(CarbonImmutable::now());
        $archivo = basename($ruta);
        $tamano = is_file($ruta) ? (int) filesize($ruta) : 0;

        $this->bitacora->registrar(
            RegistrarBitacoraService::BACKUP_CREADO,
            $actor,
            'backup',
            $archivo,
            'Respaldo manual creado ('.$this->formatearTamano($tamano).').',
        );

        return $archivo;
    }

    /**
     * Respaldos existentes, del más reciente al más antiguo.
     *
     * @return list<array{archivo: string, fecha: ?string, tamano: int, tamanoLegible: string, autor: string}>
     */
    public function listar(): array
    {
        $directorio = $this->directorio();
        $patron = $directorio.DIRECTORY_SEPARATOR.self::PREFIJO.'*'.self::EXTENSION;
        $archivos = glob($patron);

        if ($archivos === false || $archivos === []) {
            return [];
        }

        rsort($archivos);

        $autores = $this->autoresPorArchivo();

        return array_map(function (string $ruta) use ($autores): array {
            $archivo = basename($ruta);
            $tamano = is_file($ruta) ? (int) filesize($ruta) : 0;

            return [
                'archivo' => $archivo,
                'fecha' => $this->fechaDesdeNombre($archivo),
                'tamano' => $tamano,
                'tamanoLegible' => $this->formatearTamano($tamano),
                'autor' => $autores[$archivo] ?? 'Automático / desconocido',
            ];
        }, $archivos);
    }

    /**
     * Ruta absoluta de un respaldo para descargarlo, validando el nombre para
     * que no se pueda salir del directorio de respaldos.
     *
     * @param  string  $archivo  Nombre del archivo (sin ruta).
     * @return string|null Ruta absoluta, o null si el nombre no es válido o no existe.
     */
    public function rutaDescarga(string $archivo): ?string
    {
        // Solo el nombre canónico: prefijo + sin separadores de ruta.
        if (basename($archivo) !== $archivo
            || ! str_starts_with($archivo, self::PREFIJO)
            || ! str_ends_with($archivo, self::EXTENSION)) {
            return null;
        }

        $ruta = $this->directorio().DIRECTORY_SEPARATOR.$archivo;

        return is_file($ruta) ? $ruta : null;
    }

    public function registrarDescarga(Usuario $actor, string $archivo): void
    {
        $this->bitacora->registrar(
            RegistrarBitacoraService::BACKUP_DESCARGADO,
            $actor,
            'backup',
            $archivo,
            'Descarga de respaldo.',
        );
    }

    private function directorio(): string
    {
        return (string) config('backup.directorio', storage_path('app/backups'));
    }

    /**
     * Mapa archivo => nombre del autor, tomado de la bitácora (backup_creado).
     *
     * @return array<string, string>
     */
    private function autoresPorArchivo(): array
    {
        return Bitacora::query()
            ->where('accion', RegistrarBitacoraService::BACKUP_CREADO)
            ->whereNotNull('entidad_id')
            ->orderBy('fecha')
            ->get(['entidad_id', 'actor_nombre'])
            ->mapWithKeys(fn ($fila): array => [
                (string) $fila->entidad_id => (string) ($fila->actor_nombre ?: 'Administrador'),
            ])
            ->all();
    }

    /** Fecha legible a partir del nombre `respaldo_Y-m-d_His.sql.gz`. */
    private function fechaDesdeNombre(string $archivo): ?string
    {
        $base = substr($archivo, strlen(self::PREFIJO), -strlen(self::EXTENSION));

        try {
            return Carbon::createFromFormat('Y-m-d_His', $base)?->format('d/m/Y H:i');
        } catch (\Throwable) {
            return null;
        }
    }

    private function formatearTamano(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $unidades = ['B', 'KB', 'MB', 'GB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($unidades) - 1);

        return round($bytes / (1024 ** $i), 1).' '.$unidades[$i];
    }
}
