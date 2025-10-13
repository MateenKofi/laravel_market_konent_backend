<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('providers', function (Blueprint $table) {
            // Remove address field
            $table->dropColumn('address');

            // Add new location fields
            $table->string('region')->nullable();
            $table->string('city')->nullable();

            // Add KYC fields (nullable)
            $table->string('business_certificate')->nullable();
            $table->string('id_card')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('providers', function (Blueprint $table) {
            // Add back address field
            $table->string('address');

            // Remove new fields
            $table->dropColumn(['region', 'city', 'business_certificate', 'id_card']);
        });
    }
};
