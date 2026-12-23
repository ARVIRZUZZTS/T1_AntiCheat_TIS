<?php

/**
 * @file    EvidenciaImagenTest.php
 *
 * @description Pruebas unitarias de las utilidades de evidencia de imagen.
 */

namespace Tests\Unit\Support;

use App\Support\EvidenciaImagen;
use PHPUnit\Framework\TestCase;

class EvidenciaImagenTest extends TestCase
{
    public function test_decodifica_base64_con_saltos_de_linea_de_postgres(): void
    {
        $binario = str_repeat("\x89PNG\r\n\x1a\n", 20);
        $base64 = chunk_split(base64_encode($binario), 76, "\n");

        $this->assertStringContainsString("\n", $base64);
        $this->assertSame($binario, EvidenciaImagen::decodificarBase64Postgres($base64));
    }

    public function test_base64_invalido_devuelve_false(): void
    {
        $this->assertFalse(EvidenciaImagen::decodificarBase64Postgres('%%%no-es-base64%%%'));
    }

    public function test_normaliza_mime_y_rechaza_no_permitidos(): void
    {
        $this->assertSame('image/png', EvidenciaImagen::normalizarMime('IMAGE/PNG'));
        $this->assertNull(EvidenciaImagen::normalizarMime('image/svg+xml'));
        $this->assertNull(EvidenciaImagen::normalizarMime(null));
    }
}
