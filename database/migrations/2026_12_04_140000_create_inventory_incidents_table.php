<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 7: incidencias encontradas al diligenciar un inventario. Cada una
 * puede convertirse en un ticket PQRS (como máximo uno) o descartarse con
 * motivo. El estado de resolución no se guarda aquí: se deriva del ticket.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventario_id')->constrained('inventarios')->cascadeOnDelete();
            $table->uuid('uuid')->unique();
            $table->string('section_key', 60);
            $table->string('section_title');
            $table->string('item_key', 100)->nullable();
            $table->string('item_label')->nullable();
            $table->string('item_condition', 20)->nullable();
            $table->string('origin', 20);
            $table->string('status', 20)->default('pending')->index();
            $table->text('description')->nullable();
            $table->string('category', 60)->nullable();
            $table->string('issue_type', 150)->nullable();
            $table->string('priority', 20)->nullable();
            $table->string('cost_bearer', 10)->default('owner');
            $table->json('photos')->nullable();
            $table->string('dismissal_reason')->nullable();
            $table->foreignId('pqrs_ticket_id')->nullable()->unique()->constrained('pqrs_tickets')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_incidents');
    }
};
