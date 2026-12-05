<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Etapa de cada adjunto del PQRS, para mostrarlos agrupados:
 * - report: fotos del daño (arrendatario al radicar o después, u operador).
 * - diagnostic / work: evidencias del contratista al diagnosticar o terminar.
 *
 * Solo agrega una columna nullable: los adjuntos existentes quedan con stage
 * null y se muestran como "Evidencia del técnico".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_attachments', function (Blueprint $table) {
            $table->string('stage', 20)->nullable()->after('file_type');
            $table->index(['pqrs_ticket_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::table('ticket_attachments', function (Blueprint $table) {
            $table->dropIndex(['pqrs_ticket_id', 'stage']);
            $table->dropColumn('stage');
        });
    }
};
