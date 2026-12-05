<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 7: tipo de inventario (entrega / recepción) y vínculo con el inmueble
 * y el arrendatario del módulo PQRS.
 *
 * Aditiva: los inventarios existentes (v1 y v2) quedan como "entrega", que es
 * para lo que se usaba el formulario, y sin vínculo (nulo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            $table->string('inventory_type', 20)->default('move_in')->after('estado');
            $table->foreignId('apartment_id')->nullable()->after('inventory_type')->constrained('apartments')->nullOnDelete();
            $table->string('apartment_link_method', 30)->nullable()->after('apartment_id');
            $table->foreignId('tenant_id')->nullable()->after('apartment_link_method')->constrained('tenants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('inventarios', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropConstrainedForeignId('apartment_id');
            $table->dropColumn(['inventory_type', 'apartment_link_method']);
        });
    }
};
