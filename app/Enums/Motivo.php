<?php

/**
 * @file    Motivo.php
 *
 * @author  Valery D. Ortuno P. <valerydariana98@gmail.com>
 *
 * @updated 2026-11-07
 *
 * Motivos de incidencia: sus valores deben coincidir con el enum de PostgreSQL.
 * Las listas de ingreso y monitor se comparten entre los modales y la validación.
 * Una incidencia admite varios motivos; «Otro» exige describir el hecho.
 *
 * @changelog
 * - [Valery D. Ortuno P] Motivos, listas por vista y selección múltiple.
 * - [Alex Candia] Valores compatibles con PostgreSQL.
 */

namespace App\Enums;

enum Motivo: string
{
    /** Separador al mostrar varios motivos: "Motivo 1 · Motivo 2". */
    public const SEPARADOR = ' · ';

    case IntentoDeIngresoNoAutorizado = 'intento de ingreso no autorizado';

    case IntentoDeIngresoDuplicado = 'intento de ingreso duplicado';

    case AulaEquivocada = 'aula equivocada';

    case IntentoDeIngresoMaterialNoAutorizado = 'intento de ingreso de material no autorizado';

    case UsoDeDispositivosElectronicos = 'uso de dispositivos electronicos';

    case CopiaOIntercambioDeRespuestas = 'copia o intercambio de respuestas';

    case UsoDeMaterialNoAutorizado = 'uso de material no autorizado';

    case SuplantacionDeIdentidad = 'suplantacion de identidad';

    case EnExamenSinRegistroDeIngreso = 'en examen sin registro de ingreso';

    case Otro = 'otro';

    /**
     * Texto que se muestra en los formularios y listas.
     */
    public function etiqueta(): string
    {
        return match ($this) {
            self::IntentoDeIngresoNoAutorizado => 'Intento de ingreso sin autorizacion',
            self::IntentoDeIngresoDuplicado => 'Intento de ingreso duplicado',
            self::AulaEquivocada => 'Aula equivocada',
            self::IntentoDeIngresoMaterialNoAutorizado => 'Intento de ingreso con material no autorizado',
            self::UsoDeDispositivosElectronicos => 'Uso de dispositivos electronicos no autorizados',
            self::CopiaOIntercambioDeRespuestas => 'Copia o intercambio de respuestas',
            self::UsoDeMaterialNoAutorizado => 'Uso de material no autorizado',
            self::SuplantacionDeIdentidad => 'Suplantacion de identidad',
            self::EnExamenSinRegistroDeIngreso => 'En examen sin registro de ingreso',
            self::Otro => 'Otro',
        };
    }

    /**
     * Motivos que se ofrecen al registrar el ingreso al examen.
     *
     * @return list<self>
     */
    public static function paraIngreso(): array
    {
        return [
            self::IntentoDeIngresoNoAutorizado,
            self::IntentoDeIngresoDuplicado,
            self::AulaEquivocada,
            self::IntentoDeIngresoMaterialNoAutorizado,
            self::SuplantacionDeIdentidad,
            self::Otro,
        ];
    }

    /**
     * Motivos que se ofrecen durante el examen (vista Monitor).
     *
     * @return list<self>
     */
    public static function paraMonitor(): array
    {
        return [
            self::UsoDeDispositivosElectronicos,
            self::CopiaOIntercambioDeRespuestas,
            self::UsoDeMaterialNoAutorizado,
            self::SuplantacionDeIdentidad,
            self::EnExamenSinRegistroDeIngreso,
            self::Otro,
        ];
    }

    /**
     * Motivos sin repetir y en el orden del enum, que es el de los
     * formularios. Acepta casos, sus valores o el texto separado por comas
     * que arma MotivosIncidencia::seleccionar(); lo que no es un motivo se
     * descarta.
     *
     * @param  iterable<self|string>|string|null  $motivos
     * @return list<self>
     */
    public static function lista(iterable|string|null $motivos): array
    {
        if ($motivos === null) {
            return [];
        }

        if (is_string($motivos)) {
            $motivos = explode(',', $motivos);
        }

        $elegidos = [];

        foreach ($motivos as $motivo) {
            $caso = $motivo instanceof self ? $motivo : self::tryFrom(trim((string) $motivo));

            if ($caso !== null) {
                $elegidos[$caso->value] = true;
            }
        }

        return array_values(array_filter(
            self::cases(),
            fn (self $caso): bool => isset($elegidos[$caso->value]),
        ));
    }

    /**
     * Etiquetas de varios motivos en una línea: "Motivo 1 · Motivo 2".
     *
     * @param  iterable<self|string>|string|null  $motivos  Lo mismo que acepta lista().
     */
    public static function etiquetas(iterable|string|null $motivos): string
    {
        return implode(self::SEPARADOR, array_map(
            fn (self $motivo): string => $motivo->etiqueta(),
            self::lista($motivos),
        ));
    }
}
