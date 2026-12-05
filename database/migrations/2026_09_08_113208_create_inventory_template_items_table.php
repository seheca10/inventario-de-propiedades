<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInventoryTemplateItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('inventory_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plantilla_id')->constrained('inventory_templates')->cascadeOnDelete();
            
            // Define el área: 'propiedad' (general/cocina/sala), 'habitacion', 'bano'
            $table->string('area_tipo'); // ej: 'propiedad', 'habitacion', 'bano'
            $table->string('area_nombre'); // ej: 'Área General', 'Habitación 1', 'Baño Principal', 'Baño Social'
            
            // El campo y el estado inicial
            $table->string('campo'); // ej: 'puerta', 'ventana', 'pisos', 'lavamanos'
            $table->string('valor_predeterminado')->default('Bueno'); // 'Bueno', 'Regular', 'Malo', 'N/A'
            $table->integer('orden')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('inventory_template_items');
    }
}
