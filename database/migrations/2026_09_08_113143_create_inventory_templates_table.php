<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInventoryTemplatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('inventory_templates', function (Blueprint $table) {
            $table->id();
            $table->string('nombre'); // Ej: "Apto Estándar 2 Habs + 2 Baños - Condominio Bosques"
            $table->unsignedBigInteger('condominio_id')->nullable(); // Opcional, si aplica a un condominio especifico
            $table->string('tipo_de_propiedad')->default('apartamento');
            $table->integer('numero_habitaciones')->default(1);
            $table->integer('numero_banos')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('inventory_templates');
    }
}
