<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Las firmas se guardan en base64. TEXT (64 KB) se queda corto para una firma
 * dibujada en un celular de alta densidad o una foto de firma de hasta 2 MB;
 * MySQL la truncaba o rechazaba. MEDIUMTEXT (16 MB) no altera los datos de v1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('firma_inventarios', function (Blueprint $table) {
            $table->mediumText('firma_arrendatario')->change();
            $table->mediumText('firma_arrendador')->change();
        });
    }

    public function down(): void
    {
        Schema::table('firma_inventarios', function (Blueprint $table) {
            $table->text('firma_arrendatario')->change();
            $table->text('firma_arrendador')->change();
        });
    }
};
