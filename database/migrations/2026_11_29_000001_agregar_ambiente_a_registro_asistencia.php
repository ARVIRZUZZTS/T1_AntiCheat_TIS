<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registro_asistencia', function (Blueprint $table): void {
            $table->unsignedInteger('id_ambiente')->nullable();
            $table->foreign('id_ambiente')->references('id_ambiente')->on('ambiente');
        });
    }

    public function down(): void
    {
        Schema::table('registro_asistencia', function (Blueprint $table): void {
            $table->dropForeign(['id_ambiente']);
            $table->dropColumn('id_ambiente');
        });
    }
};
