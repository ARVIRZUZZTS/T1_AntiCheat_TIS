<?php

/**
 * @file    VerificarCorreoInstitucionalService.php
 *
 * @author  Diego Tejerina <josediegotejerinamolina@gmail.com>
 *
 * Determina si un correo admite verificación automática según la configuración (HU 27).
 *
 * @changelog
 * - [Diego Tejerina] Verificación de dominios y correos configurados.
 */

namespace App\Services\Auth;

class VerificarCorreoInstitucionalService
{
    /**
     * Indica si el correo se verifica por correo electronico.
     *
     * @param  string  $correo  Correo del docente que se registra.
     *
     * @return bool  true si es institucional o de prueba; false si es externo.
     *
     * @author Diego Tejerina <josediegotejerinamolina@gmail.com>
     *
     * @since  2026-11-23
     */
    public function esElegible(string $correo): bool
    {
        $correo = mb_strtolower(trim($correo));

        if ($correo === '') {
            return false;
        }

        if (in_array($correo, $this->correosPrueba(), true)) {
            return true;
        }

        foreach ($this->dominiosInstitucionales() as $dominio) {
            if (str_ends_with($correo, $dominio)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function dominiosInstitucionales(): array
    {
        /** @var list<string> $dominios */
        $dominios = config('registro.dominios_institucionales', []);

        return $dominios;
    }

    /**
     * @return list<string>
     */
    private function correosPrueba(): array
    {
        /** @var list<string> $correos */
        $correos = config('registro.correos_prueba', []);

        return $correos;
    }
}
