<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Origen del ticket, separado en dos conceptos (spec sprint 7):
 * - reporter_type: quién reporta (arrendatario, propietario, inmobiliaria, tercero).
 * - channel: por dónde entró (formulario público, intranet, inventario, teléfono...).
 * y quién asume el costo de la reparación (cost_bearer).
 *
 * `source` se conserva por compatibilidad. Los tickets existentes se completan
 * a partir de él: `tenant` → formulario público + arrendatario; `staff` →
 * intranet, sin saber quién llamó (reporter_type null = "No registrado").
 * Todos quedan con cost_bearer = owner, que es lo que pasa hoy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pqrs_tickets', function (Blueprint $table) {
            $table->string('reporter_type', 20)->nullable()->after('source');
            $table->string('reporter_relationship')->nullable()->after('reporter_type');
            $table->string('channel', 20)->nullable()->after('reporter_relationship');
            $table->string('cost_bearer', 10)->default('owner')->after('channel');
        });

        $this->backfill();
    }

    /**
     * Completa el origen desde `source`. Solo toca tickets sin canal, así que
     * correrlo otra vez no cambia nada. Público para poder probarlo sin DDL.
     */
    public function backfill(): void
    {
        DB::table('pqrs_tickets')->whereNull('channel')->where('source', 'tenant')
            ->update(['channel' => 'public_form', 'reporter_type' => 'tenant']);

        DB::table('pqrs_tickets')->whereNull('channel')->where('source', 'staff')
            ->update(['channel' => 'intranet']);
    }

    public function down(): void
    {
        Schema::table('pqrs_tickets', function (Blueprint $table) {
            $table->dropColumn(['reporter_type', 'reporter_relationship', 'channel', 'cost_bearer']);
        });
    }
};
