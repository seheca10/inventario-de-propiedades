<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAdministrativeCostToTicketQuotesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('ticket_quotes', function (Blueprint $table) {
            $table->decimal('administrative_cost', 15, 2)
                  ->default(0)
                  ->after('material_cost');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('ticket_quotes', function (Blueprint $table) {
            $table->dropColumn('administrative_cost');
        });
    }
}
