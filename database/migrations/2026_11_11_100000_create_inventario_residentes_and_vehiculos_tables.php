<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Residentes y vehículos del inmueble (último paso del formulario de inventario).
 *
 * Tablas nuevas, sin tocar `inventarios`: los inventarios que ya están en
 * producción quedan sin filas aquí y su documento simplemente omite la sección.
 * La cantidad de residentes es el número de filas; "no tiene vehículos" es un
 * inventario con residentes y sin vehículos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventario_residentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_id')->constrained('inventarios')->cascadeOnDelete();
            $table->string('nombre', 150);
            $table->string('tipo_documento', 10);
            $table->string('numero_documento', 30)->index();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('inventario_vehiculos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_id')->constrained('inventarios')->cascadeOnDelete();
            $table->string('tipo', 20);
            $table->string('placa', 10)->index();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventario_vehiculos');
        Schema::dropIfExists('inventario_residentes');
    }
};
