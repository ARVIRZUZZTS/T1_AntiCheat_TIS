<?php

/**
 * @file    MateriasAdicionalesSeeder.php
 *
 * @created 2026-11-30
 *
 * @description
 * Agrega materias adicionales al catálogo (`materia`), con su código SIS,
 * nombre, semestre y prerrequisitos. Solo incorpora materias que todavía no
 * están en el catálogo: las que ya existen (por código o por nombre) se dejan
 * intactas, de modo que no se altera el semestre ni los prerrequisitos de las
 * materias ya cargadas.
 *
 * Es idempotente: cada materia se ubica por su código; correrlo dos veces no
 * duplica. Igual que `MateriaCatalogoSeeder`, se niega a correr si la conexión
 * no es local, salvo que se fije `SEED_MATERIAS_REMOTO=1` (con respaldo y
 * confirmación), para no tocar Supabase por accidente.
 *
 * @see  App\Models\Materia
 * @see  Database\Seeders\MateriaCatalogoSeeder
 */

namespace Database\Seeders;

use App\Models\Materia;
use App\Support\Validadores;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MateriasAdicionalesSeeder extends Seeder
{
    /**
     * Materias por código: [codigo => [nombre, semestre, [prerrequisitos...]]].
     * El semestre refleja el nivel de la malla (A=1 … I=9).
     *
     * @var array<string, array{0: string, 1: int, 2: list<string>}>
     */
    private const MATERIAS = [
        '2010200' => ['Programación', 2, ['2010010']],
        '2010014' => ['Arquitectura de Computadoras II', 3, ['2010013']],
        '2008140' => ['Lógica', 3, ['2008022']],
        '2010206' => ['Métodos y Técnicas de Programación', 3, ['2010003']],
        '2010041' => ['Organización y Métodos', 3, ['1803002']],
        '2010037' => ['Teoría de Grafos', 3, ['2010200']],
        '2010197' => ['Algoritmos Avanzados', 4, ['2010037']],
        '2008029' => ['Probabilidad y Estadística', 4, ['2008060']],
        '2010038' => ['Programación Funcional', 4, ['2008140']],
        '2010005' => ['Taller de Programación en Bajo Nivel', 4, ['2010014']],
        '2010042' => ['Graficación por Computadora', 5, ['2010197']],
        '2010201' => ['Inteligencia Artificial I', 5, ['2008029', '2010038']],
        '2010040' => ['Teoría de Autómatas y Leng. Formales', 5, ['2010005']],
        '2010049' => ['Estructura y Semántica de Lenguajes de Programación', 6, ['2010040']],
        '2010202' => ['Inteligencia Artificial II', 6, ['2010201']],
        '2010203' => ['Programación Web', 6, ['2010042']],
        '2010100' => ['Arquitectura de Software', 7, ['2010203']],
        '2010204' => ['Interacción Humano Computador', 7, ['2010202']],
        '2010205' => ['Tecnología Redes Avanzadas', 7, ['2010047']],
        '2010214' => ['Taller de Grado I', 8, ['2010024']],
        '2010211' => ['Aplic. Interactivas para Televisión Digital', 9, ['2010017']],
        '2010044' => ['Diseño de Compiladores', 9, ['2010020']],
        '2010215' => ['Taller de Grado II', 9, ['2010102', '2010214']],
    ];

    public function run(): void
    {
        $this->exigirConexionLocal();

        // 1) Materias: solo las que faltan (por código o por nombre normalizado),
        //    para no pisar el semestre ni los datos de las ya cargadas.
        foreach (self::MATERIAS as $codigo => [$nombre, $semestre]) {
            $normalizado = Validadores::normalizarNombreMateria($nombre);

            $existe = Materia::query()
                ->where('codigo', $codigo)
                ->orWhere('nombre_normalizado', $normalizado)
                ->exists();

            if ($existe) {
                continue;
            }

            Materia::query()->create([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'nombre_normalizado' => $normalizado,
                'semestre' => $semestre,
                'origen' => Materia::ORIGEN_CATALOGO,
            ]);
        }

        // 2) Prerrequisitos (idempotente: solo agrega los que faltan).
        $idPorCodigo = Materia::query()->pluck('id_materia', 'codigo');

        foreach (self::MATERIAS as $codigo => [, , $prerrequisitos]) {
            $idMateria = $idPorCodigo[$codigo] ?? null;
            if ($idMateria === null) {
                continue;
            }

            foreach ($prerrequisitos as $codigoPrerreq) {
                $idPrerreq = $idPorCodigo[$codigoPrerreq] ?? null;
                if ($idPrerreq === null) {
                    continue;
                }

                DB::table('materia_prerrequisito')->insertOrIgnore([
                    'id_materia' => $idMateria,
                    'id_prerrequisito' => $idPrerreq,
                ]);
            }
        }
    }

    /**
     * Impide sembrar contra una base que no sea local (protege Supabase).
     *
     * @throws RuntimeException  Si el host de la conexión no es local.
     */
    private function exigirConexionLocal(): void
    {
        $conexion = (string) config('database.default');
        $host = (string) config("database.connections.{$conexion}.host");

        if (in_array($host, ['127.0.0.1', 'localhost', '::1', ''], true)) {
            return;
        }

        if ((string) env('SEED_MATERIAS_REMOTO') === '1') {
            return;
        }

        throw new RuntimeException(
            "MateriasAdicionalesSeeder se niega a correr: la conexion '{$conexion}' apunta a '{$host}', que no es local. "
            .'Use SEED_MATERIAS_REMOTO=1 solo con respaldo y confirmacion.',
        );
    }
}
