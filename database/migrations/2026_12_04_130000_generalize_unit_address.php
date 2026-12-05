<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 7: dirección de la unidad en dos partes, agrupación (Torre, Bloque,
 * Manzana, Interior o ninguna) + unidad (Apartamento, Casa, Local...), en
 * `apartments` y en `inventarios`. Ver App\Support\UnitAddress.
 *
 * Aditiva. `bloque`, `torre` y `numero_apartamento` no se renombran: siguen
 * guardando el valor de la agrupación y el número de la unidad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apartments', function (Blueprint $table) {
            $table->string('grouping_type', 20)->nullable()->after('condominio_id');
            $table->string('bloque')->nullable()->change();
            $table->string('unit_type', 20)->default('apartment')->after('bloque');
        });

        Schema::table('inventarios', function (Blueprint $table) {
            $table->string('grouping_type', 20)->nullable()->after('torre');
            $table->string('unit_type', 20)->default('apartment')->after('numero_apartamento');
        });

        $this->backfill();
    }

    /**
     * Lo que representan los datos de hoy: en `apartments` el campo se llamaba
     * "Bloque"; el formulario de inventario decía "Torre". Idempotente.
     */
    public function backfill(): void
    {
        DB::table('apartments')->whereNull('grouping_type')->where('bloque', '<>', '')->update(['grouping_type' => 'block']);
        DB::table('inventarios')->whereNull('grouping_type')->where('torre', '<>', '')->update(['grouping_type' => 'tower']);
    }

    public function down(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            $table->dropColumn(['grouping_type', 'unit_type']);
        });

        Schema::table('apartments', function (Blueprint $table) {
            $table->dropColumn(['grouping_type', 'unit_type']);
        });
    }
};
