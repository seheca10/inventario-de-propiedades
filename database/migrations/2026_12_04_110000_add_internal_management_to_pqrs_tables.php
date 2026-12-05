<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gestión interna (spec sprint 7): la inmobiliaria ejecuta en nombre del
 * arrendatario o del propietario los pasos que les tocan, cuando esa parte no
 * está o no existe en el sistema.
 *
 * - pqrs_tickets.managed_internally: el ticket se coordina desde la inmobiliaria.
 * - pqrst_logs.on_behalf_of / on_behalf_reason: en nombre de quién se hizo el
 *   paso y por qué.
 *
 * Solo agrega columnas; los tickets existentes quedan sin gestión interna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pqrs_tickets', function (Blueprint $table) {
            $table->boolean('managed_internally')->default(false)->after('cost_bearer');
        });

        Schema::table('pqrst_logs', function (Blueprint $table) {
            $table->string('on_behalf_of', 10)->nullable()->after('source');
            $table->string('on_behalf_reason')->nullable()->after('on_behalf_of');
        });
    }

    public function down(): void
    {
        Schema::table('pqrst_logs', function (Blueprint $table) {
            $table->dropColumn(['on_behalf_of', 'on_behalf_reason']);
        });

        Schema::table('pqrs_tickets', function (Blueprint $table) {
            $table->dropColumn('managed_internally');
        });
    }
};
