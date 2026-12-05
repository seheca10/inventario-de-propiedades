<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro del sistema (solo lo ve el Super Administrador): errores, actividad
 * sobre los datos y accesos. Ver App\Support\Registro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_logs', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20);            // error | actividad | acceso
            $table->string('nivel', 20);           // info | warning | error | critical...
            $table->string('evento', 100);         // p. ej. inventario.actualizado, login.fallido
            $table->text('descripcion');

            // Quién (se guarda el nombre por si el usuario se elimina después).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();

            // Sobre qué registro.
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            $table->json('propiedades')->nullable(); // cambios, contexto

            // Errores: agrupados por huella (clase + archivo + línea).
            $table->string('excepcion')->nullable();
            $table->string('archivo', 500)->nullable();
            $table->unsignedInteger('linea')->nullable();
            $table->mediumText('traza')->nullable();
            $table->char('huella', 40)->nullable();

            // Petición.
            $table->string('metodo', 10)->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['tipo', 'created_at']);
            $table->index('created_at');
            $table->index('huella');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_logs');
    }
};
