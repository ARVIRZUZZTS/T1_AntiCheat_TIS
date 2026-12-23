<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('central_riesgo_evidencia')) {
            return;
        }

        Schema::create('central_riesgo_evidencia', function (Blueprint $tabla): void {
            $tabla->unsignedInteger('id_registro')->primary();
            $tabla->binary('contenido');
            $tabla->string('mime_type', 100);
            $tabla->string('nombre_archivo', 255)->nullable();
            $tabla->timestamp('created_at')->useCurrent();
            $tabla->foreign('id_registro', 'fk_central_riesgo_evidencia_registro')
                ->references('id_registro')->on('central_riesgo')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('central_riesgo_evidencia');
    }
};
