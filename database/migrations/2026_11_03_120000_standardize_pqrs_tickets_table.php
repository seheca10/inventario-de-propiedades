<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Estandariza pqrs_tickets para el flujo regulado (App\Services\Pqrs\PqrsWorkflow).
 *
 * - status pasa de ENUM a VARCHAR: los estados válidos y sus transiciones los
 *   controla PqrsWorkflow; así agregar un estado no exige alterar la tabla.
 *   Se eliminan quoted_pending (→ diagnosed) y work_reported (→ finished).
 * - ticket_number nullable: se asigna después del insert, cuando ya hay id.
 * - public_token: secreto por ticket para las páginas públicas del arrendatario
 *   (reemplaza las rutas por id consecutivo).
 * - reporter_* / condominio_id / reported_*: lo que reportó quien radicó, separado
 *   de lo verificado por el operador (tenant_id / apartment_id). El formulario
 *   público nunca escribe en tenants.
 *
 * Nota: usa SQL de MySQL para MODIFY porque el proyecto no tiene doctrine/dbal.
 */
class StandardizePqrsTicketsTable extends Migration
{
    public function up()
    {
        DB::table('pqrs_tickets')->where('status', 'quoted_pending')->update(['status' => 'diagnosed']);
        DB::table('pqrs_tickets')->where('status', 'work_reported')->update(['status' => 'finished']);

        DB::statement("ALTER TABLE pqrs_tickets MODIFY status VARCHAR(40) NOT NULL DEFAULT 'created'");
        DB::statement('ALTER TABLE pqrs_tickets MODIFY ticket_number VARCHAR(255) NULL');

        Schema::table('pqrs_tickets', function (Blueprint $table) {
            $table->string('public_token', 64)->nullable()->unique()->after('ticket_number');
            $table->string('source', 20)->default('staff')->after('public_token');
            $table->foreignId('created_by')->nullable()->after('source')->constrained('users')->nullOnDelete();
            $table->string('contract_number')->nullable()->after('created_by');

            $table->string('reporter_name')->nullable()->after('contract_number');
            $table->string('reporter_document')->nullable()->after('reporter_name');
            $table->string('reporter_email')->nullable()->after('reporter_document');
            $table->string('reporter_phone', 30)->nullable()->after('reporter_email');
            $table->foreignId('condominio_id')->nullable()->after('reporter_phone')->constrained('condominios')->nullOnDelete();
            $table->string('reported_block', 50)->nullable()->after('condominio_id');
            $table->string('reported_unit', 50)->nullable()->after('reported_block');

            $table->timestamp('cancelled_at')->nullable()->after('closed_at');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at');

            $table->index('status');
        });

        // Tickets locales previos: asignarles token para que sus páginas públicas funcionen.
        DB::table('pqrs_tickets')->whereNull('public_token')->orderBy('id')->each(function ($ticket) {
            DB::table('pqrs_tickets')->where('id', $ticket->id)->update(['public_token' => Str::random(64)]);
        });
    }

    public function down()
    {
        Schema::table('pqrs_tickets', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('condominio_id');
            $table->dropUnique(['public_token']);
            $table->dropColumn([
                'public_token', 'source', 'contract_number',
                'reporter_name', 'reporter_document', 'reporter_email', 'reporter_phone',
                'reported_block', 'reported_unit', 'cancelled_at', 'cancellation_reason',
            ]);
        });

        DB::table('pqrs_tickets')->whereNull('ticket_number')->update(['ticket_number' => DB::raw("CONCAT('PQRS-TMP-', id)")]);
        DB::statement('ALTER TABLE pqrs_tickets MODIFY ticket_number VARCHAR(255) NOT NULL');
        DB::statement("ALTER TABLE pqrs_tickets MODIFY status ENUM('created','cancelled','validated','assigned_pending_accept','assigned','visit_scheduled','visit_scheduled_confirmed','diagnosed','quoted_pending','quoted','approved','rejected','work_scheduled','work_scheduled_confirmed','in_progress','work_reported','finished','closed') NOT NULL DEFAULT 'created'");
    }
}
