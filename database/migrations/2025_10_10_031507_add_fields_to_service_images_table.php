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
        Schema::table('service_images', function (Blueprint $table) {
            $table->string('image_path')->after('url');
            $table->boolean('is_primary')->default(false)->after('image_path');
            $table->integer('sort_order')->default(0)->after('is_primary');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('service_images', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'is_primary', 'sort_order']);
        });
    }
};
