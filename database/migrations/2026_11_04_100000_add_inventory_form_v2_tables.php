<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Soporte del formulario de inventario v2 (App\Services\Inventarios\InventarioFormulario).
 *
 * Solo agrega columnas y tablas: los datos de v1 en producción no se modifican.
 *
 * - habitacions.nombre: cada habitación adicional guarda su título ("Habitación 2"),
 *   antes el PDF solo podía numerarlas.
 * - observacion_adicional_habitacions.area_nombre: a qué sección pertenece la
 *   observación (antes solo quedaba la propiedad).
 * - inventario_secciones_extra: secciones de plantilla sin tabla propia (balcón,
 *   patio, estudio...). Antes sus valores se perdían o pisaban campos de la entrada.
 * - inventario_borradores: progreso del diligenciamiento guardado en el servidor,
 *   para retomar tras una caída de internet, de luz o del dispositivo.
 * - imagen_evidencia nullable en ambas tablas de observaciones: la foto es opcional
 *   en el formulario, pero la columna NOT NULL hacía fallar el guardado completo.
 *   (SQL de MySQL porque el proyecto no tiene doctrine/dbal.)
 */
class AddInventoryFormV2Tables extends Migration
{
    public function up()
    {
        Schema::table('habitacions', function (Blueprint $table) {
            $table->string('nombre')->nullable()->after('propiedad_id');
        });

        Schema::table('observacion_adicional_habitacions', function (Blueprint $table) {
            $table->string('area_nombre')->nullable()->after('propiedad_id');
        });

        Schema::create('inventario_secciones_extra', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_id')->constrained('inventarios')->cascadeOnDelete();
            $table->string('tipo', 50);
            $table->string('titulo');
            $table->json('valores');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('inventario_borradores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // null = inventario nuevo; con valor = edición de un inventario existente.
            $table->foreignId('inventario_id')->nullable()->constrained('inventarios')->cascadeOnDelete();
            $table->foreignId('plantilla_id')->nullable()->constrained('inventory_templates')->nullOnDelete();
            $table->unsignedTinyInteger('paso')->default(2);
            $table->longText('estado');
            $table->timestamps();

            $table->index(['user_id', 'inventario_id']);
        });

        foreach (['observacion_adicionals', 'observacion_adicional_habitacions'] as $tabla) {
            DB::statement("ALTER TABLE {$tabla} MODIFY imagen_evidencia VARCHAR(255) NULL");
        }
    }

    public function down()
    {
        foreach (['observacion_adicionals', 'observacion_adicional_habitacions'] as $tabla) {
            DB::table($tabla)->whereNull('imagen_evidencia')->update(['imagen_evidencia' => '']);
            DB::statement("ALTER TABLE {$tabla} MODIFY imagen_evidencia VARCHAR(255) NOT NULL");
        }

        Schema::dropIfExists('inventario_borradores');
        Schema::dropIfExists('inventario_secciones_extra');

        Schema::table('observacion_adicional_habitacions', function (Blueprint $table) {
            $table->dropColumn('area_nombre');
        });

        Schema::table('habitacions', function (Blueprint $table) {
            $table->dropColumn('nombre');
        });
    }
}
